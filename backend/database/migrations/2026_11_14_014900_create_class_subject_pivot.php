<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_subject', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['class_id', 'subject_id']);
        });

        $links = collect();
        if (Schema::hasTable('class_routines')) {
            $links = $links->concat(DB::table('class_routines')
                ->whereNotNull('subject_id')
                ->get(['class_id', 'subject_id']));
        }

        if (Schema::hasTable('exam_schedules')) {
            $links = $links->concat(DB::table('exam_schedules')
                ->whereNotNull('subject_id')
                ->get(['class_id', 'subject_id']));
        }

        if (Schema::hasTable('marks') && Schema::hasTable('students')) {
            $links = $links->concat(DB::table('marks')
                ->join('students', 'students.id', '=', 'marks.student_id')
                ->whereNotNull('students.class_id')
                ->get(['students.class_id', 'marks.subject_id']));
        }

        $now = now();
        $rows = $links
            ->filter(fn (object $link): bool => ! empty($link->class_id) && ! empty($link->subject_id))
            ->unique(fn (object $link): string => $link->class_id.':'.$link->subject_id)
            ->map(fn (object $link): array => [
                'class_id' => $link->class_id,
                'subject_id' => $link->subject_id,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->values();

        foreach ($rows->chunk(500) as $chunk) {
            DB::table('class_subject')->insertOrIgnore($chunk->all());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('class_subject');
    }
};
