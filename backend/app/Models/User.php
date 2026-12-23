<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean'];
    }

    /**
     * A login is disabled when the teacher it belongs to is inactive or removed,
     * or when every student linked to it is inactive or removed. Admins are exempt from those two checks (but can be switched off by hand).
     */
    public function isLoginDisabled(): bool
    {
        if ($this->is_active === false) {
            return true;
        }

        if ($this->hasRole('Admin')) {
            return false;
        }

        $teacher = Teacher::query()
            ->where(fn ($query) => $query->where('user_id', $this->id)
                ->orWhere(fn ($byEmail) => $byEmail->whereNull('user_id')->whereRaw('lower(email) = ?', [strtolower((string) $this->email)])))
            ->orderByRaw('user_id is null')
            ->first();
        if ($teacher && ($teacher->deleted_at !== null || $teacher->status === 'inactive')) {
            return true;
        }

        $students = Student::withTrashed()->where('user_id', $this->id)->get(['status', 'deleted_at']);

        return $students->isNotEmpty()
            && $students->every(fn (Student $student) => $student->deleted_at !== null || $student->status === 'inactive');
    }
}
