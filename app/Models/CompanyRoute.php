<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyRoute extends Model
{
    protected $fillable = ['name', 'points', 'notify_since'];

    protected function casts(): array
    {
        return ['points' => 'array', 'notify_since' => 'datetime'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
