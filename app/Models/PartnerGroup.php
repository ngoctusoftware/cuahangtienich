<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PartnerGroup extends Model
{
    protected $fillable = [
        'code',
        'name',
        'notes',
    ];

    public function partners(): HasMany
    {
        return $this->hasMany(Partner::class);
    }
}
