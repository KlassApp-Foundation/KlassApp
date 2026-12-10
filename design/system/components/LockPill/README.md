Marks a released, locked record: a green pill with a lock, reading "Released and locked" unless you give it other words.

> Added 12 November 2026. Designed ahead of the app: the marks screens being built use this as their contract.

```jsx
<LockPill />
<LockPill>Released 28 Oct</LockPill>
```

## When to use it

Beside the title of a class's marks or a report once it has been released, where the page is now read-only. Follow it with a line saying who released it and when.

## Rules

- Use it only for something that is truly locked. For "approved" or "submitted", use `Badge`.
- Keep the words short and always include "released" or "locked", so the meaning doesn't rest on the icon.
- Reopening is a separate, deliberate action for admins and head teachers. When a record is reopened, the pill goes away.
