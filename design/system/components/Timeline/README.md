Who did what and when, newest first: the history of a class's marks, of one mark, or of a setting.

> Added 12 November 2026. Designed ahead of the app: the marks history screens being built use this as their contract.

```jsx
<Timeline events={[
  { kind: 'released', title: 'Released', who: 'Grace Achieng · Admin', when: '28 Oct, 16:12', detail: '103 learners. 134 parents were told on WhatsApp.' },
  { kind: 'approved', title: 'Approved · Science', who: 'Daniel Otieno · Class teacher', when: '28 Oct, 15:40' },
  { kind: 'changed',  title: 'Changed', change: '57 → 75', who: 'Ana Lima · Subject teacher', when: '28 Oct, 10:58' },
  { kind: 'returned', title: 'Sent back · Science', who: 'Daniel Otieno · Class teacher', when: '27 Oct, 17:20', note: 'Please re-check section B.' },
  { kind: 'entered',  title: 'Entered', change: '57', who: 'Ana Lima · Subject teacher', when: '24 Oct, 14:31' },
]} />
```

## Kinds

| `kind` | Marker | Use it for |
|---|---|---|
| `released` | Solid green circle | Marks or a report released to families. |
| `approved` | Green ring | A subject or class approved. |
| `returned` | Amber square outline | Sent back, with the note in `note`. |
| `changed` | Solid blue square | A value changed. Put the old and new value in `change`. |
| `entered` | Grey ring | Entered, saved, submitted, or anything else. |

The marker's shape differs as well as its colour, and the title always names the event, so nothing depends on colour alone.

## Rules

- Newest first. Show the most recent five to seven entries, with a "Show earlier entries" button beneath for the rest.
- `who` is the person's name and role. `when` is a date and time people recognise ("28 Oct, 16:12"), not "2 days ago".
- `note` is for words a person wrote (a reason for sending back or reopening). `detail` is for facts the system knows.
- Never leave out an entry to make the history look cleaner. It is the record.
