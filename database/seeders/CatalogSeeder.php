<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Car;
use App\Models\CarImage;
use App\Models\CarModel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $brands = [
            'Mercedes-Benz' => ['country' => 'Germany', 'model' => 'S-Class', 'body' => 'sedan'],
            'BMW' => ['country' => 'Germany', 'model' => '7 Series', 'body' => 'sedan'],
            'Audi' => ['country' => 'Germany', 'model' => 'A8', 'body' => 'sedan'],
            'Porsche' => ['country' => 'Germany', 'model' => '911', 'body' => 'coupe'],
            'Land Rover' => ['country' => 'United Kingdom', 'model' => 'Range Rover', 'body' => 'suv'],
            'Lexus' => ['country' => 'Japan', 'model' => 'LX', 'body' => 'suv'],
            'Bentley' => ['country' => 'United Kingdom', 'model' => 'Continental GT', 'body' => 'coupe'],
            'Rolls-Royce' => ['country' => 'United Kingdom', 'model' => 'Ghost', 'body' => 'sedan'],
            'Ferrari' => ['country' => 'Italy', 'model' => 'Roma', 'body' => 'coupe'],
            'Lamborghini' => ['country' => 'Italy', 'model' => 'Urus', 'body' => 'suv'],
            'Tesla' => ['country' => 'United States', 'model' => 'Model S', 'body' => 'sedan'],
            'GMC' => ['country' => 'United States', 'model' => 'Yukon', 'body' => 'suv'],
        ];

        $brandRecords = [];
        $modelRecords = [];

        foreach ($brands as $name => $meta) {
            $brand = Brand::updateOrCreate(
                ['name' => $name],
                ['slug' => Str::slug($name), 'country' => $meta['country']]
            );

            $model = CarModel::updateOrCreate(
                ['brand_id' => $brand->id, 'name' => $meta['model']],
                ['body_type' => $meta['body']]
            );

            $brandRecords[$name] = $brand;
            $modelRecords[$name] = $model;
        }

        $cars = [
            [
                'brand' => 'Mercedes-Benz', 'stock_no' => 'NLM-0001', 'title' => 'Mercedes-Benz S 580 4MATIC',
                'year' => 2023, 'price' => 950000, 'cost_price' => 870000, 'mileage' => 12500,
                'transmission' => 'automatic', 'fuel_type' => 'petrol', 'body_type' => 'sedan',
                'color' => 'Obsidian Black', 'engine' => '4.0L V8 Biturbo + EQ Boost', 'horsepower' => 496,
                'torque' => 700, 'drivetrain' => '4x4',
                'seats' => 5, 'condition' => 'used', 'is_featured' => true, 'image' => 'nlm-01',
            ],
            [
                'brand' => 'BMW', 'stock_no' => 'NLM-0002', 'title' => 'BMW 740i M Sport',
                'year' => 2024, 'price' => 780000, 'cost_price' => 710000, 'mileage' => 3200,
                'transmission' => 'automatic', 'fuel_type' => 'petrol', 'body_type' => 'sedan',
                'color' => 'Tanzanite Blue', 'engine' => '3.0L I6 Turbo + 48V', 'horsepower' => 375,
                'torque' => 520, 'drivetrain' => '4x2',
                'seats' => 5, 'condition' => 'new', 'is_featured' => true, 'image' => 'nlm-02',
            ],
            [
                'brand' => 'Audi', 'stock_no' => 'NLM-0003', 'title' => 'Audi A8 L 55 TFSI',
                'year' => 2022, 'price' => 690000, 'cost_price' => 620000, 'mileage' => 41000,
                'transmission' => 'automatic', 'fuel_type' => 'petrol', 'body_type' => 'sedan',
                'color' => 'Daytona Gray', 'engine' => '3.0L V6 TFSI + 48V', 'horsepower' => 340,
                'torque' => 500, 'drivetrain' => '4x4',
                'seats' => 5, 'condition' => 'used', 'is_featured' => false, 'image' => 'nlm-03',
            ],
            [
                'brand' => 'Porsche', 'stock_no' => 'NLM-0004', 'title' => 'Porsche 911 Carrera S',
                'year' => 2023, 'price' => 1150000, 'cost_price' => 1050000, 'mileage' => 8600,
                'transmission' => 'automatic', 'fuel_type' => 'petrol', 'body_type' => 'coupe',
                'color' => 'Guards Red', 'engine' => '3.0L Flat-6 Twin-Turbo', 'horsepower' => 443,
                'torque' => 530, 'drivetrain' => '4x2',
                'seats' => 4, 'condition' => 'used', 'is_featured' => true, 'image' => 'nlm-04',
            ],
            [
                'brand' => 'Land Rover', 'stock_no' => 'NLM-0005', 'title' => 'Range Rover Autobiography',
                'year' => 2023, 'price' => 1250000, 'cost_price' => 1140000, 'mileage' => 15800,
                'transmission' => 'automatic', 'fuel_type' => 'petrol', 'body_type' => 'suv',
                'color' => 'British Racing Green', 'engine' => '4.4L V8 Twin-Turbo', 'horsepower' => 523,
                'torque' => 750, 'drivetrain' => '4x4',
                'seats' => 5, 'condition' => 'used', 'is_featured' => true, 'image' => 'nlm-05',
            ],
            [
                'brand' => 'Lexus', 'stock_no' => 'NLM-0006', 'title' => 'Lexus LX 600 F-Sport',
                'year' => 2024, 'price' => 980000, 'cost_price' => 900000, 'mileage' => 5200,
                'transmission' => 'automatic', 'fuel_type' => 'petrol', 'body_type' => 'suv',
                'color' => 'Black', 'engine' => '3.5L V6 Twin-Turbo', 'horsepower' => 409,
                'torque' => 650, 'drivetrain' => '4x4',
                'seats' => 7, 'condition' => 'new', 'is_featured' => false, 'image' => 'nlm-06',
            ],
            [
                'brand' => 'Bentley', 'stock_no' => 'NLM-0007', 'title' => 'Bentley Continental GT V8',
                'year' => 2022, 'price' => 1900000, 'cost_price' => 1720000, 'mileage' => 9400,
                'transmission' => 'automatic', 'fuel_type' => 'petrol', 'body_type' => 'coupe',
                'color' => 'Verdant Green', 'engine' => '4.0L V8 Twin-Turbo', 'horsepower' => 542,
                'torque' => 770, 'drivetrain' => '4x4',
                'seats' => 4, 'condition' => 'used', 'is_featured' => true, 'image' => 'nlm-07',
            ],
            [
                'brand' => 'Rolls-Royce', 'stock_no' => 'NLM-0008', 'title' => 'Rolls-Royce Ghost Black Badge',
                'year' => 2023, 'price' => 3200000, 'cost_price' => 2950000, 'mileage' => 3800,
                'transmission' => 'automatic', 'fuel_type' => 'petrol', 'body_type' => 'sedan',
                'color' => 'Arctic White', 'engine' => '6.75L V12 Twin-Turbo', 'horsepower' => 591,
                'torque' => 900, 'drivetrain' => '4x4',
                'seats' => 5, 'condition' => 'used', 'is_featured' => true, 'image' => 'nlm-08',
            ],
            [
                'brand' => 'Ferrari', 'stock_no' => 'NLM-0009', 'title' => 'Ferrari Roma',
                'year' => 2022, 'price' => 2300000, 'cost_price' => 2100000, 'mileage' => 6200,
                'transmission' => 'automatic', 'fuel_type' => 'petrol', 'body_type' => 'coupe',
                'color' => 'Rosso Corsa', 'engine' => '3.9L V8 Twin-Turbo', 'horsepower' => 612,
                'torque' => 760, 'drivetrain' => '4x2',
                'seats' => 4, 'condition' => 'used', 'is_featured' => true, 'image' => 'nlm-09',
            ],
            [
                'brand' => 'Lamborghini', 'stock_no' => 'NLM-0010', 'title' => 'Lamborghini Urus S',
                'year' => 2023, 'price' => 2050000, 'cost_price' => 1880000, 'mileage' => 11500,
                'transmission' => 'automatic', 'fuel_type' => 'petrol', 'body_type' => 'suv',
                'color' => 'Giallo Auge', 'engine' => '4.0L V8 Twin-Turbo', 'horsepower' => 657,
                'torque' => 850, 'drivetrain' => '4x4',
                'seats' => 5, 'condition' => 'used', 'is_featured' => false, 'image' => 'nlm-10',
            ],
            [
                'brand' => 'Tesla', 'stock_no' => 'NLM-0011', 'title' => 'Tesla Model S Plaid',
                'year' => 2023, 'price' => 620000, 'cost_price' => 555000, 'mileage' => 21000,
                'transmission' => 'automatic', 'fuel_type' => 'electric', 'body_type' => 'sedan',
                'color' => 'Midnight Silver', 'engine' => 'Tri-Motor Electric', 'horsepower' => 1020,
                'torque' => 1420, 'drivetrain' => '4x4',
                'seats' => 5, 'condition' => 'used', 'is_featured' => false, 'image' => 'nlm-11',
            ],
            [
                'brand' => 'GMC', 'stock_no' => 'NLM-0012', 'title' => 'GMC Yukon Denali Ultimate',
                'year' => 2024, 'price' => 750000, 'cost_price' => 675000, 'mileage' => 8900,
                'transmission' => 'automatic', 'fuel_type' => 'petrol', 'body_type' => 'suv',
                'color' => 'Onyx Black', 'engine' => '6.2L V8', 'horsepower' => 420,
                'torque' => 624, 'drivetrain' => '4x4',
                'seats' => 8, 'condition' => 'new', 'is_featured' => false, 'image' => 'nlm-12',
            ],
        ];

        foreach ($cars as $row) {
            $brand = $brandRecords[$row['brand']];

            $car = Car::firstOrNew(['stock_no' => $row['stock_no']]);

            if (! $car->exists) {
                $car->status = 'available';
            }

            $car->fill([
                'brand_id' => $brand->id,
                'car_model_id' => $modelRecords[$row['brand']]->id,
                'title' => $row['title'],
                'year' => $row['year'],
                'price' => $row['price'],
                'cost_price' => $row['cost_price'],
                'mileage' => $row['mileage'],
                'previous_owners' => $row['condition'] === 'new' ? 0 : ((int) substr($row['stock_no'], -1) % 3) + 1,
                'transmission' => $row['transmission'],
                'fuel_type' => $row['fuel_type'],
                'body_type' => $row['body_type'],
                'color' => $row['color'],
                'engine' => $row['engine'],
                'horsepower' => $row['horsepower'],
                'torque' => $row['torque'],
                'drivetrain' => $row['drivetrain'],
                'seats' => $row['seats'],
                'condition' => $row['condition'],
                'is_featured' => $row['is_featured'],
            ])->save();

            $existingImages = $car->images()->get();
            $onlyPlaceholders = $existingImages->every(fn (CarImage $image) => str_ends_with($image->path, '.svg'));

            if ($existingImages->isEmpty() || $onlyPlaceholders) {
                $existingImages->each->delete();

                foreach ([1, 2] as $position) {
                    CarImage::create([
                        'car_id' => $car->id,
                        'path' => "cars/{$row['image']}-{$position}.jpg",
                        'is_primary' => $position === 1,
                        'sort_order' => $position - 1,
                    ]);
                }
            }
        }
    }
}
