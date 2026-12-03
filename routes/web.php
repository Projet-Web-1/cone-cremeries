<?php

use App\Routes\Route;

Route::get('/', 'HomeController@index');

Route::post('/api/cities', 'CityController@index');
Route::get('/api/stores', 'StoreApiController@index');

Route::dispatch();
