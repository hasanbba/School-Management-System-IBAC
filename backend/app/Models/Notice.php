<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Notice extends Model
{
    protected $fillable = ['title', 'body', 'publish_date', 'expiry_date', 'is_published', 'target'];

    /**
     * Notices the public may see today: published for everyone, already started and not yet expired.
     * The expiry date itself is still included. Notices aimed at students or teachers stay internal.
     */
    public function scopeCurrentlyVisible(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query
            ->where('is_published', true)
            ->where('target', 'all')
            ->where(fn (Builder $dates) => $dates->whereNull('publish_date')->orWhere('publish_date', '<=', $today))
            ->where(fn (Builder $dates) => $dates->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today));
    }
}
