<?php

use App\Routes\Route;

Route::get('/', 'HomeController@index');

Route::dispatch();
