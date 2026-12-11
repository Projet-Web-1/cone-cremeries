<?php

namespace App\Controllers;

use App\Models\Category;
use App\Models\City;
use App\Models\Province;
use App\Models\Shop;
use App\Providers\View;
use InvalidArgumentException;

class HomeController
{
    public function index(array $data = []): void
    {
        $shop = new Shop();
        $error = null;

        try {
            $filters = Shop::normalizeFilters($data);
            $results = $shop->search($data, \App\Providers\Auth::user());
        } catch (InvalidArgumentException $exception) {
            http_response_code(400);

            $error = $exception->getMessage();
            $filters = Shop::normalizeFilters();
            $results = [];
        }

        $shops = array_map(
            static function (array $result): array {
                $address = $result['address'];

                return [
                    ...$result,
                    'address' => $address['street'],
                    'city' => $address['city'],
                    'province_code' => $address['province_code'],
                    'zip' => $address['postal_code'],
                    'image_url' => $result['image']['url'] ?? null,
                ];
            },
            $results
        );

        $province = new Province();
        $city = new City();
        $category = new Category();

        $provinces = $province->select('name');
        $categories = $category->select('name');
        $allCities = $city->select('name');
        $cities = $filters['province_id'] !== null
            ? $city->selectByProvince($filters['province_id'])
            : $allCities;

        View::render('home', [
            'shops' => $shops,
            'provinces' => $provinces,
            'cities' => $cities,
            'allCities' => $allCities,
            'categories' => $categories,
            'filters' => $filters,
            'error' => $error,
        ]);
    }
}
