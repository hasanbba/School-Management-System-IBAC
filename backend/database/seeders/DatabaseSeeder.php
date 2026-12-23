<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app()->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $roles = ['Admin', 'Teacher', 'Accountant', 'Guardian'];
        foreach ($roles as $r) {
            Role::firstOrCreate(['name' => $r]);
        }
        $perms = ['manage-users', 'manage-roles', 'manage-academic', 'manage-students', 'manage-teachers', 'manage-routine', 'view-routine', 'manage-attendance', 'manage-exams', 'manage-fees', 'manage-accounts', 'manage-notices', 'manage-settings', 'view-dashboard'];
        foreach ($perms as $p) {
            Permission::firstOrCreate(['name' => $p]);
        }
        Role::findByName('Admin')->syncPermissions(Permission::all());
        Role::findByName('Teacher')->syncPermissions(['view-dashboard', 'view-routine', 'manage-attendance', 'manage-exams']);
        Role::findByName('Accountant')->syncPermissions(['view-dashboard', 'manage-fees', 'manage-accounts']);
        if (! app()->environment('production')) {
            User::updateOrCreate(['email' => 'admin@school.test'], ['name' => 'Admin', 'password' => Hash::make('password')])->syncRoles(['Admin']);
            User::updateOrCreate(['email' => 'teacher@school.test'], ['name' => 'Teacher', 'password' => Hash::make('password')])->syncRoles(['Teacher']);
            User::updateOrCreate(['email' => 'accountant@school.test'], ['name' => 'Accountant', 'password' => Hash::make('password')])->syncRoles(['Accountant']);
        } else {
            User::whereIn('email', ['admin@school.test', 'teacher@school.test', 'accountant@school.test'])
                ->get()
                ->each(function (User $user): void {
                    $user->tokens()->delete();
                    $user->password = Hash::make(Str::random(64));
                    $user->save();
                });
        }
        $y = AcademicYear::firstOrCreate(['name' => '2026'], ['start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'is_current' => true]);
        foreach (['Play', 'Nursery', '1', '2', '3', '4', '5'] as $i => $n) {
            $c = SchoolClass::firstOrCreate(['name' => $n, 'academic_year_id' => $y->id], ['sort_order' => $i + 1]);
            Section::firstOrCreate(['class_id' => $c->id, 'name' => 'A']);
        }
        foreach ([['Bangla', 'BAN'], ['English', 'ENG'], ['Math', 'MTH'], ['Religion', 'REL'], ['General Knowledge', 'GK'], ['Drawing', 'DRW'], ['BGS', 'BGS']] as $s) {
            Subject::firstOrCreate(['name' => $s[0]], ['code' => $s[1], 'academic_year_id' => $y->id]);
        }
    }
}
