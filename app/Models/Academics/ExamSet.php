<?php

namespace App\Models\Academics;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One sitting of a term: one exam type (Mid Term, End of Term) with its dates. The exams of that
 * type in that term belong to it. Rows from before 8 December 2026 have no exam type: they were one
 * run of the old "create this term's exams" action and are not listed.
 */
class ExamSet extends Model
{
    protected $fillable = [
        'school_id',
        'academic_year_id',
        'academic_term_id',
        'exam_type_id',
        'starts_on',
        'ends_on',
        'created_by',
    ];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
    ];

    public function examType(): BelongsTo
    {
        return $this->belongsTo(ExamType::class, 'exam_type_id');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class, 'exam_set_id');
    }
}
