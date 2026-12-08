<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A term name is unique within one academic year, not across all of a school's years: the next
 * year needs its own Term I. The new key starts with school_id, so it is created before the old
 * one is dropped (MySQL keeps an index on school_id for its foreign key). Safe to run twice.
 */
return new class extends Migration
{
    private const OLD = 'academic_terms_school_id_name_unique';

    private const NEW = 'academic_terms_school_year_name_unique';

    public function up(): void
    {
        if (! Schema::hasIndex('academic_terms', self::NEW)) {
            Schema::table('academic_terms', function (Blueprint $table) {
                $table->unique(['school_id', 'academic_year_id', 'name'], self::NEW);
            });
        }
        if (Schema::hasIndex('academic_terms', self::OLD)) {
            Schema::table('academic_terms', function (Blueprint $table) {
                $table->dropUnique(self::OLD);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasIndex('academic_terms', self::OLD)) {
            Schema::table('academic_terms', function (Blueprint $table) {
                $table->unique(['school_id', 'name'], self::OLD);
            });
        }
        if (Schema::hasIndex('academic_terms', self::NEW)) {
            Schema::table('academic_terms', function (Blueprint $table) {
                $table->dropUnique(self::NEW);
            });
        }
    }
};
