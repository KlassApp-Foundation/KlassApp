The KlassApp status pill — use it for every state word in a table, list or detail header.

```jsx
<Badge variant="paid">Paid</Badge>
<Badge variant="pending" size="md">Awaiting approval</Badge>
```

## Variants

`paid` / `approved` / `active` share the green treatment (#e8f5e9 on #2e7d32); `unpaid` / `rejected` are red text (#b91c1c) on #fbe9e7; `warning` is dark amber text (#92400e) on #fff8e1; `pending` / `info` are slate text (#475569) on the warm neutral #f0eee6; `inactive` is the same slate on #e2e8f0. All clear 4.5:1. (Finding M-2, proposed 2026-11-29: the earlier red, amber and grey text read 4.12, 3.00 and 4.10:1.) Unknown values silently fall back to `info`.

## Sizes

`sm` (default, 3px/10px, 0.72rem) · `md` (5px/14px, 0.78rem).

Write the label in sentence case — "Paid", "Awaiting approval" — never all-caps, never with an emoji or dot prefix. For a dot indicator use `.ds-dot` + `.ds-dot-green` alongside plain text instead.
