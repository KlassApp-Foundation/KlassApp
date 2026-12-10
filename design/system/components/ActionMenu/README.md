One visible Actions button for a table row or card, with every other action inside it. (Rule V2-2, proposed 2026-11-29.) Replaces four inline buttons or icons per row.

```jsx
<ActionMenu items={[
  { label: 'Download marksheet', href: '/exams/12/marksheet' },
  { label: 'Import from spreadsheet', onClick: openImport },
  { label: 'Edit exam', href: '/exams/12/edit' },
  { label: 'Delete exam', danger: true, onClick: confirmDelete },
]} />
```

## Behaviour

- Built on `<details>`, so it opens and closes without script. Click outside or press Escape to close; Escape returns focus to the button.
- Every target, the button and each item, is 44 px tall.
- Put the destructive item last and mark it `danger`. A delete still goes through the confirm dialog.
- In a table that restacks to cards (767 px and under) the menu opens inline under the button instead of floating, and the button fills the card width. Set `data-label=""` on that cell, or leave the label off, so "Actions" is not shown twice.
- On desktop the table wrapper lets an open menu overflow it (`.ds-table-wrap:has(.ds-actionmenu[open])`). Browsers without `:has` support clip it at the wrapper edge; the card layout is unaffected.

## Props

`label` (default "Actions") · `items` (`label`, `href` or `onClick`, `danger`, `disabled`) · `align` (`end` default, `start`).
