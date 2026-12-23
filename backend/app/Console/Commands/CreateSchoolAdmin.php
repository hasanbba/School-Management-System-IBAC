<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CreateSchoolAdmin extends Command
{
    protected $signature = 'school:create-admin {email?}';

    protected $description = 'Create or reset the SchoolERP administrator account';

    public function handle(): int
    {
        $email = $this->argument('email') ?: $this->ask('Administrator email');
        $name = $this->ask('Administrator name', 'School Admin');
        $password = $this->secret('Administrator password (at least 12 characters)');

        $validator = Validator::make(
            ['email' => $email, 'name' => $name, 'password' => $password],
            ['email' => 'required|email', 'name' => 'required|string|max:255', 'password' => 'required|string|min:12'],
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $role->syncPermissions(Permission::where('guard_name', 'web')->get());

        $user = User::updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => Hash::make($password)],
        );
        $user->syncRoles([$role]);

        $this->info('Administrator account is ready.');

        return self::SUCCESS;
    }
}
