<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\InventoryItem;
use App\Models\OnlineProduct;
use App\Models\Quote;
use App\Models\Repair;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoDataSeeder omitido en produccion.');
            return;
        }

        $superAdmin = User::where('email', 'superadmin@example.com')->first();
        $teamOwner = User::where('email', 'teamowner@example.com')->first();
        $teamWorker = User::where('email', 'worker@example.com')->first();
        $individual = User::where('email', 'individual@example.com')->first();
        $demo = User::where('email', 'demo@example.com')->first();

        if (!$superAdmin || !$teamOwner || !$teamWorker || !$individual || !$demo) {
            $this->command?->warn('Usuarios demo no encontrados. Ejecuta primero RbacSeeder.');
            return;
        }

        $products = [
            ['sku' => 'DEMO-TM-BAT-001', 'name' => 'Bateria iPhone 11', 'category' => 'Repuestos', 'stock' => 12, 'price' => 34.90, 'business_id' => $teamOwner->id, 'created_by' => $teamOwner->id],
            ['sku' => 'DEMO-TM-SCR-002', 'name' => 'Pantalla Samsung A52', 'category' => 'Pantallas', 'stock' => 6, 'price' => 59.00, 'business_id' => $teamOwner->id, 'created_by' => $teamOwner->id],
            ['sku' => 'DEMO-IND-ACC-003', 'name' => 'Cargador USB-C 20W', 'category' => 'Accesorios', 'stock' => 25, 'price' => 14.99, 'business_id' => $individual->id, 'created_by' => $individual->id],
        ];

        foreach ($products as $product) {
            $item = InventoryItem::updateOrCreate(
                ['business_id' => $product['business_id'], 'sku' => $product['sku']],
                $product + ['is_active' => true]
            );

            if (str_contains(strtolower($product['category']), 'accesor')) {
                OnlineProduct::updateOrCreate(
                    ['business_id' => $product['business_id'], 'inventory_item_id' => $item->id],
                    [
                        'name' => $product['name'],
                        'sku' => $product['sku'],
                        'category' => $product['category'],
                        'stock' => $product['stock'],
                        'price' => $product['price'],
                        'is_active' => true,
                        'is_published' => true,
                        'created_by' => $product['created_by'],
                    ]
                );
            }

            // Backward compatibility while legacy products table still exists.
            Product::updateOrCreate(['sku' => $product['sku']], $product + ['is_active' => true]);
        }

        $quotes = [
            [
                'quote_number' => 'DEMO-Q-001',
                'customer_name' => 'Cliente Team Demo',
                'device' => 'iPhone 12',
                'total_amount' => 89.90,
                'status' => 'approved',
                'items' => [
                    ['item' => 'Pantalla OLED', 'qty' => 1, 'price' => 79.90],
                    ['item' => 'Mano de obra', 'qty' => 1, 'price' => 10.00],
                ],
            ],
            [
                'quote_number' => 'DEMO-Q-002',
                'customer_name' => 'Cliente Individual Demo',
                'device' => 'Xiaomi Redmi Note 11',
                'total_amount' => 39.50,
                'status' => 'pending',
                'items' => [
                    ['item' => 'Cambio de pin de carga', 'qty' => 1, 'price' => 39.50],
                ],
            ],
        ];

        foreach ($quotes as $quote) {
            Quote::updateOrCreate(
                ['quote_number' => $quote['quote_number']],
                [
                    'customer_name' => $quote['customer_name'],
                    'device' => $quote['device'],
                    'total_amount' => $quote['total_amount'],
                    'status' => $quote['status'],
                    'items' => $quote['items'],
                    'created_by' => $teamOwner->id,
                    'business_id' => $teamOwner->id,
                ]
            );
        }

        $repairs = [
            [
                'ticket_id' => 'DEMO-T-001',
                'customer_name' => 'Empresa Team Owner',
                'customer_phone' => '555-100-0001',
                'fault_description' => 'No enciende despues de golpe.',
                'status' => 'diagnostic',
                'priority' => 'high',
                'estimated_cost' => 120,
                'advance_payment' => 20,
                'technician_id' => $teamWorker->id,
                'created_by' => $teamOwner->id,
                'business_id' => $teamOwner->id,
            ],
            [
                'ticket_id' => 'DEMO-T-002',
                'customer_name' => 'Cliente Individual',
                'customer_phone' => '555-100-0002',
                'fault_description' => 'Cambio de bateria por desgaste.',
                'status' => 'in_progress',
                'priority' => 'normal',
                'estimated_cost' => 35,
                'advance_payment' => 15,
                'technician_id' => null,
                'created_by' => $individual->id,
                'business_id' => $individual->id,
            ],
            [
                'ticket_id' => 'DEMO-T-003',
                'customer_name' => 'Cliente Demo Publico',
                'customer_phone' => '555-100-0003',
                'fault_description' => 'Pantalla quebrada.',
                'status' => 'pending',
                'priority' => 'normal',
                'estimated_cost' => 70,
                'advance_payment' => 0,
                'technician_id' => null,
                'created_by' => $demo->id,
                'business_id' => $demo->id,
            ],
            [
                'ticket_id' => 'DEMO-T-004',
                'customer_name' => 'Cliente Super Admin',
                'customer_phone' => '555-100-0004',
                'fault_description' => 'Recuperacion de datos.',
                'status' => 'ready',
                'priority' => 'low',
                'estimated_cost' => 90,
                'advance_payment' => 45,
                'technician_id' => $teamWorker->id,
                'created_by' => $superAdmin->id,
                'business_id' => $superAdmin->id,
            ],
        ];

        foreach ($repairs as $repair) {
            $repair['tracking_code'] = \Illuminate\Support\Str::random(10);
            Repair::updateOrCreate(
                ['ticket_id' => $repair['ticket_id']],
                $repair
            );
        }
    }
}
