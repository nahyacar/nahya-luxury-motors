<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            ['full_name' => 'Yossi Cohen', 'email' => 'yossi.cohen@example.com', 'phone' => '052-111-0011', 'city' => 'Tel Aviv', 'national_id' => '034567891'],
            ['full_name' => 'Noa Levi', 'email' => 'noa.levi@example.com', 'phone' => '053-222-0022', 'city' => 'Herzliya', 'national_id' => '034567909'],
            ['full_name' => 'Omar Haddad', 'email' => 'omar.haddad@example.com', 'phone' => '054-333-0033', 'city' => 'Haifa', 'national_id' => '034567917'],
            ['full_name' => 'Maya Ben-David', 'email' => 'maya.bd@example.com', 'phone' => '055-444-0044', 'city' => 'Ramat Gan', 'national_id' => '034567925'],
            ['full_name' => 'Elias Mizrahi', 'email' => 'elias.m@example.com', 'phone' => '056-555-0055', 'city' => 'Jerusalem', 'national_id' => '034567933'],
            ['full_name' => 'Tamar Azoulay', 'email' => 'tamar.az@example.com', 'phone' => '057-666-0066', 'city' => 'Netanya', 'national_id' => '034567941'],
        ];

        foreach ($customers as $customer) {
            Customer::updateOrCreate(['email' => $customer['email']], $customer);
        }
    }
}
