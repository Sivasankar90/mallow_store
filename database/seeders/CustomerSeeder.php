<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            ['name' => 'Thomas Anderson', 'email' => 'thomas@example.com'],
            ['name' => 'Priya Sharma', 'email' => 'priya.sharma@example.com'],
            ['name' => 'Karthik Raj', 'email' => 'karthik.raj@example.com'],
            ['name' => 'Ananya Nair', 'email' => 'ananya.nair@example.com'],
            ['name' => 'Vikram Patel', 'email' => 'vikram.patel@example.com'],
            ['name' => 'Meera Krishnan', 'email' => 'meera.krishnan@example.com'],
            ['name' => 'Rahul Verma', 'email' => 'rahul.verma@example.com'],
            ['name' => 'Divya Menon', 'email' => 'divya.menon@example.com'],
        ];

        $now = now();
        $rows = array_map(fn (array $customer) => [
            'name' => $customer['name'],
            'email' => $customer['email'],
            'created_at' => $now,
            'updated_at' => $now,
        ], $customers);

        Customer::upsert($rows, ['email'], ['name', 'updated_at']);
    }
}
