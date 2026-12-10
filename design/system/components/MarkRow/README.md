One learner in a marks list: their name and KLS number, whether the mark is saved, a no-mark control and the mark field.

> Added 12 November 2026. Designed ahead of the app: the marks screens being built use this as their contract. Once they ship, the app's code is the source and this entry is re-synced from it.

```jsx
<MarkRow
  name="Chloe Nakato"
  number="KLS0003950"
  group="Primary Five E"
  value="57"
  state="pending"
  onChange={setMark}
  onToggleNoMark={toggleNoMark}
/>
```

## States

| `state` | Status words | When |
|---|---|---|
| `saved` | Saved | The server has confirmed the mark. Never before. |
| `pending` | Not saved yet | The mark is typed but not confirmed, online or offline. The row turns amber and keeps the value. |
| `error` | Check this mark (or your own words, such as "Above 100") | The value can't be accepted. Pass `statusLabel` to say why. |
| `typing` | Typing | The field has focus. |
| `blank` | Not entered | No mark yet. The field is dashed. |
| `nomark` | Saved · no mark | No mark was given. The field shows an en dash (–), the control is pressed, and the mark counts as 0 in totals. `absent` is the retired name and still works. |

## Rules

- A typed mark is never cleared because a save failed. Keep it, show `pending`, and retry.
- The status is always written in words. The tick, the clock and the colours only support the words.
- **ABS is for attendance only** (decision 2026-11-22). A marks list never shows ABS: a missing mark is the dash.
- Show the learner's KLS number in `number`, not an internal id.
- On phones use the default `size="phone"` (48px controls). In a desktop grid use `size="desktop"` or `MarkField` on its own.

## What you provide

The list around the rows (a white card with a 14px radius and hidden overflow), the saving logic that moves a row from `pending` to `saved`, and the "Next learner" control. `SaveStatus` is exported on its own for places that need only the status words.
