<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Get all repairs grouped by business_id, customer_name, customer_email, customer_phone
        // (to insert clean unique customers)
        $uniqueCustomers = DB::table('repairs')
            ->select('business_id', 'customer_name', 'customer_email', 'customer_phone')
            ->distinct()
            ->whereNotNull('customer_name')
            ->get();

        foreach ($uniqueCustomers as $cData) {
            $customerName = trim($cData->customer_name);
            if ($customerName === '') continue;

            $existingCustomer = DB::table('customers')
                ->where('business_id', $cData->business_id)
                ->where('name', $customerName)
                ->first();
            
            if (!$existingCustomer) {
                $customerId = DB::table('customers')->insertGetId([
                    'business_id' => $cData->business_id,
                    'name' => $customerName,
                    'email' => $cData->customer_email,
                    'phone' => $cData->customer_phone,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $customerId = $existingCustomer->id;
            }

            // Update all repairs for this exact user signature
            DB::table('repairs')
                ->where('business_id', $cData->business_id)
                ->where('customer_name', $cData->customer_name)
                // We use is_null logic for phones/emails to match correctly
                ->where(function($q) use ($cData) {
                    if ($cData->customer_phone) {
                        $q->where('customer_phone', $cData->customer_phone);
                    } else {
                        $q->whereNull('customer_phone');
                    }
                })
                ->where(function($q) use ($cData) {
                    if ($cData->customer_email) {
                        $q->where('customer_email', $cData->customer_email);
                    } else {
                        $q->whereNull('customer_email');
                    }
                })
                ->update(['customer_id' => $customerId]);
        }
    }

    public function down(): void
    {
        // To reverse, we just nullify the customer_id in repairs.
        // We will not delete the customers to prevent data loss.
        DB::table('repairs')->update(['customer_id' => null]);
    }
};
