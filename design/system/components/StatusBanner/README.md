A short message about the state of the page: working offline, a record check that passed, or a plain piece of information.

> Added 12 November 2026. Designed ahead of the app: the marks screens being built use this as their contract.

```jsx
<StatusBanner variant="offline" title="You're offline.">
  Your marks are kept on this phone and will save by themselves when you're back online. <strong>2 not saved yet.</strong>
</StatusBanner>

<StatusBanner variant="verified" title="Record check passed." code="7F3A C91E 04B2" action={<Button variant="outline" size="sm">Check again</Button>}>
  These marks match the copy saved at release.
</StatusBanner>
```

## Variants

| `variant` | Colour | Use it for |
|---|---|---|
| `offline` | Amber | The connection is down or weak. Say what is kept, what will happen, and how many items are waiting. |
| `verified` | Green | A released record still matches the copy saved at release. `code` shows its fingerprint. |
| `info` | Blue | A rule the person should know before they act, such as "This applies from the next release." |

## Rules

- One or two sentences. Lead with a bold `title` that states the situation, then say what happens next.
- It announces itself to screen readers (`role="status"`), so use it for things that are true now, not for marketing or tips.
- At most one `action`, and it must be optional: nothing on the page should depend on pressing it.
- Never use it for an error that blocks the person. Put that beside the control that failed.
