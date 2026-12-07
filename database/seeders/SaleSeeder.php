<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SaleSeeder extends Seeder
{
    public function run(): void
    {
        if (Sale::count() > 0) {
            return;
        }

        $admin = User::where('email', 'admin@nahya.com')->first();
        $customers = Customer::orderBy('id')->get();

        $deals = [
            ['stock' => 'NLM-0002', 'customer' => 0, 'price' => 775000, 'discount' => 15000, 'method' => 'bank_transfer', 'date' => '2026-08-14'],
            ['stock' => 'NLM-0007', 'customer' => 1, 'price' => 1895000, 'discount' => 45000, 'method' => 'cash', 'date' => '2026-09-03'],
            ['stock' => 'NLM-0010', 'customer' => 2, 'price' => 2045000, 'discount' => 35000, 'method' => 'financing', 'date' => '2026-10-21'],
            ['stock' => 'NLM-0012', 'customer' => 3, 'price' => 745000, 'discount' => 10000, 'method' => 'installment', 'date' => '2026-11-12'],
        ];

        foreach ($deals as $deal) {
            $car = Car::where('stock_no', $deal['stock'])->firstOrFail();
            $customer = $customers[$deal['customer']];

            $total = $deal['price'] - $deal['discount'];

            $arguments = [
                $car->id,
                $customer->id,
                $admin?->id,
                $deal['price'],
                $deal['discount'],
                json_encode([[
                    'method' => $deal['method'],
                    'amount' => $total,
                    'reference' => null,
                ]]),
                'Seeded showroom sale',
            ];

            if (DB::connection()->getDriverName() === 'pgsql') {
                $saleId = (int) DB::selectOne(
                    'SELECT sp_create_sale(?, ?, ?, ?, ?, ?, ?) AS id',
                    $arguments
                )->id;
            } else {
                DB::statement('CALL sp_create_sale(?, ?, ?, ?, ?, ?, ?, @sale_id)', $arguments);

                $saleId = (int) DB::selectOne('SELECT @sale_id AS id')->id;
            }

            DB::table('sales')->where('id', $saleId)->update(['sale_date' => $deal['date']]);
        }

        // Sample inquiries
        $available = Car::where('status', 'available')->orderBy('id')->take(3)->get();

        DB::table('inquiries')->insert([
            [
                'car_id' => $available[0]->id ?? null,
                'name' => 'Eitan Peretz',
                'email' => 'eitan.peretz@example.com',
                'phone' => '0527778899',
                'message' => 'Is the final price negotiable? I am ready to visit the showroom this week.',
                'status' => 'new',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'car_id' => $available[1]->id ?? null,
                'name' => 'Lior Shalev',
                'email' => 'lior.shalev@example.com',
                'phone' => '0538889900',
                'message' => 'Do you offer a warranty on this vehicle?',
                'status' => 'read',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
