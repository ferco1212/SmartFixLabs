<?php

namespace App\Console\Commands;

use App\Models\InventoryItem;
use App\Models\OnlineProduct;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Repair;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class ResetDemoCommand extends Command
{
    protected $signature = 'demo:reset {--no-seed : Limpia demo pero no vuelve a sembrar}';

    protected $description = 'Reinicia usuarios y datos demo para presentaciones comerciales';

    public function handle(): int
    {
        $demoResetEnabled = filter_var((string) env('DEMO_RESET_ENABLED', false), FILTER_VALIDATE_BOOL);
        if (app()->environment('production') && !$demoResetEnabled) {
            $this->error('demo:reset esta deshabilitado en production. Define DEMO_RESET_ENABLED=true para habilitarlo.');
            return self::FAILURE;
        }

        $demoEmails = [
            'superadmin@example.com',
            'teamowner@example.com',
            'worker@example.com',
            'individual@example.com',
            'demo@example.com',
            'admin@example.com',
            'cliente@example.com',
        ];

        DB::transaction(function () use ($demoEmails) {
            $demoUserIds = User::whereIn('email', $demoEmails)->pluck('id');

            if ($demoUserIds->isNotEmpty()) {
                Repair::whereIn('business_id', $demoUserIds)
                    ->orWhereIn('created_by', $demoUserIds)
                    ->orWhereIn('technician_id', $demoUserIds)
                    ->forceDelete();

                DB::table('sessions')->whereIn('user_id', $demoUserIds)->delete();
                DB::table('model_has_roles')->whereIn('model_id', $demoUserIds)->delete();
                DB::table('model_has_permissions')->whereIn('model_id', $demoUserIds)->delete();

                User::whereIn('id', $demoUserIds)->delete();
            }

            OnlineProduct::where('sku', 'like', 'DEMO-%')->delete();
            InventoryItem::where('sku', 'like', 'DEMO-%')->delete();
            Product::where('sku', 'like', 'DEMO-%')->delete();
            Quote::where('quote_number', 'like', 'DEMO-%')->delete();
        });

        $this->info('Datos demo limpiados.');

        if (!$this->option('no-seed')) {
            Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\RbacSeeder', '--force' => true]);
            Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\DemoDataSeeder', '--force' => true]);

            $this->line(trim(Artisan::output()));
            $this->info('Datos demo regenerados.');
        }

        return self::SUCCESS;
    }
}
