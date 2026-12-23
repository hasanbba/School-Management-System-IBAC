<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasColumn('teachers', 'deleted_at')) Schema::table('teachers', function (Blueprint $table) { $table->softDeletes(); });
        if (!Schema::hasColumn('subjects', 'deleted_at')) Schema::table('subjects', function (Blueprint $table) { $table->softDeletes(); });
        if (!Schema::hasColumn('school_classes', 'deleted_at')) Schema::table('school_classes', function (Blueprint $table) { $table->softDeletes(); });
    }
    public function down(): void {}
};
