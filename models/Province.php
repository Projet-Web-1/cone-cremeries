<?php

namespace App\Models;

class Province extends CRUD
{
    protected $table = 'provinces';
    protected $primaryKey = 'id';
    protected $fillable = [
        'name',
        'code'
    ];
}
