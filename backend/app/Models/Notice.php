<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Notice extends Model
{
    protected $fillable = ['title', 'body', 'publish_date', 'expiry_date', 'is_published', 'target'];

    /**
     * Notices an audience may see today: published for it, already started and not yet expired.
     * The expiry date itself is still included. The public only gets notices aimed at everyone;
     * pass more targets for signed-in audiences such as guardians.
     *
     * @param  list<string>  $targets
     */
    public function scopeCurrentlyVisible(Builder $query, array $targets = ['all']): Builder
    {
        $today = now()->toDateString();

        return $query
            ->where('is_published', true)
            ->whereIn('target', $targets)
            ->where(fn (Builder $dates) => $dates->whereNull('publish_date')->orWhere('publish_date', '<=', $today))
            ->where(fn (Builder $dates) => $dates->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today));
    }
}
