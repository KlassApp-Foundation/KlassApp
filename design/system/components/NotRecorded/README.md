Says that a value was never recorded, instead of showing 0. (Rule V2-6, proposed 2026-11-29.)

```jsx
<NotRecorded />                       // Not recorded
<NotRecorded>Gender not recorded</NotRecorded>
```

- Use it in lists, rows and detail pages, once per group, not on every row of a group.
- **Never use it in a KPI tile.** A tile shows the em dash, which means "not synced yet".
- Marks keep the approved dash: a missing mark is written the dash and counts as 0 in totals.
- Muted text is `--d-text-secondary` (4.76:1 on white). It stays readable on purpose.
