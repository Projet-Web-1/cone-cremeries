<?php

namespace App\Models;

class Category extends CRUD
{
    protected string $table = 'categories';
    protected array $fillable = [
        'name',
        'slug'
    ];
}
