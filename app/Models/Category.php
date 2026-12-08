<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['slug', 'name', 'icon', 'description', 'image', 'sort'];

    public function services(): HasMany
    {
        return $this->hasMany(Service::class)->where('is_active', true)->orderBy('sort');
    }

    public function allServices(): HasMany
    {
        return $this->hasMany(Service::class);
    }
}
