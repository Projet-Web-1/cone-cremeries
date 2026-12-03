<?php

use App\Routes\Route;

Route::get('/', 'HomeController@index');

Route::post('/api/cities', 'CityController@index');

Route::dispatch();
