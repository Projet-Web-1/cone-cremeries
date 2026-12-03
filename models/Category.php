<?php

namespace App\Models;

class Category extends CRUD
{
    protected $table = 'categories';
    protected $primaryKey = 'id';
    protected $fillable = [
        'name',
        'slug'
    ];
}
