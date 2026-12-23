<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('students', 'promoted_from_id')) {
            Schema::table('students', function (Blueprint $table): void {
                $table->unsignedBigInteger('promoted_from_id')->nullable()->index();
            });
        }

        // Promotion names the new record "<year>-P<000123>" after the record it came from.
        DB::table('students')->where('student_id', 'like', '%-P%')->whereNull('promoted_from_id')->orderBy('id')
            ->get(['id', 'student_id'])
            ->each(function (object $row): void {
                if (preg_match('/-P(\d+)$/', (string) $row->student_id, $match)
                    && (int) $match[1] !== (int) $row->id
                    && DB::table('students')->where('id', (int) $match[1])->exists()) {
                    DB::table('students')->where('id', $row->id)->update(['promoted_from_id' => (int) $match[1]]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('students', 'promoted_from_id')) {
            Schema::table('students', function (Blueprint $table): void {
                $table->dropColumn('promoted_from_id');
            });
        }
    }
};
