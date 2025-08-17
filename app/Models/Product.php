<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'shopify_id',
        'title',
        'body_html',
        'vendor',
        'product_type',
        'handle',
        'status',
        'published_scope',
        'tags',
        'variants',
        'options',
        'images',
        'image',
        'shopify_created_at',
        'shopify_updated_at',
    ];

    protected $casts = [
        'variants' => 'array',
        'options' => 'array',
        'images' => 'array',
        'image' => 'array',
        'shopify_created_at' => 'datetime',
        'shopify_updated_at' => 'datetime',
    ];
}
