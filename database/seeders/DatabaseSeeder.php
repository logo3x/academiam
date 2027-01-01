<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Contenido inicial del sitio. Los datos de demostración se cargan aparte con DemoSeeder.
     */
    public function run(): void
    {
        $this->call(SiteSeeder::class);
    }
}
