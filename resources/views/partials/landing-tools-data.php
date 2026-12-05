<?php

// The six tools the landing page shows, in one place, with what is true of each today.
// state: null = live; otherwise the short label shown next to the name (owner, 2026-12-04:
// every line must be true of the live product). Change a state here, nowhere else.
return [
    ['key' => 'whatsapp', 'name' => 'WhatsApp', 'state' => null],
    ['key' => 'email', 'name' => 'Email', 'state' => null],
    ['key' => 'slack', 'name' => 'Slack', 'state' => 'In testing'],
    ['key' => 'sms', 'name' => 'SMS', 'state' => 'Planned'],
    ['key' => 'drive', 'name' => 'Drive', 'state' => 'Planned'],
    ['key' => 'calendar', 'name' => 'Calendar', 'state' => null],
];
