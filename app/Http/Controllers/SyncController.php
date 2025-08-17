<?php

namespace App\Http\Controllers;

use App\Jobs\SyncProductsJob;
use App\Jobs\SyncCustomersJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function syncProducts(Request $request): JsonResponse
    {
        $shop = $request->user();
        
        if (!$shop) {
            return response()->json([
                'error' => 'Shop not authenticated',
                'status' => 'error'
            ], 401);
        }
        
        SyncProductsJob::dispatch($shop);
        
        return response()->json([
            'message' => 'Product sync started in background',
            'status' => 'queued'
        ]);
    }
    
    public function syncCustomers(Request $request): JsonResponse
    {
        $shop = $request->user();
        
        if (!$shop) {
            return response()->json([
                'error' => 'Shop not authenticated',
                'status' => 'error'
            ], 401);
        }
        
        SyncCustomersJob::dispatch($shop);
        
        return response()->json([
            'message' => 'Customer sync started in background', 
            'status' => 'queued'
        ]);
    }
}