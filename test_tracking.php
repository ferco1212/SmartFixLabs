<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$repair = App\Models\Repair::query()
    ->with([
        'brand:id,name', 
        'deviceModel:id,name',
        'business:id,name,store_display_name,contact_phone,whatsapp_phone',
        'activityLogs' => function ($query) {
            $query->orderBy('created_at', 'desc');
        }
    ])
    ->latest('id')
    ->first();

if (!$repair) {
    echo "No repairs found.\n";
    exit;
}

echo "Tracking Code: " . $repair->tracking_code . "\n";
echo "Brand: " . ($repair->brand->name ?? 'N/D') . "\n";
echo "Model: " . ($repair->deviceModel->name ?? '') . "\n";
echo "Business: " . ($repair->business->store_display_name ?? $repair->business->name ?? 'Taller') . "\n";
echo "WhatsApp: " . ($repair->business->whatsapp_phone ?? $repair->business->contact_phone ?? 'N/A') . "\n";
echo "Logs: " . $repair->activityLogs->count() . "\n";
foreach($repair->activityLogs as $log) {
    echo " - " . $log->summary . "\n";
}
