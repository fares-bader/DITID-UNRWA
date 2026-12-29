(() => {
    'use strict';
    const el = id => document.getElementById(id);
    const labels = JSON.parse(el('labels').textContent);
    const routes = document.body.dataset;
    const shell = location.origin + location.pathname;
    const tab = 'field:' + location.pathname;
    const cacheName = 'field-stocktake-shell-v1';
    const headers = {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'};
    const rows = new Map(), pending = new Map();
    let db, session, account, token, channel, active, filter = 'all', limit = 30;
    let syncing = false, paused = false, cached = false, dirty = false, sending = null;
    let photo = null, cameraStream, frame, retryTimer;
    const open = () => session?.status === 'open';
    const status = (text, warn = false) => {
        el('message').hidden = !text;
        el('message').textContent = text;
        el('message').classList.toggle('warn', warn);
    };
    const connected = live => {
        el('connection').textContent = live ? labels.online : labels.offline;
        el('connection').classList.toggle('live', live);
    };
    const alertEditor = text => {
        el('alert').hidden = !text;
        el('alert').textContent = text || '';
    };
    function pause() {
        paused = true;
        token = null;
        clearTimeout(retryTimer);
        try { sessionStorage.removeItem(tab); } catch { /* Storage disabled. */ }
        el('warehouse').textContent = el('session-name').textContent = '';
        el('sync').disabled = true;
        stopCamera();
        el('editor').close();
        el('workspace').hidden = true;
        el('reload').hidden = false;
        status(labels.unavailable, true);
    }
    async function prepareOffline() {
        if (!('serviceWorker' in navigator) || !window.caches) return;
        try {
            await navigator.serviceWorker.register(routes.worker, {scope: new URL('../', shell).pathname});
            await navigator.serviceWorker.ready;
            const response = await fetch(shell, {cache:'no-store'});
            if (!response.ok || response.headers.get('X-Stocktake-Shell') !== '1') return;
            const cache = await caches.open(cacheName);
            if (paused) return;
            await cache.put(shell, response);
            cached = true;
            el('offline-ready').textContent = labels.ready;
        } catch { /* An open tab still works without a service worker. */ }
    }

    // A separate database per account and stocktake keeps offline edits bound to their author.
    function connect(user) {
        return new Promise((resolve, reject) => {
            const request = indexedDB.open(tab + ':' + user, 1);
            request.onupgradeneeded = () => {
                for (const name of ['session', 'rows', 'pending']) request.result.createObjectStore(name);
            };
            request.onerror = () => reject(request.error);
            request.onsuccess = () => resolve(request.result);
        });
    }
    function transaction(names, mode, run) {
        return new Promise((resolve, reject) => {
            const tx = db.transaction(names, mode);
            const stores = Object.fromEntries(names.map(name => [name, tx.objectStore(name)]));
            tx.onabort = () => reject(tx.error);
            const result = run(stores);
            tx.oncomplete = () => resolve(result);
        });
    }
    async function readDevice() {
        const [meta, lines, edits] = await transaction(['session','rows','pending'], 'readonly', stores =>
            [stores.session.get('active'), stores.rows.getAll(), stores.pending.getAll()]);
        session = meta.result;
        rows.clear(); pending.clear();
        lines.result.forEach(row => rows.set(row.id, row));
        edits.result.forEach(edit => pending.set(edit.id, edit));
        if (session && !paused) render();
    }
    async function download(data) {
        const {user_id, stocktake_id, warehouse, title, status:state, items} = data;
        const meta = {user_id, stocktake_id, warehouse, title, status:state, refreshed:Date.now()};
        await transaction(['session','rows'], 'readwrite', stores => {
            stores.session.put(meta, 'active');
            stores.rows.clear();
            for (const item of items) stores.rows.put(item, item.id);
        });
        await readDevice();
    }
    // Compare the operation in IndexedDB as well as the server version. A delayed reply
    // must never remove a new edit from another tab.
    async function update(id, expected, next, serverRow = null) {
        let changed = false;
        await transaction(['pending','rows'], 'readwrite', stores => {
            const check = stores.pending.get(id);
            check.onsuccess = () => {
                if (check.result?.operation_id !== expected) return;
                if (serverRow) stores.rows.put(serverRow, id);
                if (next) stores.pending.put(next, id);
                else stores.pending.delete(id);
                changed = true;
            };
        });
        if (changed) {
            if (serverRow) rows.set(id, serverRow);
            if (next) pending.set(id, next);
            else pending.delete(id);
            channel?.postMessage('changed');
        } else await readDevice();
        return changed;
    }
    async function request(url, options = {}) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), options.body ? 60000 : 30000);
        try {
            const response = await fetch(url, {headers, cache:'no-store', signal:controller.signal, ...options});
            if ([401,403,419].includes(response.status) || response.redirected) {
                pause();
                throw new Error();
            }
            if (response.status === 413) return {response, data:{message:labels.photo_large}};
            const data = await response.json();
            return {response, data};
        } finally { clearTimeout(timer); }
    }
    async function upload(edit, token) {
        const body = new FormData();
        for (const [key, value] of Object.entries({user_id:account, item_id:edit.id, version:edit.version,
            operation_id:edit.operation_id, quantity:edit.quantity, note:edit.note})) body.append(key, value);
        if (edit.photo) body.append('photo', edit.photo, 'count.jpg');
        const {response, data} = await request(routes.sync, {method:'POST', body, headers:{...headers,'X-CSRF-TOKEN':token}});
        if ([404,413,422].includes(response.status)) {
            return update(edit.id, edit.operation_id, {...edit, error:data.message || labels.error});
        }
        if (data.item?.id !== edit.id || !Number.isInteger(data.item.version)) throw new Error();
        if (response.status === 409) {
            return update(edit.id, edit.operation_id, {...edit, conflict:true}, data.item);
        }
        if (!response.ok) throw new Error();
        await update(edit.id, edit.operation_id, null, data.item);
    }
    function schedule(delay = 200, refresh = true) {
        clearTimeout(retryTimer);
        if (!paused && navigator.onLine) retryTimer = setTimeout(() => sync(refresh), delay);
    }
    async function sync(refresh = true) {
        if (syncing || paused || active) return;
        syncing = true;
        el('sync').disabled = true;
        el('sync').querySelector('span').textContent = labels.syncing;
        let retry = false;
        try {
            if (refresh || !token || !session || Date.now() - session.refreshed > 60000) {
                const {response, data} = await request(routes.manifest);
                if (paused) return;
                if (response.status >= 500 || response.status === 429) throw new Error();
                if (!response.ok || !data.csrf_token || !Array.isArray(data.items) || !Number.isInteger(data.user_id)
                    || String(data.stocktake_id) !== routes.id || (account && data.user_id !== account)) return pause();
                if (!db) {
                    account = data.user_id;
                    await loadAccount();
                }
                await download(data);
                if (paused) return;
                token = data.csrf_token;
                sessionStorage.setItem(tab, String(account));
                connected(true);
                if (!cached) prepareOffline();
            }
            status('');
            const queue = Array.from(pending.values()).filter(edit => !edit.conflict && !edit.error);
            for (const [index, edit] of queue.entries()) {
                if (paused || active || !token) break;
                if (pending.get(edit.id)?.operation_id !== edit.operation_id) continue;
                sending = edit.id;
                if (queue.length > 1) el('sync').querySelector('span').textContent = labels.syncing + ' ' + (index + 1) + ' / ' + queue.length;
                await upload(edit, token);
                sending = null;
            }
            if (!paused && [...pending.values()].some(needsReview)) status(labels.review_help, true);
        } catch (error) {
            if (paused) return;
            token = null;
            if (['QuotaExceededError','InvalidStateError','SecurityError','UnknownError'].includes(error?.name) || !window.indexedDB) {
                status(labels.db_error, true);
                return;
            }
            connected(false);
            try {
                if (!db && sessionStorage.getItem(tab)) {
                    account = Number(sessionStorage.getItem(tab));
                    await loadAccount();
                    await readDevice();
                    if (session) el('offline-ready').textContent = labels.on_device;
                }
            } catch { return status(labels.db_error, true); }
            status(session ? (pending.size ? labels.retry : labels.offline) : labels.unavailable, true);
            retry = true;
        } finally {
            syncing = false; sending = null;
            el('sync').disabled = paused;
            el('sync').querySelector('span').textContent = labels.sync;
            if (session && !paused) render();
            if (retry) schedule(20000);
            else if (token && !active && [...pending.values()].some(item => !item.conflict && !item.error)) schedule(1500, false);
        }
    }
    async function loadAccount() {
        db = await connect(account);
        if ('BroadcastChannel' in window) {
            channel = new BroadcastChannel(db.name);
            channel.onmessage = event => {
                if (event.data === 'cleared') return pause();
                if (!paused && !syncing) readDevice().catch(() => status(labels.db_error, true));
            };
        }
    }

    const normalize = value => String(value ?? '').trim().toLowerCase();
    const details = row => [labels[row.item_type], row.asset_tag, row.serial].filter(Boolean).join(' · ');
    const needsReview = edit => edit && (edit.conflict || edit.error || !open() || !rows.has(edit.id));
    function entry(row, edit, state) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'entry';
        button.disabled = sending === row.id;
        button.onclick = () => editItem(row.id);
        const title = document.createElement('span');
        title.textContent = row.name || row.asset_tag;
        const meta = document.createElement('small');
        meta.textContent = details(row);
        title.append(meta);
        const badge = document.createElement('b');
        badge.className = state;
        const value = edit?.quantity ?? row.counted_quantity;
        badge.textContent = state === 'uncounted' ? labels.uncounted : value + ' · ' + (state === 'counted' ? labels.synced : labels[state]);
        button.append(title, badge);
        return button;
    }
    function render() {
        if (paused) return;
        el('workspace').hidden = false;
        el('warehouse').textContent = session.warehouse;
        el('session-name').textContent = session.title;
        el('last').textContent = labels.last + ' ' + new Date(session.refreshed).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});
        el('closed').hidden = open();
        el('scan').disabled = !open() || !navigator.mediaDevices?.getUserMedia;
        el('camera-info').hidden = Boolean(navigator.mediaDevices?.getUserMedia);
        el('clear').disabled = syncing || pending.size > 0;
        const all = Array.from(rows.values());
        for (const edit of pending.values()) {
            if (!rows.has(edit.id)) all.push(edit.row);
        }
        const counts = {all:all.length, uncounted:0, queued:0, review:0, counted:0};
        const term = normalize(el('term').value);
        const list = document.createDocumentFragment();
        let matches = 0;
        for (const row of all) {
            const edit = pending.get(row.id);
            const state = edit ? (needsReview(edit) ? 'review' : 'queued') : (row.counted_quantity == null ? 'uncounted' : 'counted');
            counts[state]++;
            if (filter !== 'all' && filter !== state) continue;
            if (term && ![row.name, row.asset_tag, row.serial].some(value => normalize(value).includes(term))) continue;
            if (++matches <= limit) list.append(entry(row, edit, state));
        }
        const done = rows.size - counts.uncounted;
        el('totals').textContent = done + ' / ' + rows.size;
        el('progress').max = rows.size || 1;
        el('progress').value = done;
        el('percent').textContent = Math.round(100 * done / (rows.size || 1)) + '%';
        for (const button of document.querySelectorAll('[data-filter]')) {
            button.setAttribute('aria-pressed', String(button.dataset.filter === filter));
            button.querySelector('b').textContent = counts[button.dataset.filter];
        }
        el('items').replaceChildren(matches ? list : labels.empty);
        el('more').hidden = matches <= limit;
    }
    function lookup(input) {
        const value = normalize(input);
        if (!value) return;
        let assetId;
        try {
            const url = new URL(input.trim(), location.origin);
            if (url.origin === location.origin) assetId = url.pathname.match(/\/hardware\/(\d+)\/?$/)?.[1];
        } catch { /* A plain label need not be a valid URL. */ }
        const matches = Array.from(rows.values()).filter(row => assetId
            ? row.item_type === 'assets' && String(row.item_id) === assetId
            : [row.asset_tag, row.serial].some(code => normalize(code) === value));
        filter = 'all';
        limit = 30;
        el('term').value = matches.length === 1 ? '' : input.trim();
        render();
        if (matches.length === 1) editItem(matches[0].id, true);
        else status(matches.length ? labels.duplicate : labels.none, true);
    }
    function editItem(id, scanned = false) {
        if (active || paused) return;
        if (sending === id) return status(labels.syncing);
        const edit = pending.get(id);
        const row = rows.get(id) || edit?.row;
        if (!row) return;
        const locked = !open() || !rows.has(id);
        const conflict = edit?.conflict && rows.has(id);
        active = {row, expected:edit?.operation_id, version:conflict ? row.version : edit?.version ?? row.version, locked};
        dirty = false;
        el('item-name').textContent = row.name || row.asset_tag;
        el('item-tag').textContent = details(row);
        el('qty').max = row.item_type === 'assets' ? 1 : 10000000;
        el('qty').value = edit?.quantity ?? row.counted_quantity ?? (scanned && row.item_type === 'assets' ? 1 : '');
        el('note').value = edit ? edit.note : row.note || '';
        el('conflict').hidden = !conflict;
        if (conflict) {
            el('theirs').textContent = [row.counted_quantity ?? labels.not_set, row.note].filter(value => value != null && value !== '').join(' · ');
            el('mine').textContent = edit.note ? edit.quantity + ' · ' + edit.note : edit.quantity;
        }
        alertEditor(locked ? (open() ? labels.not_countable : labels.locked) : edit?.error);
        for (const key of ['qty','note','plus','minus','remove','photo']) el(key).disabled = locked;
        el('attachment').hidden = el('save').hidden = locked;
        el('save').textContent = conflict ? labels.replace : labels.save;
        el('discard').hidden = !edit;
        el('discard').textContent = rows.has(id) ? labels.use_remote : labels.drop;
        el('photo').value = '';
        preview(edit?.photo || null);
        el('editor').showModal();
        el('editor').scrollTop = 0;
    }
    function closeEditor() {
        if (busy || (dirty && !confirm(labels.abandon))) return;
        active = null;
        preview(null);
        el('editor').close();
        if (pending.size || !token) schedule(200, false);
    }
    function operationId() {
        if (crypto.randomUUID) return crypto.randomUUID();
        const bytes = crypto.getRandomValues(new Uint8Array(16));
        bytes[6] = (bytes[6] & 15) | 64;
        bytes[8] = (bytes[8] & 63) | 128;
        return Array.from(bytes, (byte, i) => ([4,6,8,10].includes(i) ? '-' : '') + byte.toString(16).padStart(2,'0')).join('');
    }
    let busy = false;
    function setBusy(value) {
        busy = value;
        for (const id of ['save','close','discard','photo','remove']) el(id).disabled = value || (active?.locked && ['photo','remove'].includes(id));
    }
    async function commit(discard) {
        if (!active || paused || busy || (!discard && (active.locked || !open()))) return;
        if (discard && !confirm(labels.discard)) return;
        const {row, version, expected} = active;
        setBusy(true);
        try {
            const next = discard ? null : {id:row.id, row, version, quantity:el('qty').valueAsNumber,
                note:el('note').value, operation_id:operationId(), photo};
            const changed = await update(row.id, expected, next);
            dirty = false;
            setBusy(false);
            closeEditor();
            render();
            status(changed ? (discard ? labels.resolved : labels.saved) : labels.changed, !changed);
        } catch {
            setBusy(false);
            alertEditor(labels.db_error);
        }
    }
    function readImage(blob) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onerror = () => reject(reader.error);
            reader.onload = () => resolve(reader.result);
            reader.readAsDataURL(blob);
        });
    }
    function preview(blob) {
        photo = blob;
        const image = el('preview').querySelector('img');
        image.removeAttribute('src');
        el('preview').hidden = !blob;
        if (blob) readImage(blob).then(url => { if (photo === blob) image.src = url; }).catch(() => alertEditor(labels.bad_photo));
    }
    async function attach() {
        const file = el('photo').files[0];
        if (!file || !active || busy) return;
        setBusy(true);
        try {
            const image = new Image();
            image.src = await readImage(file);
            await image.decode();
            const canvas = document.createElement('canvas');
            const scale = Math.min(1, 1600 / Math.max(image.naturalWidth, image.naturalHeight));
            canvas.width = Math.round(image.naturalWidth * scale);
            canvas.height = Math.round(image.naturalHeight * scale);
            canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', .85));
            if (!blob || blob.size > 5242880) throw new Error();
            dirty = true;
            preview(blob);
            alertEditor('');
        } catch { alertEditor(labels.bad_photo); }
        finally {
            el('photo').value = '';
            setBusy(false);
        }
    }

    const video = el('camera').querySelector('video');
    let cameraAttempt = 0;
    function stopCamera() {
        cameraAttempt++;
        clearTimeout(frame);
        cameraStream?.getTracks().forEach(track => track.stop());
        cameraStream = video.srcObject = null;
        el('camera').close();
    }
    async function scan() {
        if (paused || !open() || el('camera').open) return;
        const attempt = ++cameraAttempt;
        el('camera').showModal();
        try {
            const stream = await navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:'environment'}, width:{ideal:1280}}, audio:false});
            if (attempt !== cameraAttempt) return stream.getTracks().forEach(track => track.stop());
            cameraStream = video.srcObject = stream;
            await video.play();
            let native, reader, tries = 0;
            if (window.BarcodeDetector) {
                try { native = new BarcodeDetector(); } catch { /* Use the bundled decoder. */ }
            }
            const detect = async () => {
                if (attempt !== cameraAttempt) return;
                let code;
                if (native) {
                    try { code = (await native.detect(video))[0]?.rawValue; } catch { native = null; }
                }
                if (attempt !== cameraAttempt) return;
                if (!code && video.videoWidth && (!native || ++tries % 3 === 0)) {
                    reader ??= new ZXing.BrowserMultiFormatReader();
                    try { code = reader.decode(video).getText(); } catch { /* Wait for an in-focus frame. */ }
                }
                if (code) {
                    stopCamera();
                    lookup(code);
                } else frame = setTimeout(detect, 230);
            };
            await detect();
        } catch {
            if (attempt === cameraAttempt) {
                stopCamera();
                status(labels.camera_failed, true);
            }
        }
    }
    async function clearDevice() {
        if (syncing || pending.size || !confirm(labels.confirm_clear)) return;
        let removed = false;
        try {
            await transaction(['session','rows','pending'], 'readwrite', stores => {
                const count = stores.pending.count();
                count.onsuccess = () => {
                    if (count.result) return;
                    stores.session.clear();
                    stores.rows.clear();
                    removed = true;
                };
            });
            if (!removed) return readDevice();
            channel?.postMessage('cleared');
            pause();
            status(labels.cleared);
            if (window.caches) await (await caches.open(cacheName)).delete(shell);
        } catch { status(labels.db_error, true); }
    }

    el('sync').onclick = () => sync();
    el('reload').onclick = () => location.reload();
    el('clear').onclick = clearDevice;
    el('more').onclick = () => { limit += 30; render(); };
    for (const button of document.querySelectorAll('[data-filter]')) {
        button.onclick = () => { filter = button.dataset.filter; limit = 30; el('term').value = ''; render(); };
    }
    el('term').oninput = () => { limit = 30; render(); };
    el('search').onsubmit = event => { event.preventDefault(); lookup(el('term').value); };
    el('scan').onclick = scan;
    el('stop').onclick = stopCamera;
    el('camera').oncancel = stopCamera;
    el('count').oninput = () => { dirty = true; };
    el('count').onsubmit = event => { event.preventDefault(); commit(false); };
    el('discard').onclick = () => commit(true);
    el('close').onclick = closeEditor;
    el('editor').oncancel = event => { event.preventDefault(); closeEditor(); };
    for (const id of ['plus','minus']) {
        el(id).onclick = () => {
            const input = el('qty');
            input.value = Math.max(0, Math.min(Number(input.max), Number(input.value) + (id === 'plus' ? 1 : -1)));
            dirty = true;
        };
    }
    el('photo').onchange = attach;
    el('remove').onclick = () => { preview(null); dirty = true; };
    window.addEventListener('offline', () => { connected(false); token = null; });
    window.addEventListener('online', () => schedule());
    window.addEventListener('pagehide', stopCamera);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) stopCamera();
        else if (!active) schedule();
    });
    el('offline-ready').textContent = labels.stay;
    connected(navigator.onLine);
    sync();
})();
