<?php

namespace App\Controllers;

use App\Models\Shop;
use App\Models\Province;
use App\Models\City;
use App\Models\Category;
use App\Providers\View;
use InvalidArgumentException;

class HomeController
{
    public function index(array $data = []): void
    {
        $shop = new Shop();
        $province = new Province();
        $city = new City();
        $category = new Category();
        $error = null;

        try {
            $filters = Shop::normalizeFilters($data);
            $shops = $shop->search($data);
        } catch (InvalidArgumentException $e) {

            http_response_code(400);
            $error = $e->getMessage();
            $filters = Shop::normalizeFilters();
            $shops = [];
        }

        $provinces = $province->select('name');
        $categories = $category->select('name');
        $cities = $filters['province_id'] !== null
            ? $city->selectByProvince($filters['province_id'])
            : $city->select('name');

        View::render('home', [
            'shops' => $shops,
            'provinces' => $provinces,
            'cities' => $cities,
            'categories' => $categories,
            'filters' => $filters,
            'error' => $error
        ]);
    }
}
