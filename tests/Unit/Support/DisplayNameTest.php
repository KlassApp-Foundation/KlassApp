<?php

namespace Tests\Unit\Support;

use App\Support\DisplayName;
use PHPUnit\Framework\TestCase;

class DisplayNameTest extends TestCase
{
    // -------------------------------------------------------------------------
    // proper()
    // -------------------------------------------------------------------------

    #[\PHPUnit\Framework\Attributes\DataProvider('properCasesProvider')]
    public function test_proper_converts_all_caps_names(string $input, string $expected): void
    {
        $this->assertSame($expected, DisplayName::proper($input));
    }

    /** @return array<string, array{string, string}> */
    public static function properCasesProvider(): array
    {
        return [
            'basic all-caps name'            => ['AMARA OPIO',          'Amara Opio'],
            'lowercase name'                 => ['beatrice atim',        'Beatrice Atim'],
            'mixed input left as stored'     => ['comFORT NALULE',       'comFORT NALULE'],
            'single word'                    => ['HILLCREST',            'Hillcrest'],
            'empty string'                   => ['',                     ''],
            'null-like blank'                => ['   ',                  ''],

            // Mc/Mac prefixes
            'Mac prefix'                     => ['MACDONALD',            'MacDonald'],
            'Mc prefix'                      => ['MCDONALD',             'McDonald'],
            'Mc in middle'                   => ['PETER MCDONALD SMITH', 'Peter McDonald Smith'],

            // Known acronyms must stay uppercase
            'SST acronym'                    => ['SST',                  'SST'],
            'ICT acronym'                    => ['ICT',                  'ICT'],
            'PE acronym'                     => ['PE',                   'PE'],
            'RE acronym'                     => ['RE',                   'RE'],
            'CRE acronym'                    => ['CRE',                  'CRE'],
            'IRE acronym'                    => ['IRE',                  'IRE'],
            'PTC acronym'                    => ['PTC',                  'PTC'],
            'MTC acronym'                    => ['MTC',                  'MTC'],
            'HSC acronym'                    => ['HSC',                  'HSC'],
            'IST acronym'                    => ['IST',                  'IST'],

            // Acronyms embedded in a subject label
            'subject with SST acronym'       => ['PRIMARY FOUR SST',     'Primary Four SST'],
            'subject with ICT acronym'       => ['COMPUTER ICT STUDIES', 'Computer ICT Studies'],

            // Class labels stay intact (not acronyms, just title-cased)
            'class label P.4'                => ['P.4',                  'P.4'],
            'primary four label'             => ['PRIMARY FOUR',         'Primary Four'],

            // Apostrophes — capitalise only when apostrophe follows a single leading letter
            // AND the word after the apostrophe has more than one letter.
            "apostrophe in name"             => ["O'BRIEN",              "O'Brien"],
            "d-apostrophe prefix"            => ["D'ARCY",               "D'Arcy"],
            "possessive stays lowercase"     => ["TEACHER'S GUIDE",      "Teacher's Guide"],
            "possessive in proper name"      => ["ST. MARY'S",           "St. Mary's"],

            // Single-letter word possessives — 'S must NOT be capitalised to 'S
            "stream label possessive"        => ["CLASS A'S REGISTER",   "Class A's Register"],
            "stream B possessive"            => ["STREAM B'S MARKS",     "Stream B's Marks"],

            // Roman numerals preserved after conversion
            'roman numeral II in subject'    => ['MATHEMATICS PAPER II',  'Mathematics Paper II'],
            'roman numeral in parentheses'   => ['PRIMARY 4 (III)',        'Primary 4 (III)'],

            // Parenthesised abbreviation preserved
            'abbreviation in parentheses'    => ['ENGLISH LANGUAGE (EL)', 'English Language (EL)'],

            // Mixed-case values left as stored
            'mixed case left as stored'          => ['DeShawn Brown',      'DeShawn Brown'],
            'lowercase mixed left as stored'     => ['van der Berg',       'van der Berg'],
            'apostrophe mixed left as stored'    => ["d'Souza",            "d'Souza"],

            // Hyphen handled by MB_CASE_TITLE
            'hyphen all caps'                => ['NAKATO-KISAKYE',         'Nakato-Kisakye'],
        ];
    }

    public function test_proper_returns_empty_string_for_null(): void
    {
        $this->assertSame('', DisplayName::proper(null));
    }

    // -------------------------------------------------------------------------
    // title() – regression guard; must not break existing behaviour
    // -------------------------------------------------------------------------

    public function test_title_converts_all_caps_to_title_case(): void
    {
        $this->assertSame('Amara Opio', DisplayName::title('AMARA OPIO'));
    }

    public function test_title_returns_empty_for_null(): void
    {
        $this->assertSame('', DisplayName::title(null));
    }

    // -------------------------------------------------------------------------
    // initials() – regression guard
    // -------------------------------------------------------------------------

    public function test_initials_returns_first_two_letters(): void
    {
        $this->assertSame('AO', DisplayName::initials('Amara Opio'));
    }

    public function test_initials_returns_question_mark_for_empty(): void
    {
        $this->assertSame('?', DisplayName::initials(''));
    }
}
