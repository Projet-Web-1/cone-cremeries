<?php

namespace App\Controllers;

use App\Providers\View;

class HomeController
{
    public function index(): void
    {
        $shops = [
            ['name' => 'Crèmerie meumeu', 'address' => '123 Test Street', 'city' => 'Laval', 'prov' => 'QC', 'zip' => 'H0H0H0', 'imageName' => 'meumeu-full-wide.webp', 'review_status' => '4,6/5 (248 avis)', 'description' => 'Crème glacée artisanale et saveurs de saison.'],
            ['name' => 'chaebam', 'address' => '123 Test Street', 'city' => 'Montréal', 'prov' => 'QC', 'zip' => 'B1H3C0', 'imageName' => 'Chaeban.webp', 'review_status' => '4,7/5 (382 avis)', 'description' => 'Crème de quartier aux saveurs créatives.'],
            ['name' => 'Glaces du Parc', 'address' => '123 Test Street', 'city' => 'Montréal', 'prov' => 'QC', 'zip' => 'B1H3C0', 'imageName' => 'Chaeban.webp', 'review_status' => '4,7/5 (382 avis)', 'description' => 'Crème de quartier aux saveurs créatives.'],
        ];
        View::render('home', ['shops' => $shops]);
    }
}
