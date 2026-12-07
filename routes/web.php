<?php

use App\Routes\Route;

Route::get('/', 'HomeController@index');
Route::get('/se-connecter', 'AuthController@showLogin');
Route::get('/creer-un-compte', 'AuthController@showRegister');

Route::get('/shops/{id}/menu', 'ShopController@menu');
Route::get('/shops/{id}', 'ShopController@show');
Route::post('/api/cities', 'CityController@index');
Route::get('/api/stores', 'StoreApiController@index');

Route::dispatch();
