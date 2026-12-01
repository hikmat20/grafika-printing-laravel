<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortfolioItem extends Model
{
    protected $fillable = ['slug', 'title', 'category', 'image', 'image_alt', 'description', 'client', 'sort'];
}
