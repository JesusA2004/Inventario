{{-- Hoja de estilos común de los PDF renderizados con Chromium (Browsershot). --}}
<style>
    :root {
        --ink: #172033;
        --ink-2: #3c4658;
        --muted: #6b7587;
        --rule: #d9dee7;
        --rule-soft: #eceff4;
        --navy: #1b4a8f;
        --tint: #f3f6fa;
        --ok: #1f7a4d;
        --warn: #9a5b00;
        --bad: #b42318;
    }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body {
        font-family: "Segoe UI", "Inter", "Helvetica Neue", Arial, sans-serif;
        color: var(--ink);
        font-size: 9pt;
        line-height: 1.35;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
        font-variant-numeric: tabular-nums;
    }
    .doc-head {
        display: grid;
        grid-template-columns: auto 1fr auto;
        align-items: end;
        gap: 6mm;
        padding-bottom: 4mm;
        border-bottom: 1.4pt solid var(--ink);
        margin-bottom: 5mm;
    }
    .doc-head img.logo { height: 11mm; width: auto; display: block; }
    .doc-head .org { font-size: 8pt; color: var(--muted); }
    .doc-head h1 { margin: 1mm 0 0; font-size: 17pt; font-weight: 650; letter-spacing: -0.01em; }
    .doc-head .meta { text-align: right; font-size: 8pt; color: var(--muted); line-height: 1.5; }
    .doc-head .meta b { color: var(--ink-2); font-weight: 600; }
    .filters { font-size: 8pt; color: var(--ink-2); margin: -2mm 0 5mm; }

    .kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(30mm, 1fr)); border: 0.6pt solid var(--rule); border-radius: 1.5mm; margin-bottom: 6mm; }
    .kpi { padding: 3mm 4mm; border-left: 0.6pt solid var(--rule); }
    .kpi:first-child { border-left: 0; }
    .kpi .v { font-size: 15pt; font-weight: 650; letter-spacing: -0.01em; }
    .kpi .l { font-size: 7.5pt; color: var(--muted); margin-top: 0.5mm; }

    .breakdown { margin-bottom: 6mm; break-inside: avoid; }
    h2 { font-size: 10.5pt; font-weight: 650; margin: 0 0 2.5mm; }
    .bars { display: grid; grid-template-columns: 42mm 1fr 14mm; gap: 1.6mm 3mm; align-items: center; }
    .bars .lbl { font-size: 8pt; color: var(--ink-2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .bars .track { height: 2.6mm; background: var(--rule-soft); border-radius: 0.6mm; overflow: hidden; }
    .bars .fill { height: 100%; background: var(--navy); }
    .bars .num { font-size: 8pt; text-align: right; font-weight: 600; }

    table { width: 100%; border-collapse: collapse; }
    thead { display: table-header-group; }
    tr { break-inside: avoid; }
    thead th {
        text-align: left; font-size: 7.5pt; font-weight: 600; color: var(--muted);
        padding: 1.8mm 2mm; border-bottom: 0.9pt solid var(--ink);
    }
    tbody td { padding: 1.7mm 2mm; border-bottom: 0.5pt solid var(--rule-soft); font-size: 8.4pt; vertical-align: top; }
    tbody tr:nth-child(even) td { background: #fafbfd; }
    td.mono, .mono { font-family: "Cascadia Mono", "Consolas", monospace; font-size: 7.9pt; }
    td.num { text-align: right; }
    .muted { color: var(--muted); }
    .ok { color: var(--ok); } .warn { color: var(--warn); } .bad { color: var(--bad); }
    .totals { margin-top: 4mm; font-size: 8.5pt; color: var(--ink-2); }
    .section { margin-top: 7mm; }
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 6mm; }
    dl.facts { display: grid; grid-template-columns: 34mm 1fr; gap: 1.4mm 4mm; margin: 0; font-size: 8.6pt; }
    dl.facts dt { color: var(--muted); }
    dl.facts dd { margin: 0; }
</style>
