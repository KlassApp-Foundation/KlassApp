A group of list rows under one heading with a count, so a status is said once, not as a pill on every row. (Rule V2-5, proposed 2026-11-29.) Contains `ListGroup` and `ListRow`.

```jsx
<ListGroup title="In progress" count={9}>
  <ListRow href="/exams/4" title={<><ClassLabel name="Primary Four" /> Social Studies</>} meta="6 of 6 entered" />
  <ListRow title="Primary Six English" meta="10 of 10 entered">Due Fri</ListRow>
</ListGroup>
```

- The heading is Sora 600, 1rem, with the count in normal weight and muted text.
- A row is at least 56 px tall. Its title is a link when `href` is set, and the link is 44 px tall.
- `meta` is one muted line under the title. Anything passed as children goes in the right-hand slot.
- The rows sit in a white card with a hairline border, 14 px radius, as other cards do.
