Which exam sets count on the end-of-term report, and by how much: a switch and a weight for each set, a total that must reach 100, and a bar showing the mix.

> Added 12 November 2026. Designed ahead of the app: the report settings screen being built uses this as its contract.

```jsx
<ReportMix
  sets={[
    { id: 'bot', name: 'Beginning of Term', short: 'Beginning', detail: 'Out of 100', on: false, weight: 0 },
    { id: 'mid', name: 'Mid Term',          short: 'Mid Term',  detail: 'Out of 100', on: true,  weight: 30 },
    { id: 'eot', name: 'End of Term',       short: 'End of Term', detail: 'Out of 100', on: true, weight: 70 },
  ]}
  onChange={setSets}
/>
```

## How it behaves

- Turning a set off greys its row and takes its weight out of the total. Its weight field is disabled.
- The total line reads "Adds up to 100" in green with a tick, or says exactly how far off it is ("30 more to reach 100", "10 over 100") in amber.
- The bar shows only the sets that are on and have a weight, in the order given, each labelled with its name and percentage.
- `onChange` receives the whole updated list. Without `onChange` the control is read-only, for showing a past mix.

## Rules

- Don't let the setting be saved unless the total is exactly 100 and at least one set is on.
- The default for a new school is End of Term 100.
- Say beside it that a change applies from the next release, and that reports already released keep the mix they were released with (`StatusBanner variant="info"`).
- Every exam set still gets its own report when it's released. This control is only about the end-of-term report.
- Only admins and head teachers can change it.

## What you provide

Quick-choice buttons, if you want them ("End of Term only", "Mid Term 30 · End of Term 70"), the Save and Cancel buttons, and the preview of how the mix line reads on the report.
