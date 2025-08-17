<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Customer;
use Illuminate\Http\Request;
use Gnikyt\BasicShopifyAPI\BasicShopifyAPI;
use Gnikyt\BasicShopifyAPI\Options;
use Gnikyt\BasicShopifyAPI\Session;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        
        $localProducts = Product::count();
        $localCustomers = Customer::count();
        
        $shopifyProducts = 0;
        $shopifyCustomers = 0;
        
        try {
            $api = $this->createApiClient($user);
            $shopifyProducts = $this->getShopifyProductCount($api);
            $shopifyCustomers = $this->getShopifyCustomerCount($api);
        } catch (\Exception $e) {
            // Handle API errors gracefully
        }

        return view('dashboard', compact(
            'localProducts', 
            'localCustomers', 
            'shopifyProducts', 
            'shopifyCustomers'
        ));
    }

    private function createApiClient($shop): BasicShopifyAPI
    {
        $options = new Options();
        $options->setVersion(config('shopify-app.api_version'));
        
        $session = new Session(
            $shop->getDomain()->toNative(),
            $shop->password
        );

        return new BasicShopifyAPI($options, $session);
    }

    private function getShopifyProductCount(BasicShopifyAPI $api): int
    {
        $response = $api->rest('GET', '/admin/api/' . config('shopify-app.api_version') . '/products/count.json');
        return $response['body']['count'] ?? 0;
    }

    private function getShopifyCustomerCount(BasicShopifyAPI $api): int
    {
        $response = $api->rest('GET', '/admin/api/' . config('shopify-app.api_version') . '/customers/count.json');
        return $response['body']['count'] ?? 0;
    }
}
