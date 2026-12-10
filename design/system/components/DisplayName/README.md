Shows a stored name, subject or class label in normal case. Display only: it never changes what is stored, imported, printed on a report card or sent on WhatsApp. (Rule V2-1, proposed 2026-11-29.)

```jsx
<DisplayName>MATHEMATICS PAPER II</DisplayName>      // Mathematics Paper II
<DisplayName value={teacher.name} />
const text = properName('ENGLISH LANGUAGE (EL)');   // English Language (EL)
```

## Rules

- Convert a value **only when its letters are all upper case or all lower case.** Mixed-case values are returned as stored: `DeShawn Brown`, `van der Berg`, `d'Souza`, `comFORT NALULE`.
- Roman numerals I to X stay upper case: `Paper II`, `(III)`.
- Parenthesised abbreviations of up to five letters stay: `(EL)`. Known acronyms stay: SST, ICT, PE, RE, CRE, IRE, PTC, MTC, HSC, IST.
- `Mc` and `Mac` prefixes: `MCDONALD` becomes `McDonald`.
- After a single-letter prefix and an apostrophe the next letter is capitalised: `O'BRIEN` becomes `O'Brien`, `D'ARCY` becomes `D'Arcy`. Possessives are left alone: `Teacher's`, `St. Mary's`, `Class A's`.
- Labels such as `P.4` and `S.1` stay as they are. Hyphenated names are converted part by part: `Nakato-Kisakye`.
- **Ordinals stay lower case:** `3rd Grade`, `1st Term`, `2nd Term`. A letter after a digit is otherwise capitalised, so `1A` and `2A` keep their capital.

## Same as the app

This is a port of the app's `App\Support\DisplayName::proper`. On 467 test strings, including all 41 cases in the app's unit tests, the two give the same result, with one exception: **the app's helper writes `3Rd Grade` and `1St Term`.** The port writes `3rd` and `1st`. The app should be changed to match; until then, any screen that can show an ordinal differs from this component.

Not covered: Turkish dotted I and other locale-specific case rules.
