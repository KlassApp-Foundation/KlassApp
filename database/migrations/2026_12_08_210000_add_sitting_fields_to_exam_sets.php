<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An exam set is one sitting of a term: one exam type (Mid Term, End of Term) for the classes
 * that sit it. These columns name the sitting and hold its dates. Rows written before this change
 * have no exam type; they stay as they were and are not listed. Safe to run twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exam_sets')) {
            return;
        }

        Schema::table('exam_sets', function (Blueprint $table) {
            if (! Schema::hasColumn('exam_sets', 'exam_type_id')) {
                $table->unsignedBigInteger('exam_type_id')->nullable()->after('academic_term_id');
                $table->foreign('exam_type_id')->references('id')->on('exam_types')->nullOnDelete();
                $table->index(['school_id', 'academic_term_id', 'exam_type_id'], 'exam_sets_school_term_type_index');
            }
            if (! Schema::hasColumn('exam_sets', 'starts_on')) {
                $table->date('starts_on')->nullable()->after('exam_type_id');
            }
            if (! Schema::hasColumn('exam_sets', 'ends_on')) {
                $table->date('ends_on')->nullable()->after('starts_on');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('exam_sets')) {
            return;
        }

        Schema::table('exam_sets', function (Blueprint $table) {
            if (Schema::hasColumn('exam_sets', 'exam_type_id')) {
                $table->dropForeign(['exam_type_id']);
                $table->dropIndex('exam_sets_school_term_type_index');
                $table->dropColumn('exam_type_id');
            }
            if (Schema::hasColumn('exam_sets', 'starts_on')) {
                $table->dropColumn('starts_on');
            }
            if (Schema::hasColumn('exam_sets', 'ends_on')) {
                $table->dropColumn('ends_on');
            }
        });
    }
};
