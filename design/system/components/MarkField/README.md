The no-mark control and the mark input on their own, for a marks grid where the learner's name sits in another column.

> Added 12 November 2026. Designed ahead of the app: the marks screens being built use this as their contract.

```jsx
<MarkField value="64" state="saved" name="Aiden Walker" size="desktop" onChange={setMark} onToggleNoMark={toggleNoMark} />
<MarkField state="nomark" name="Carlos Mendes" />
```

## Sizes

`phone` (default): a 52 by 48px control and a 76 by 48px field, so both are comfortable under a thumb. `desktop`: 44px tall, the field 88px wide, for a table cell.

## States

The field's border and fill follow `state`: a solid border for `saved`, a 2px amber border for `pending`, a 2px red border for `error`, a blue ring for `typing`, a dashed border for `blank`, and a grey fill showing an en dash for `nomark`. Pair it with `SaveStatus` so the state is also written in words.

## Rules

- Always pass `name`: it becomes "Mark for …" and "No mark for …" for screen readers.
- The field asks for the numeric keypad. **ABS is for attendance only**, so the field never shows or accepts it.
- Set `showNoMark={false}` only where a missing mark is recorded somewhere else on the same screen. `showAbs`, `onToggleAbsent` and the `absent` state are retired names and still work.
- Without `onChange` the field is read-only: use that for a locked, released sheet.
