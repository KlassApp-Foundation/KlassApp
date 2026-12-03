<?php

namespace App\Support;

/**
 * Title case for showing a person's name. Stored values are left unchanged.
 */
final class DisplayName
{
    /**
     * Acronyms that must stay fully uppercase even after title-casing.
     *
     * @var list<string>
     */
    private const ACRONYMS = ['SST', 'ICT', 'PE', 'RE', 'CRE', 'IRE', 'PTC', 'MTC', 'HSC', 'IST'];

    /**
     * Roman numerals (I–X) that must stay uppercase after title-casing.
     *
     * @var list<string>
     */
    private const ROMAN_NUMERALS = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'];

    /**
     * Convert a name or label to proper display case.
     *
     * Only converts values that are entirely uppercase or entirely lowercase.
     * Mixed-case values (e.g. DeShawn, van der Berg, d'Souza) are returned as stored.
     *
     * When converting, additionally:
     * - restores Mc/Mac prefixes (McDONALD → McDonald)
     * - capitalises after apostrophe (O'BRIEN → O'Brien)
     * - preserves known acronyms (SST, ICT, PE …)
     * - preserves roman numerals I–X
     * - preserves parenthesised abbreviations such as (EL), (III)
     * - keeps ordinal suffixes lowercase (3RD → 3rd, 1ST TERM → 1st Term)
     *
     * Never pass class or stream codes ("P.3 CT", "KLS") through this method: an
     * all-caps code is indistinguishable from an all-caps name, so it would be
     * title-cased. Show those exactly as stored (see DisplayNameTest).
     */
    public static function proper(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        // Strip non-letter characters to check the case of letter characters only.
        $letterChars = (string) preg_replace('/[^\pL]/u', '', $value);
        if ($letterChars !== '') {
            $hasUpper = $letterChars !== mb_strtolower($letterChars, 'UTF-8');
            $hasLower = $letterChars !== mb_strtoupper($letterChars, 'UTF-8');
            if ($hasUpper && $hasLower) {
                // Mixed-case: leave the value exactly as stored.
                return $value;
            }
        }

        $titled = mb_convert_case(mb_strtolower($value, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');

        // Fix Mc/Mac prefixes: "Mcdonald" → "McDonald"
        $titled = (string) preg_replace_callback(
            '/\b(Mc|Mac)([a-z])/u',
            static fn (array $m): string => $m[1] . mb_strtoupper($m[2], 'UTF-8'),
            $titled
        );

        // Capitalise after apostrophe only when a single letter precedes it at a word
        // boundary AND at least one more letter follows the matched character.
        // O'brien → O'Brien, D'arcy → D'Arcy, N'golo → N'Golo.
        // Single-letter possessives/contractions are left untouched:
        //   A's → A's   B's → B's   Teacher's → Teacher's   Mary's → Mary's
        $titled = (string) preg_replace_callback(
            '/\b([A-Z])\'([a-z])(?=[a-z])/u',
            static fn (array $m): string => $m[1] . "'" . mb_strtoupper($m[2], 'UTF-8'),
            $titled
        );

        // Ordinals: title-casing turns "3rd" into "3Rd". Digits followed by st/nd/rd/th
        // keep a lowercase suffix.
        $titled = (string) preg_replace_callback(
            '/(?<![\pL\pN])(\d+)(St|Nd|Rd|Th)(?![\pL\pN])/u',
            static fn (array $m): string => $m[1] . mb_strtolower($m[2], 'UTF-8'),
            $titled
        );

        // Split on whitespace, preserving delimiter tokens so we can rejoin.
        $parts = preg_split('/(\s+)/u', $titled, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$titled];

        return implode('', array_map(static function (string $part): string {
            $upper = mb_strtoupper($part, 'UTF-8');

            // Preserve parenthesised abbreviations and roman numerals: (EL), (III), (IV) …
            if (preg_match('/^\(([A-Z]+)\)$/u', $upper, $m)) {
                return in_array($m[1], self::ROMAN_NUMERALS, true) || mb_strlen($m[1]) <= 5
                    ? '(' . $m[1] . ')'
                    : $part;
            }

            if (in_array($upper, self::ACRONYMS, true)) {
                return $upper;
            }

            if (in_array($upper, self::ROMAN_NUMERALS, true)) {
                return $upper;
            }

            return $part;
        }, $parts));
    }

    public static function title(?string $name): string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return '';
        }

        return mb_convert_case(mb_strtolower($name), MB_CASE_TITLE, 'UTF-8');
    }

    public static function initials(?string $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $letters = '';
        foreach (array_slice(array_values(array_filter($parts)), 0, 2) as $part) {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $letters !== '' ? $letters : '?';
    }
}
