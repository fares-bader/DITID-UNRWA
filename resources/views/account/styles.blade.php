<style>
    .employee-space { color:var(--work-text); display:grid; gap:16px; overflow-wrap:anywhere; }
    .employee-space .ep-grid { display:grid; grid-template-columns:minmax(0,1.15fr) minmax(0,1fr); gap:16px; align-items:start; }
    .employee-space .ep-column { display:grid; gap:16px; min-width:0; }
    .employee-space .ep-panel, .employee-space .ep-metric { background:var(--work-surface); color:var(--work-text); border:1px solid var(--work-line); border-radius:12px; padding:16px 18px; min-width:0; box-shadow:0 2px 4px #12345606; }
    .employee-space .ep-bar, .employee-space .ep-actions, .employee-space .ep-row { display:flex; align-items:center; flex-wrap:wrap; gap:10px; }
    .employee-space .ep-bar, .employee-space .ep-row { justify-content:space-between; }
    .employee-space h2, .employee-space h3 { margin:0; font-size:16px; font-weight:600; line-height:1.5; color:inherit; }
    .employee-space h3 { font-size:14px; color:var(--work-muted); margin-top:16px; }
    .employee-space .ep-bar i,.employee-space .ep-icon { color:var(--work-accent); margin-inline-end:5px; }
    .employee-space .ep-metrics { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; }
    .employee-space .ep-metric { display:flex; align-items:center; gap:12px; font-size:14px; text-decoration:none; }
    .employee-space .ep-metric:hover,.employee-space .ep-metric:focus { border-color:var(--work-accent); }
    .employee-space .ep-metric strong { display:block; font-size:23px; line-height:1.2; }
    .employee-space .ep-icon { display:grid; place-items:center; width:40px; height:40px; background:var(--work-soft); border-radius:10px; font-size:18px; flex:none; }
    .employee-space .ep-row { border-top:1px solid var(--work-line); margin-top:11px; padding-top:11px; }
    .employee-space .ep-row > :first-child { flex:1 1 145px; min-width:0; }
    .employee-space small,.employee-space .ep-empty { color:var(--work-muted); display:block; font-size:13px; margin:4px 0 0; }
    .employee-space .ep-empty { padding:14px 0 4px; }
    .employee-space .ep-pill { border-radius:12px; padding:3px 9px; background:var(--work-soft); color:var(--work-accent); font-size:13px; font-weight:600; }
    .employee-space .ep-late { color:#942d21; background:#ffe5de; }
    .employee-space .ep-done { color:#15624e; background:#dcf6ea; }
    .employee-space .ep-new { border-inline-start:3px solid var(--work-accent); padding-inline-start:12px; }
    .employee-space .pagination { display:flex; flex-wrap:wrap; margin:12px 0 0; }
    .employee-space .ep-actions .btn { white-space:normal; }
    .employee-space .ep-bar a.btn-primary i { color:inherit; }
    @media(max-width:990px) { .employee-space .ep-grid { grid-template-columns:minmax(0,1fr); } .employee-space .ep-metrics { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media(max-width:540px) { .employee-space .ep-metric { padding:10px; gap:7px; font-size:12px; } .employee-space .ep-icon { width:28px; height:32px; font-size:14px; margin:0; } }
    .employee-space .ep-identity { border-inline-start:4px solid var(--work-accent); }
    .employee-space .ep-person { display:flex; align-items:center; gap:12px; min-width:0; }
    .employee-space .ep-person img { border-radius:50%; object-fit:cover; }
    .employee-space .ep-person h2 { font-size:18px; }
    .employee-space .ep-actions form { margin:0; }
    .employee-space .ep-panel .ep-actions { justify-content:flex-start; }
    .employee-space .ep-panel .ep-actions > a { flex:0 1 auto; }
    .employee-space > * { min-width:0; }
    .employee-space .ep-table-title { padding-block:3px 12px; border-bottom:1px solid var(--work-line); }
    .employee-space .ep-table-title h2 { overflow-wrap:normal; word-break:normal; }
</style>
