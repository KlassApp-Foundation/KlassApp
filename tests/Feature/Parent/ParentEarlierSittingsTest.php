<?php

namespace Tests\Feature\Parent;

use Tests\TestCase;

/**
 * The parent and learner Marks page shows the latest released sitting open, and every earlier released
 * sitting as its own closed card that opens to that sitting's full marks table.
 */
class ParentEarlierSittingsTest extends TestCase
{
    public function test_P5_each_earlier_released_sitting_is_closed_and_opens_to_its_full_marks_table(): void
    {
        $group = fn (string $label, float $average, string $division, array $marks) => [
            'exam_type' => $label, 'average' => $average, 'division' => $division, 'aggregate' => 8,
            'subjects' => array_map(fn ($name, $score) => ['name' => $name, 'score' => $score], array_keys($marks), $marks),
        ];
        $bundle = [
            'grades' => [
                'registration_number' => 'KLS0000001',
                'exam_groups' => [
                    $group('2026 · Term II · Beginning of Term', 48, 'Div 3', ['English' => 41, 'Mathematics' => 55]),
                    $group('2026 · Term II · Mid Term', 58, 'Div 2', ['English' => 52, 'Mathematics' => 64]),
                    $group('2026 · Term II · End of Term', 71, 'Div 1', ['English' => 69, 'Mathematics' => 73]),
                ],
                'chart' => ['labels' => [], 'scores' => []],
            ],
            'headline' => ['has_unreleased' => false],
        ];

        $html = view('portal.partials.family-marks', ['bundle' => $bundle, 'links' => ['report' => '/parent/report']])->render();
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html);
        $xpath = new \DOMXPath($dom);

        $this->assertSame('2026 · Term II · End of Term', trim($xpath->evaluate('string(//*[@data-testid="parent-marks-card"]/h2)')));

        $cards = $xpath->query('//details[@data-testid="parent-earlier-sitting"]');
        $this->assertSame(2, $cards->length, 'each earlier sitting has its own card');
        $titles = [];
        foreach ($cards as $card) {
            $this->assertFalse($card->hasAttribute('open'), 'an earlier sitting starts closed');
            $titles[] = trim($xpath->evaluate('string(summary/span[1])', $card));
            $rows = [];
            foreach ($xpath->query('.//table/tbody/tr', $card) as $row) {
                $rows[trim($xpath->evaluate('string(th)', $row))] = trim($xpath->evaluate('string(td)', $row));
            }
            $this->assertCount(2, $rows, 'the card holds the sitting\'s full marks table');
            $this->assertSame(2, $xpath->query('.//*[contains(@class,"ka-mark-row")]', $card)->length, 'and its phone rows');
            $tables[$titles[count($titles) - 1]] = $rows;
        }

        $this->assertSame(['2026 · Term II · Mid Term', '2026 · Term II · Beginning of Term'], $titles, 'newest first');
        $this->assertSame(['English' => '52', 'Mathematics' => '64'], $tables['2026 · Term II · Mid Term']);
        $this->assertSame(['English' => '41', 'Mathematics' => '55'], $tables['2026 · Term II · Beginning of Term']);
        $this->assertStringContainsString('Division Div 2', $xpath->evaluate('string(//details[1])'));
        $this->assertStringNotContainsString('Earlier released results', $html);
        $this->assertSame(1, $xpath->query('//*[@data-testid="family-division"]')->length, 'the latest sitting keeps the only division test hook');
    }
}
