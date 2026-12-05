<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    protected $guarded = [];

    protected $casts = [
        'verified_facts' => 'array',
        'pending_questions' => 'array',
    ];

    public function sources(): HasMany
    {
        return $this->hasMany(SiteSource::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(SiteSection::class)->orderBy('sort_order');
    }
}