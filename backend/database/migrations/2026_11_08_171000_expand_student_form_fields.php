<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('students', function (Blueprint $table) {
            $table->string('name_bangla')->nullable();
            $table->string('birth_certificate_no')->nullable();
            $table->string('permanent_village')->nullable();
            $table->string('permanent_post_office')->nullable();
            $table->string('permanent_thana')->nullable();
            $table->string('permanent_district')->nullable();
            $table->string('current_house')->nullable();
            $table->string('current_road')->nullable();
            $table->string('current_ward')->nullable();
            $table->string('current_thana')->nullable();
            $table->string('current_district')->nullable();
            $table->string('previous_school')->nullable();
            $table->string('previous_class')->nullable();
        });
        Schema::table('guardians', function (Blueprint $table) {
            $table->string('father_name_bangla')->nullable();
            $table->string('mother_name_bangla')->nullable();
            $table->string('father_name_english')->nullable();
            $table->string('mother_name_english')->nullable();
            $table->string('father_profession')->nullable();
            $table->string('father_office_address')->nullable();
            $table->string('mother_profession')->nullable();
            $table->string('mother_office_address')->nullable();
        });
    }
    public function down(): void {
        Schema::table('students', function (Blueprint $table) { $table->dropColumn(['name_bangla','birth_certificate_no','permanent_village','permanent_post_office','permanent_thana','permanent_district','current_house','current_road','current_ward','current_thana','current_district','previous_school','previous_class']); });
        Schema::table('guardians', function (Blueprint $table) { $table->dropColumn(['father_name_bangla','mother_name_bangla','father_name_english','mother_name_english','father_profession','father_office_address','mother_profession','mother_office_address']); });
    }
};
