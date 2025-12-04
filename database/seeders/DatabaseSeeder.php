<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            SampleUsersSeeder::class,
            PortfolioSeeder::class,
            ReviewsSeeder::class,
            InteractionsSeeder::class,
            JobOffersSeeder::class,
            JobApplicationsSeeder::class,
            WorkAgreementsSeeder::class,
            BeforeAfterProjectsSeeder::class,
        ]);
    }
}
