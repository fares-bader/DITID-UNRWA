<style id="inventory-print-styles">
    body.inventory-print { margin:0 auto; padding:20px; background:white; color:#192e41; font:13px/1.5 Arial,Tahoma,sans-serif; }
    .inventory-print .print-logo { max-height:46px; max-width:190px; vertical-align:middle; }
    .inventory-print :is(h2,h3,h4) { color:#183e5b; break-after:avoid; line-height:1.35; }
    .inventory-print h2 { font-size:20px; padding-bottom:8px; border-bottom:2px solid #21668a; }
    .inventory-print :is(table.inventory,.details-table) { border-collapse:collapse; width:100%; margin-bottom:18px; }
    .inventory-print :is(table.inventory,.details-table) :is(th,td) { border:1px solid #8394a3; padding:5px 7px; font-size:12px; text-align:start; overflow-wrap:anywhere; }
    .inventory-print :is(table.inventory,.details-table) th { background:#eaf1f6; color:#14354d; }
    .inventory-print thead { display:table-header-group; }
    .inventory-print tr { break-inside:avoid; }
    @media print {
        body.inventory-print { padding:0; color:black; print-color-adjust:exact; }
        .inventory-print .hidden-print { display:none!important; }
        .inventory-print .signature-boxes { page-break-after:always; }
        .inventory-print .fixed-table-body { height:auto!important; overflow:visible!important; }
    }
</style>
