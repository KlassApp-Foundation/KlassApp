<?php

// The school admin dashboard is the v2 layout. There is no DASHBOARD_V2_ENABLED flag and no ?v2=1 switch.
//
// `ledger_enabled` gates the redesigned (Ledger) dashboards from the design handoff of 2026-12-02.
// Code default is false. Production leaves the variable unset; the demo environment sets it to true
// in its own environment, never by changing this default. PR 0 only adds the flag: nothing reads it
// yet, and the dashboard PRs that follow will.
return [
    'ledger_enabled' => (bool) env('DASHBOARD_LEDGER_ENABLED', false),
];
