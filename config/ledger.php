<?php

// Ledger shell (design handoff 2026-12-02). PR 0 applies it to the teacher layout only.
return [
    // Link the teacher sidebar with wire:navigate so pages swap without a full reload and the
    // Toshi panel (kept under @persist) keeps its conversation. This is a spike: if page scripts,
    // jQuery or the Vue root break on a swap, set LEDGER_WIRE_NAVIGATE=false and every link is a
    // normal full page load (the conversation then comes back from the server).
    // Default OFF: the spike found that the shared chrome scripts (sidebar collapse toggle, command
    // palette) are not swap-safe yet, so a swap leaves the collapse toggle dead. See knowledge.md.
    'wire_navigate' => (bool) env('LEDGER_WIRE_NAVIGATE', false),
];
