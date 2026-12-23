<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /** @var list<string> */
    private array $columns = ['theme', 'established_year', 'school_code', 'website_url', 'facebook_url', 'office_hours', 'footer_text'];

    public function up(): void
    {
        Schema::table('school_settings', function (Blueprint $table): void {
            $table->json('theme')->nullable();
            $table->string('established_year', 8)->nullable();
            $table->string('school_code', 60)->nullable();
            $table->string('website_url')->nullable();
            $table->string('facebook_url')->nullable();
            $table->string('office_hours')->nullable();
            $table->string('footer_text')->nullable();
        });

        $permission = Permission::firstOrCreate(['name' => 'manage-settings', 'guard_name' => 'web']);
        Role::where('name', 'Admin')->where('guard_name', 'web')->first()?->givePermissionTo($permission);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('school_settings', function (Blueprint $table): void {
            $table->dropColumn($this->columns);
        });
        Permission::where('name', 'manage-settings')->delete();
    }
};
