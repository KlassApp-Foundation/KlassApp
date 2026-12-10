The exam sets of a term as tabs, each showing its own status, so a school can move between Beginning of Term, Mid Term and End of Term on one marks page.

> Added 12 November 2026. Designed ahead of the app: the marks screens being built use this as their contract. It is not a general-purpose Tabs component.

```jsx
<ExamSetTabs
  value="mid"
  onChange={setExamSet}
  sets={[
    { id: 'bot', name: 'Beginning of Term', short: 'Beginning', status: 'released',  note: '12 Oct · all 4 subjects' },
    { id: 'mid', name: 'Mid Term',          short: 'Mid',       status: 'approving', note: '3 of 4 subjects approved' },
    { id: 'eot', name: 'End of Term',       short: 'End',       status: 'open',      note: '1 of 4 subjects started' },
  ]}
/>
```

## Where it sits

Under the academic year and term selectors, above the mark sheet: year, then term, then exam set. Switching a tab changes the sheet and keeps the chosen class and stream.

## Status

| `status` | Words | Meaning |
|---|---|---|
| `released` | Released, with a lock | Families can see it. The sheet is read-only. |
| `approving` | Approving | Subjects are submitted and being approved. |
| `open` | Marks coming in | Teachers are still entering marks. |

Pass `statusLabel` to use the school's own words, and `note` for a short count.

## Layouts

Default: three wide tabs that wrap on narrow screens. `compact`: three equal tabs in one row for phones, showing `short` and the status words only; the full name is read out to screen readers.

## Rules

- Order the sets as they happen in the term, earliest first.
- The selected tab is shown by a thicker green border and a tinted fill, not by colour alone.
- Keep `note` to a few words. Longer detail belongs under the tabs.
