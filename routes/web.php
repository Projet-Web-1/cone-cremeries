<?php

use App\Routes\Route;

Route::get('/', 'HomeController@index');
Route::get('/se-connecter', 'AuthController@showLogin');
Route::post('/se-connecter', 'AuthController@login');
Route::get('/creer-un-compte', 'AuthController@showRegister');
Route::post('/creer-un-compte', 'AuthController@register');
Route::post('/se-deconnecter', 'AuthController@logout');
Route::get('/shops/{id}/menu', 'ShopController@menu');
Route::get('/shops/{id}', 'ShopController@show');
Route::post('/api/cities', 'CityController@index');
Route::get('/api/stores', 'StoreApiController@index');

Route::post('/api/account/password/validate', 'PasswordApiController@validate');

Route::dispatch();
