<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Report Card — {{ $learner->reportCardName() ?: 'Student' }}</title>
    <style>
        @page { margin: 0; }

        * { margin: 0; padding: 0; }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            font-weight: 600;
            line-height: 1.4;
            color: #1E293B;
            background: #fff;
        }

        .header-band {
            text-align: center;
            padding: 14px 22px 12px;
            border-bottom: 2px solid #0F172A;
        }

        .content-wrap { padding: 14px 16px; }

        .watermark {
            position: absolute;
            top: 330px;
            left: 50%;
            margin-left: -190px;
            width: 380px;
            opacity: 0.04;
        }

        .footer-band {
            text-align: center;
            padding: 8px 16px 14px;
            border-top: 2px solid #0F172A;
            font-family: 'DejaVu Serif', serif;
            font-size: 9px;
            color: #334155;
        }
        .powered { font-size: 9px; font-weight: 800; color: #22C55E; margin-top: 3px; }

        .next-term {
            text-align: center;
            font-family: 'DejaVu Serif', serif;
            font-size: 10px;
            font-weight: 700;
            color: #15803D;
            margin: 6px 0 10px;
        }

        .sig-table { width: 100%; border-collapse: collapse; margin: 4px 0 10px; }
        .sig-card { border: 1px solid #22C55E; border-top: 3px solid #15803D; background: #FCFDFB; padding: 10px 12px 8px; margin-bottom: 8px; }
        .sig-card-table { width: 100%; border-collapse: collapse; }
        .sig-card-table td { width: 50%; vertical-align: top; padding: 2px 10px; }
        .sig-card-table td + td { border-left: 1px solid #CFE8D6; }
        .comments-label { font-family: 'DejaVu Serif', serif; font-size: 8.5px; color: #15803D; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 3px; font-weight: 700; }
        .sig-table td { width: 50%; text-align: center; vertical-align: bottom; padding: 0 12px; }
        .sig-row { text-align: left; margin-top: 6px; border-top: 1px dashed #CFE8D6; padding-top: 6px; }
        .sig-dash { letter-spacing: 3px; color: #0F172A; }
        .sig-caption { font-family: 'DejaVu Serif', serif; font-size: 8.5px; text-transform: uppercase; letter-spacing: 1px; color: #475569; }

        .frame {
            border: 2px solid #0F172A;
            padding: 4px;
        }

        .frame-inner {
            border: 1px solid #22C55E;
            padding: 14px 18px 12px;
        }

        /* ── Header (logo left, details right) ── */
        /* Logo + details form one lockup, shrink-wrapped and centered as a
           unit (not stretched edge-to-edge) — the logo sits immediately
           left of the text rather than pinned to the page margin with the
           text centered independently, which left a lopsided gap between
           them. */
        .hdr-table { border-collapse: collapse; margin: 0 auto 10px; }
        .hdr-logo { text-align: left; vertical-align: middle; padding-right: 16px; }
        .hdr-details { text-align: center; vertical-align: middle; }
        .school-name {
            font-family: 'DejaVu Serif', serif;
            font-size: 24px;
            font-weight: 700;
            letter-spacing: 2px;
            color: #0F172A;
            text-transform: uppercase;
        }
        .school-meta {
            font-family: 'DejaVu Serif', serif;
            font-size: 12px;
            font-weight: 700;
            color: #475569;
            margin-top: 3px;
        }
        .school-meta-tel { font-size: 8.5px; }

        .doc-title-wrap { text-align: center; margin: 8px 0 14px; }
        .doc-title {
            display: inline-block;
            font-family: 'DejaVu Serif', serif;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 4px;
            color: #0F172A;
            text-transform: uppercase;
            padding: 7px 36px;
            border-top: 1px solid #0F172A;
            border-bottom: 1px solid #0F172A;
        }
        .doc-sub { font-family: 'DejaVu Serif', serif; font-size: 10px; color: #15803D; margin-top: 5px; letter-spacing: 1px; }

        /* ── Particulars ── */
        .particulars { width: 100%; border-collapse: collapse; margin-bottom: 10px; border: 1px solid #0F172A; }
        .particulars td { padding: 6px 10px; font-size: 10px; border: none; border-right: 1px solid #CFE8D6; }
        .particulars td:last-child { border-right: none; }
        .part-label { font-family: 'DejaVu Serif', serif; font-size: 7px; color: #15803D; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 2px; }
        .part-value { font-family: 'DejaVu Serif', serif; font-size: 13px; font-weight: 700; color: #0F172A; }
        .part-value-sm { font-family: 'DejaVu Serif', serif; font-size: 12px; font-weight: 700; color: #0F172A; }

        /* ── Section labels ── */
        .section-label {
            font-family: 'DejaVu Serif', serif;
            font-size: 11px;
            font-weight: 700;
            color: #0F172A;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 10px 0 4px;
            padding-bottom: 2px;
            border-bottom: 1px solid #22C55E;
        }

        /* ── Tables (ledger style) ── */
        .ledger { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        .ledger th {
            background: #15803D;
            color: #fff;
            font-family: 'DejaVu Serif', serif;
            font-size: 8.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 5px 4px;
            border: 1px solid #15803D;
            text-align: center;
        }
        .ledger td {
            font-size: 10px;
            padding: 3.5px 4px;
            border: 1px solid #22C55E;
            text-align: center;
            color: #1E293B;
        }
        .ledger tr:nth-child(even) td { background: #F0FBF4; }
        .ledger td.left { text-align: left; font-family: 'DejaVu Serif', serif; }
        .ledger td.empty { color: #64748B; }

        .total-row td {
            font-weight: 800;
            font-size: 10.5px;
            background: #DCF5E3 !important;
            border-top: 2px solid #0F172A;
            color: #0F172A;
        }

        .division-cell { text-align: center; font-size: 9.5px; color: #15803D; }

        /* ── Comments ── */
        .comments-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .comments-table td { width: 50%; padding: 0 4px; vertical-align: top; border: none; }
        .comments-table td:first-child { padding-left: 0; }
        .comments-table td:last-child { padding-right: 0; }
        .comments-box {
            padding: 0;
            font-family: 'DejaVu Serif', serif;
            font-style: italic;
            font-size: 10px;
            height: 56px;
            overflow: hidden;
            color: #334155;
        }

        /* ── Grading system ── */
        .grades-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .grades-table th { font-family: 'DejaVu Serif', serif; font-size: 7px; padding: 3px 2px; background: #15803D; color: #fff; border: 1px solid #15803D; text-transform: uppercase; font-weight: 700; text-align: center; }
        .grades-table td { font-size: 7px; padding: 3px 2px; border: 1px solid #CFE8D6; text-align: center; color: #1E293B; }

        /* ── Footer / seal / signatures ── */
        .footer-wrap { margin-top: 6px; }
        .signoff-table { width: 100%; border-collapse: collapse; }
        .signoff-table td { border: none; vertical-align: bottom; padding: 0; }
        .seal-cell { width: 68px; text-align: center; }
        .seal {
            width: 56px; height: 56px;
            border: 1.5px dashed #22C55E;
            border-radius: 50%;
            display: inline-block;
            text-align: center;
            line-height: 1.3;
            padding-top: 16px;
        }
        .seal-text { font-family: 'DejaVu Serif', serif; font-size: 6px; color: #15803D; text-transform: uppercase; letter-spacing: 0.5px; }

        .sign-block { text-align: center; padding: 0 6px; }
        .sign-line { border-top: 1px solid #0F172A; width: 100%; display: block; margin-bottom: 3px; padding-top: 24px; }
        .sign-caption { font-family: 'DejaVu Serif', serif; font-size: 8.5px; text-transform: uppercase; letter-spacing: 1px; color: #475569; }

        .motto-row { text-align: center; margin-top: 10px; }
        .motto {
            font-family: 'DejaVu Serif', serif;
            font-style: italic;
            font-size: 9.5px;
            color: #0F172A;
            letter-spacing: 1px;
        }
        .generated-row { text-align: center; margin-top: 5px; font-family: 'DejaVu Serif', serif; font-size: 8.5px; color: #64748B; }

        .no-records { text-align: center; padding: 40px; }
    </style>
</head>
<body>

@if (!is_null($learner))

@php
    $roman = ['1' => 'I', '2' => 'II', '3' => 'III', '4' => 'IV', '5' => 'V', '6' => 'VI'];
    $termRaw = $learner->marks->first()?->exam?->academicTerm?->name ?? '';
    $termYear = $learner->marks->first()?->exam?->academicTerm?->academicYear?->name ?? '';
    if (preg_match('/^(.*?)\s*(\d+)\s*$/', trim($termRaw), $m)) {
        $termName = strtoupper(trim($m[1])) . ' ' . ($roman[$m[2]] ?? $m[2]);
    } else {
        $termName = strtoupper($termRaw);
    }
    if ($termName !== '' && $termYear !== '') {
        $termName .= ' ' . $termYear;
    }
    $termNumeralArabic = preg_match('/\D*(\d+)/', $termRaw, $tmm) ? $tmm[1] : '';
    $termNumeral = $termNumeralArabic !== '' ? ($roman[$termNumeralArabic] ?? $termNumeralArabic) : '';
    $ordinal = function ($n) {
        $n = (int) $n;
        $j = $n % 100;
        if ($j >= 11 && $j <= 13) { return $n . 'th'; }
        return $n . (['1' => 'st', '2' => 'nd', '3' => 'rd'][$n % 10] ?? 'th');
    };
    $initials = function ($full) {
        $t = preg_split('/\s+/', trim($full ?? ''));
        if (count($t) >= 2) { return strtoupper(mb_substr($t[0], 0, 1)) . ' ' . strtoupper(mb_substr($t[1], 0, 1)); }
        return $t ? strtoupper(mb_substr($t[0], 0, 1)) : '-';
    };
    $gradeLetters = ['1' => 'D', '2' => 'D', '3' => 'C', '4' => 'C', '5' => 'C', '6' => 'C', '7' => 'P', '8' => 'P', '9' => 'F'];
@endphp

<div class="header-band">

    {{-- ═══ HEADER (logo left, details right) ═══ --}}
    <table class="hdr-table">
        <tr>
            <td class="hdr-logo">
                @if (!empty($logoPath))
                <img src="{{ $logoPath }}" style="width: 84px; height: auto;" alt="Logo">
                @endif
            </td>
            <td class="hdr-details">
                <div class="school-name">{{ $schoolIdentity['name'] ?? $learner->school->name }}</div>
                @if (!empty($schoolIdentity['category_subtitle']))
                <div class="school-meta">{{ $schoolIdentity['category_subtitle'] }}</div>
                @endif
                @if (!empty($schoolIdentity['address']))
                <div class="school-meta">{{ $schoolIdentity['address'] }}</div>
                @endif
                @if (!empty($schoolIdentity['phones_line']))
                <div class="school-meta school-meta-tel">{{ $schoolIdentity['phones_line'] }}</div>
                @endif
            </td>
        </tr>
    </table>

    <div class="doc-title-wrap">
        <span class="doc-title">PROGRESSIVE REPORT</span>
        <div class="doc-sub">{{ $termName }}</div>
        @if (!empty($compositionLine ?? null))
        <div class="doc-sub" data-testid="eot-composition">{{ $compositionLine }}</div>
        @endif
        @if (!empty($ownReports ?? []))
        <div class="doc-sub" data-testid="own-reports">Each exam set has its own report</div>
        @foreach ($ownReports as $own)
        <div class="doc-sub" data-testid="own-report-{{ $own['id'] ?? '' }}">{{ $own['name'] }} — {{ $own['status'] }}</div>
        @endforeach
        @endif
    </div>

</div>

<div class="content-wrap">

    @if (!empty($logoPath))
    <img class="watermark" src="{{ $logoPath }}" alt="">
    @endif

    <div class="frame"><div class="frame-inner">

    {{-- ═══ PARTICULARS ═══ --}}
    <table class="particulars">
        <tr>
            <td style="width:40%;">
                <div class="part-label">Student</div>
                <div class="part-value">{{ $learner->reportCardName() }}</div>
            </td>
            <td style="width:25%;">
                <div class="part-label">Class</div>
                <div class="part-value-sm">{{ $class_name }}</div>
            </td>
            <td style="width:35%;">
                <div class="part-label">KLS number</div>
                <div class="part-value-sm">{{ $learner->registration_number ?: '—' }}</div>
            </td>
        </tr>
    </table>

    {{-- ═══ MAIN MARKS ═══ --}}
    @if(!empty($isNursery))
        <table class="ledger">
            <tr><th>Domain</th><th>Rating</th><th>Remarks</th></tr>
            @foreach (['Literacy', 'Numeracy', 'Motor Skills', 'Social/Emotional'] as $domain)
                @php $a = $nurseryAssessments->get($domain); @endphp
                <tr>
                    <td class="left"><strong>{{ $domain }}</strong></td>
                    <td><strong>{{ $a?->rating ?? '-' }}</strong></td>
                    <td>{{ $a?->remarks ?? '-' }}</td>
                </tr>
            @endforeach
        </table>
    @else
        @if (!empty($monthlySets))
        <div class="section-label">MONTHLY RESULTS</div>
        <table class="ledger">
            <tr>
                <th>Subject</th>
                @foreach ($monthlySets as $set)
                    <th>{{ $set['label'] }}</th>
                    @if ($showAgg) <th>AGG</th> @endif
                @endforeach
            </tr>
            @foreach ($subjects as $subject)
                @php
                    $showSubject = $learner->marks->where('subject_id', $subject->id)->isNotEmpty();
                    if (! $showSubject) {
                        foreach ($monthlySets as $set) {
                            if (\App\Services\Reports\MarkCellText::isCountedBlank($set['cells'][$subject->id] ?? null, !empty($countMissingAsZero))) {
                                $showSubject = true;
                            }
                        }
                    }
                @endphp
                @if (! $showSubject) @continue @endif
                <tr>
                    <td class="left"><strong>{{ $subject->name }}</strong></td>
                    @foreach ($monthlySets as $set)
                        @php
                            $cell = $set['cells'][$subject->id] ?? null;
                            $markValue = ($cell && $cell->mark !== null) ? $cell->mark : null;
                            $setGrade = '-';
                            if ($markValue !== null) {
                                $g = $grading_system->first(fn($gs) => $gs->min_score <= $markValue && $gs->max_score >= $markValue);
                                $setGrade = \App\Helpers\GradingHelper::formatAggLabel($g) ?? '-';
                            } elseif (\App\Services\Reports\MarkCellText::isCountedBlank($cell, !empty($countMissingAsZero))) {
                                $g = $grading_system->first(fn($gs) => (float) $gs->min_score <= 0 && (float) $gs->max_score >= 0);
                                $setGrade = \App\Helpers\GradingHelper::formatAggLabel($g) ?? '-';
                            }
                        @endphp
                        <td>{{ $markValue !== null ? $cell->sheetLabel() : (\App\Services\Reports\MarkCellText::isCountedBlank($cell, !empty($countMissingAsZero)) ? \App\Services\Reports\MarkCellText::word($cell) : '-') }}</td>
                        @if ($showAgg) <td>{{ $setGrade }}</td> @endif
                    @endforeach
                </tr>
            @endforeach
            <tr class="total-row">
                <td class="left"><strong>TOTAL</strong></td>
                @foreach ($monthlySets as $set)
                    <td><strong>{{ $set['total'] ?? '-' }}</strong></td>
                    @if ($showAgg) <td></td> @endif
                @endforeach
            </tr>
            <tr>
                <td class="left"><strong>POSITION</strong></td>
                @foreach ($monthlySets as $set)
                    <td>{{ !empty($set['pos']) ? $ordinal($set['pos']) : '-' }}</td>
                    @if ($showAgg) <td></td> @endif
                @endforeach
            </tr>
            @if ($showAgg)
            <tr>
                <td class="left"><strong>AGGREGATE</strong></td>
                @foreach ($monthlySets as $set)
                    <td></td>
                    <td data-kind="aggregate" data-set="{{ $set['label'] }}"><strong>{{ $set['aggregate'] ?? '-' }}</strong></td>
                @endforeach
            </tr>
            <tr>
                <td class="left"><strong>DIVISION</strong></td>
                @foreach ($monthlySets as $set)
                    <td><strong>{{ $set['division'] ?? '-' }}</strong></td>
                    <td></td>
                @endforeach
            </tr>
            @endif
        </table>
        @endif

        @if (!empty($monthlySets) && empty($termSets))
        <p>No combined mark applies.</p>
        @endif
        @if (!empty($incompleteSets))
        <p>Incomplete: {{ implode(', ', $incompleteSets) }}.</p>
        @endif
        @if (!empty($termSets))
        <div class="section-label">END OF TERM {{ $termNumeral ?: 'EXAMINATION' }}</div>
        <table class="ledger">
            <tr>
                <th>Subject</th>
                <th style="width:8%">Full Mark</th>
                @foreach ($termSets as $set)
                    <th>{{ $set['label'] }}</th>
                @endforeach
                @if ($showAgg) <th style="width:10%">AGG</th> @endif
                <th>Comment</th>
                <th style="width:10%">TR Initials</th>
            </tr>
            @foreach ($subjects as $subject)
                @php
                    $eotCell = ($eotCells ?? [])[$subject->id] ?? null;
                    $showSubject = false;
                    foreach ($termSets as $set) {
                        $setCell = $set['cells'][$subject->id] ?? null;
                        if (($setCell && $setCell->mark !== null) || \App\Services\Reports\MarkCellText::isCountedBlank($setCell, !empty($countMissingAsZero))) {
                            $showSubject = true;
                        }
                    }
                    if (! $showSubject && count($termSets) === 1 && $eotCell && $eotCell->mark !== null) {
                        $showSubject = true;
                    }
                @endphp
                @if (! $showSubject) @continue @endif
                @php
                    $gradeMark = ($eotCell && $eotCell->mark !== null) ? $eotCell->mark : null;
                    $eotGrade = '-';
                    $eotComment = '-';
                    if ($gradeMark !== null) {
                        $g = $grading_system->first(fn($gs) => $gs->min_score <= $gradeMark && $gs->max_score >= $gradeMark);
                        $eotGrade = \App\Helpers\GradingHelper::formatAggLabel($g) ?? '-';
                        $eotComment = $g ? $g->remark : '-';
                    } elseif (\App\Services\Reports\MarkCellText::isCountedBlank($eotCell, !empty($countMissingAsZero))) {
                        $g = $grading_system->first(fn($gs) => (float) $gs->min_score <= 0 && (float) $gs->max_score >= 0);
                        $eotGrade = \App\Helpers\GradingHelper::formatAggLabel($g) ?? '-';
                        $eotComment = $g ? $g->remark : '-';
                    }
                    $teacherLink = \App\Models\Teacherlink::where('standardLink_id', $stdLink->id)
                        ->where('subject_id', $subject->id)->first();
                    $teacherName = '-';
                    if ($teacherLink && $teacherLink->teacher) {
                        $fn = preg_replace('/[\d\s\-]+$/', '', $teacherLink->teacher->userprofile->firstname ?? '');
                        $ln = preg_replace('/[\d\s\-]+$/', '', $teacherLink->teacher->userprofile->lastname ?? '');
                        if ($fn) {
                            $teacherName = $initials($ln ? $fn . ' ' . $ln : $fn);
                        }
                    }
                @endphp
                <tr>
                    <td class="left"><strong>{{ $subject->name }}</strong></td>
                    <td>100</td>
                    @foreach ($termSets as $set)
                        @php
                            $setCell = $set['cells'][$subject->id] ?? null;
                            $printedCell = (count($termSets) === 1 && $eotCell && $eotCell->mark !== null) ? $eotCell : $setCell;
                        @endphp
                        <td>{{ $printedCell && $printedCell->mark !== null ? $printedCell->sheetLabel() : (\App\Services\Reports\MarkCellText::isCountedBlank($printedCell, !empty($countMissingAsZero)) ? \App\Services\Reports\MarkCellText::word($printedCell) : '-') }}</td>
                    @endforeach
                    @if ($showAgg) <td>{{ $eotGrade }}</td> @endif
                    <td>{{ $eotComment }}</td>
                    <td>{{ $teacherName }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td><strong>TOTAL</strong></td>
                <td>{{ isset($examinedSubjectCount) ? $examinedSubjectCount * 100 : count($subjects) * 100 }}</td>
                @foreach ($termSets as $set)
                    <td><strong>{{ count($termSets) === 1 ? $total : ($set['total'] ?? '-') }}</strong></td>
                @endforeach
                @if ($showAgg) <td><strong>{{ !empty($withheldSets) ? '—' : ($eotAgg ?? ($grade['agg'] ?? '-')) }}</strong></td> @endif
                <td colspan="2" class="division-cell">@if (!empty($withheldSets))<span data-kind="withheld">{{ $withheldSentence }}</span>@elseif (count($termSets) > 1) TOTAL: <strong>{{ $total }}</strong> @if ($showDivision) DIVISION: <strong>{{ $eotDivision }}</strong> @endif @elseif ($showDivision) DIVISION: <strong>{{ $eotDivision }}</strong> @endif
                @if ($showPoints) POINTS: <strong>{{ $eotAgg ?? ($grade['agg'] ?? '-') }}</strong> @endif</td>
            </tr>
            @if ($showAgg)
            <tr>
                <td class="left"><strong>AGGREGATE</strong></td>
                <td></td>
                @foreach ($termSets as $set)
                    <td data-kind="aggregate" data-set="{{ $set['label'] }}"><strong>{{ $set['aggregate'] ?? '-' }}</strong></td>
                @endforeach
                <td></td>
                <td colspan="2"></td>
            </tr>
            @endif
        </table>

        @if ($nextTerm && !$isNursery)
        <div class="next-term">Next term begins on {{ $nextTerm->starts_on->format('d/m/Y') }}</div>
        @endif
        @endif
    @endif

    {{-- ═══ COMMENTS + SIGNATURES (one card) ═══ --}}
    <div class="sig-card">
        <table class="sig-card-table">
            <tr>
                <td>
                    <div class="comments-label">CLASSTEACHER'S COMMENT</div>
                    <div class="comments-box">{{ $teacherComment ?? '-' }}</div>
                    <div class="sig-row"><span class="sig-caption">SIGN</span>&nbsp;<span class="sig-dash">____________________</span></div>
                </td>
                <td>
                    <div class="comments-label">HEADTEACHER'S COMMENT</div>
                    <div class="comments-box">{{ $headTeacherComment ?? '-' }}</div>
                    <div class="sig-row"><span class="sig-caption">SIGN &amp; STAMP</span>&nbsp;<span class="sig-dash">____________________</span></div>
                    @if (!empty($headTeacherName))<div>{{ $headTeacherName }}</div>@endif
                </td>
            </tr>
        </table>
    </div>

    @if (!empty($schoolIdentity['motto']))
    <div class="motto-row">
        <span class="motto">{{ $schoolIdentity['motto'] }}</span>
    </div>
    @endif

</div></div>
</div>

<div class="footer-band">
    {{ $schoolIdentity['footer_line'] ?? $learner->school->name }}
    <div class="powered">Powered by klassapp.xyz</div>
</div>

@else
    <div class="no-records">No records found</div>
@endif

</body>
</html>
