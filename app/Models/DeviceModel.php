<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Brand; // Added for the relationship

class DeviceModel extends Model
{
    protected $table = 'device_models'; // Ensure table name is correct if not following convention
    protected $fillable = ['name', 'brand_id'];
}
