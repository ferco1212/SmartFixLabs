<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Brand;
use App\Models\DeviceModel;

class DeviceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $brands = [
            'Apple' => ['iPhone 15', 'iPhone 14', 'iPhone 13', 'iPhone 12', 'iPhone 11', 'iPad Pro', 'MacBook Air', 'MacBook Pro'],
            'Samsung' => ['Galaxy S24', 'Galaxy S23', 'Galaxy A54', 'Galaxy A34', 'Galaxy Z Fold5', 'Galaxy Tab S9'],
            'Xiaomi' => ['Redmi Note 13', 'Poco X6', 'Xiaomi 14', 'Redmi 12'],
            'Motorola' => ['Moto G84', 'Edge 40', 'Moto G54'],
            'Huawei' => ['P60 Pro', 'Mate X3', 'Nova 11'],
            'Honor' => ['Magic6 Pro', 'X9b', '90 Lite'],
            'Oppo' => ['Reno 10', 'A78', 'Find N3'],
        ];

        foreach ($brands as $brandName => $models) {
            $brand = Brand::firstOrCreate(['name' => $brandName]);

            foreach ($models as $modelName) {
                DeviceModel::firstOrCreate([
                    'brand_id' => $brand->id,
                    'name' => $modelName
                ]);
            }
        }
    }
}
