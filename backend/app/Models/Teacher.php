<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'nid', 'address', 'qualification', 'designation', 'salary', 'photo', 'joining_date', 'status', 'user_id'];

    /**
     * The teacher record belonging to a login: linked by user_id, otherwise by
     * a matching email address on a record that is not linked to anyone.
     */
    public static function forUser(User $user): ?self
    {
        return static::query()
            ->whereNull('deleted_at')
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->orWhere(fn ($byEmail) => $byEmail->whereNull('user_id')->whereRaw('lower(email) = ?', [strtolower((string) $user->email)]));
            })
            ->orderByRaw('user_id is null')
            ->first();
    }
}
