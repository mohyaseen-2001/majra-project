<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alert extends Model
{
    protected $fillable = ['created_by', 'title', 'message', 'severity', 'area_name', 'source', 'is_active', 'published_at', 'expires_at'];
    protected function casts(): array { return ['is_active' => 'boolean', 'published_at' => 'datetime', 'expires_at' => 'datetime']; }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    #[Scope]
    protected function currentlyActive(Builder $query): void
    {
        $now = now();

        $query->where('is_active', true)
            ->where(fn (Builder $date) => $date->whereNull('published_at')->orWhere('published_at', '<=', $now))
            ->where(fn (Builder $date) => $date->whereNull('expires_at')->orWhere('expires_at', '>', $now));
    }

    #[Scope]
    protected function prioritized(Builder $query): void
    {
        $query->orderByRaw("CASE severity WHEN 'critical' THEN 0 WHEN 'warning' THEN 1 ELSE 2 END")
            ->latest('published_at')->latest('id');
    }
}
