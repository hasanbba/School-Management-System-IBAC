<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('school_settings', function (Blueprint $table) { $table->boolean('section_enabled')->default(true); }); }
    public function down(): void { Schema::table('school_settings', function (Blueprint $table) { $table->dropColumn('section_enabled'); }); }
};
