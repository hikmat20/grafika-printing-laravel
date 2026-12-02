<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Region extends Model
{
    protected $fillable = ['slug', 'province', 'city', 'group', 'sort'];

    public function label(): string
    {
        return $this->city.', '.$this->province;
    }
}
