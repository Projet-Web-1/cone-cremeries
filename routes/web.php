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
Route::get('/mon-profil', 'ProfileController@show');
Route::get('/mon-profil/modifier', 'ProfileController@edit');
Route::post('/mon-profil/modifier', 'ProfileController@update');
Route::post('/mon-profil/mot-de-passe', 'ProfileController@updatePassword');
Route::post('/mon-profil/supprimer', 'ProfileController@delete');
Route::post('/mon-profil/photo', 'ProfileController@updateAvatar');
Route::get('/mes-cremeries', 'OwnerShopController@index');
Route::get('/mes-cremeries/ajouter', 'OwnerShopController@create');
Route::post('/mes-cremeries/ajouter', 'OwnerShopController@store');
Route::get('/mes-cremeries/{id}/modifier', 'OwnerShopController@edit');
Route::post('/mes-cremeries/{id}/modifier', 'OwnerShopController@update');
Route::post('/mes-cremeries/{id}/archiver', 'OwnerShopController@archive');
Route::post('/shops/{id}/avis', 'ReviewController@publish');
Route::get('/mes-favoris', 'FavoriteController@index');
Route::post('/shops/{id}/favoris/ajouter', 'FavoriteController@add');
Route::post('/shops/{id}/favoris/retirer', 'FavoriteController@remove');
Route::get('/admin/utilisateurs', 'AdminUserController@index');
Route::post('/admin/utilisateurs/{id}', 'AdminUserController@update');
Route::get('/admin/cremeries', 'AdminShopController@index');
Route::post('/admin/utilisateurs/{id}/mot-de-passe', 'AdminUserController@resetPassword');
Route::get('/account/orders', 'OrderController@index');
Route::get('/account/orders/{id}', 'OrderController@show');
Route::dispatch();
