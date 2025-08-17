<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = [
        'shopify_id',
        'email',
        'first_name',
        'last_name',
        'phone',
        'addresses',
        'accepts_marketing',
        'state',
        'orders_count',
        'total_spent',
        'tags',
        'shopify_created_at',
        'shopify_updated_at',
    ];

    protected $casts = [
        'addresses' => 'array',
        'accepts_marketing' => 'boolean',
        'shopify_created_at' => 'datetime',
        'shopify_updated_at' => 'datetime',
    ];
}
