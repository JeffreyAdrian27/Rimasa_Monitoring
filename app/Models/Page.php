<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = ['key', 'name', 'group_name', 'route_path', 'sort_order'];
}
