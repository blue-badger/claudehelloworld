<?php

namespace App\Http\Controllers;

use App\Jobs\SyncProductsJob;
use App\Jobs\SyncCustomersJob;
use App\Models\SyncJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Osiset\ShopifyApp\Traits\ApiController as ShopifyApiController;

class ApiController extends Controller
{
    use ShopifyApiController;
    
    public function syncProducts(Request $request): JsonResponse
    {
        \Log::info('Sync products endpoint hit', [
            'headers' => $request->headers->all(),
            'user' => $request->user() ? 'authenticated' : 'not authenticated'
        ]);
        
        $shop = $request->user();
        
        if (!$shop) {
            \Log::error('Shop not authenticated in sync products');
            return response()->json(['error' => 'Shop not authenticated'], 401);
        }
        
        \Log::info('Dispatching product sync job for shop', ['shop' => $shop->name]);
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
            return response()->json(['error' => 'Shop not authenticated'], 401);
        }
        
        SyncCustomersJob::dispatch($shop);
        
        return response()->json([
            'message' => 'Customer sync started in background', 
            'status' => 'queued'
        ]);
    }

    public function getSyncStatus(Request $request): JsonResponse
    {
        $runningJobs = SyncJob::whereIn('status', ['running'])->get();
        $recentJobs = SyncJob::orderBy('created_at', 'desc')->limit(5)->get();

        return response()->json([
            'running_jobs' => $runningJobs,
            'recent_jobs' => $recentJobs,
        ]);
    }
}