<?php

namespace App\Models;

class Province extends CRUD
{
    protected string $table = 'provinces';
    protected array $fillable = [
        'name',
        'code',
    ];
}
