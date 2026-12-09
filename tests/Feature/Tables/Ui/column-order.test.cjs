const { test } = require('node:test');
const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');

const root = path.resolve(__dirname, '../../../..');

test('saved column order keeps headers, formatted cells and footers aligned after reload', async () => {
    const browser = await chromium.launch({ headless: true, channel: process.env.PLAYWRIGHT_CHANNEL || undefined });
    try {
        const page = await browser.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.route('http://column-order.test/**', route => {
            const filename = new URL(route.request().url()).pathname.slice(1);
            const files = {
                'jquery.js': 'node_modules/jquery/dist/jquery.js',
                'ui.js': 'node_modules/jquery-ui/dist/jquery-ui.js',
                'table.js': 'public/js/dist/bootstrap-table.js',
                'table.css': 'public/css/dist/bootstrap-table.css'
            };
            if (files[filename]) {
                return route.fulfill({ contentType: filename.endsWith('.css') ? 'text/css' : 'text/javascript', body: fs.readFileSync(path.join(root, files[filename])) });
            }
            return route.fulfill({ contentType: 'text/html', body: `<!doctype html><html><head><link rel="stylesheet" href="/table.css"></head><body>
                <table id="stock"></table><script src="/jquery.js"></script><script src="/ui.js"></script><script src="/table.js"></script>
                <script>
                window.startTable = function (key) {
                    $('#stock').bootstrapTable({
                        cookie: true, cookieIdTable: key, cookieStorage: 'localStorage', cookieExpire: '2y',
                        reorderableColumns: true, showColumns: true, showFooter: true,
                        columns: [
                            {field:'name',title:'Name',formatter:v=>'Name: '+v,footerFormatter:()=> 'Names total'},
                            {field:'hidden',title:'Hidden',visible:false,formatter:v=>'Hidden: '+v},
                            {field:'serial',title:'Serial',formatter:v=>'Serial: '+v,footerFormatter:()=> 'Serials total'},
                            {field:'quantity',title:'Quantity',formatter:v=>'Quantity: '+v,footerFormatter:()=> 'Quantity total'}
                        ],
                        data: [{name:'Laptop',hidden:'Secret',serial:'SN123',quantity:7}]
                    });
                };
                </script></body></html>` });
        });
        await page.goto('http://column-order.test/');
        const inspect = () => page.evaluate(() => ({
            fields: $('#stock thead th[data-field]').map(function () { return this.dataset.field; }).get(),
            cells: $('#stock tbody tr:first td').map(function () { return $(this).text(); }).get(),
            footer: $('#stock').data('bootstrap.table').$tableFooter.find('th').map(function () { return $(this).text(); }).get()
        }));
        const checkAlignment = async () => {
            const actual = await inspect();
            const cells = { name: 'Name: Laptop', serial: 'Serial: SN123', quantity: 'Quantity: 7', hidden: 'Hidden: Secret' };
            assert.deepEqual(actual.cells, actual.fields.map(field => cells[field]));
            const footers = { name: 'Names total', serial: 'Serials total', quantity: 'Quantity total', hidden: '' };
            assert.deepEqual(actual.footer, actual.fields.map(field => footers[field]));
            return actual;
        };

        // The previous release saved only the positions of visible headings.
        await page.evaluate(() => {
            localStorage.setItem('user-1-assets.bs.table.reorderColumns', JSON.stringify({quantity:0,name:1,serial:2,removed:3}));
            startTable('user-1-assets');
        });
        assert.deepEqual((await checkAlignment()).fields, ['quantity', 'name', 'serial']);
        await page.evaluate(() => $('#stock').bootstrapTable('showColumn', 'hidden'));
        await checkAlignment();
        await page.evaluate(() => $('#stock').bootstrapTable('hideColumn', 'hidden'));

        const serialHeader = await page.locator('#stock thead th[data-field="serial"] .th-inner').boundingBox();
        const firstHeader = await page.locator('#stock thead th[data-field="quantity"] .th-inner').boundingBox();
        await page.mouse.move(serialHeader.x + serialHeader.width / 2, serialHeader.y + serialHeader.height / 2);
        await page.mouse.down();
        await page.waitForSelector('.dragtable-sortable');
        await page.mouse.move(firstHeader.x + 2, firstHeader.y + firstHeader.height / 2, { steps: 15 });
        await page.mouse.up();
        await page.waitForFunction(() => $('#stock thead th[data-field]').first().attr('data-field') === 'serial'
            && !document.querySelector('.dragtable-sortable'));
        assert.deepEqual((await checkAlignment()).fields, ['serial', 'quantity', 'name']);
        await page.reload();
        await page.evaluate(() => startTable('user-1-assets'));
        assert.deepEqual((await checkAlignment()).fields, ['serial', 'quantity', 'name']);
        await page.evaluate(() => $('#stock').bootstrapTable('load', [{name:'Laptop',hidden:'Secret',serial:'SN123',quantity:7}]));
        await checkAlignment();

        for (const key of ['user-2-assets', 'user-1-components', 'user-1-accessories', 'user-1-consumables']) {
            await page.reload();
            await page.evaluate(key => startTable(key), key);
            assert.deepEqual((await checkAlignment()).fields, ['name', 'serial', 'quantity']);
        }
        await page.reload();
        await page.evaluate(() => {
            localStorage.setItem('broken.bs.table.reorderColumns', '{bad json');
            startTable('broken');
        });
        await checkAlignment();
        assert.deepEqual(errors, []);
    } finally {
        await browser.close();
    }
});
