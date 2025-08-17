<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\SyncJob;
use Osiset\ShopifyApp\Contracts\ShopModel;
use Gnikyt\BasicShopifyAPI\BasicShopifyAPI;
use Gnikyt\BasicShopifyAPI\Options;
use Gnikyt\BasicShopifyAPI\Session;

class ShopifyCustomerSyncService
{
    public function syncCustomers(ShopModel $shop): int
    {
        $syncJob = SyncJob::create([
            'type' => 'customers',
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            \Log::info('Starting customer sync for shop', ['shop' => $shop->name, 'sync_job_id' => $syncJob->id]);
            
            $api = $this->createApiClient($shop);
            $customers = $this->fetchAllCustomers($api);
            
            $syncJob->update(['total_items' => count($customers)]);
            \Log::info('Fetched customers from Shopify', ['count' => count($customers), 'sync_job_id' => $syncJob->id]);
            
            $syncedCount = 0;

            foreach ($customers as $customerData) {
                $this->syncCustomer($customerData);
                $syncedCount++;
                $syncJob->update(['processed_items' => $syncedCount]);
            }

            $syncJob->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            \Log::info('Customer sync completed', ['synced_count' => $syncedCount, 'sync_job_id' => $syncJob->id]);
            return $syncedCount;
        } catch (\Exception $e) {
            $syncJob->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);
            throw $e;
        }
    }

    private function createApiClient(ShopModel $shop): BasicShopifyAPI
    {
        $options = new Options();
        $options->setVersion(config('shopify-app.api_version'));
        $options->setApiSecret(config('shopify-app.api_secret'));
        
        $session = new Session(
            $shop->getDomain()->toNative(),
            $shop->password
        );

        $api = new BasicShopifyAPI($options);
        $api->setSession($session);
        return $api;
    }

    private function fetchAllCustomers(BasicShopifyAPI $api): array
    {
        $allCustomers = [];
        $pageInfo = null;

        do {
            $params = ['limit' => 250];
            if ($pageInfo) {
                $params['page_info'] = $pageInfo;
            }

            $response = $api->rest('GET', '/admin/api/' . config('shopify-app.api_version') . '/customers.json', $params);
            \Log::info('Customer API response received', ['status' => $response['status'] ?? 'unknown', 'body_type' => gettype($response['body'])]);
            
            if (is_string($response['body'])) {
                $responseBody = json_decode($response['body'], true);
            } else {
                $responseBody = $response['body']->toArray();
            }
            $customers = $responseBody['customers'] ?? [];
            \Log::info('Customers in this batch', ['count' => count($customers)]);
            
            $allCustomers = array_merge($allCustomers, $customers);
            
            $pageInfo = $response['link']['next'] ?? null;
        } while ($pageInfo);

        return $allCustomers;
    }

    private function syncCustomer(array $customerData): void
    {
        Customer::updateOrCreate(
            ['shopify_id' => $customerData['id']],
            [
                'email' => $customerData['email'],
                'first_name' => $customerData['first_name'],
                'last_name' => $customerData['last_name'],
                'phone' => $customerData['phone'],
                'addresses' => json_encode($customerData['addresses']),
                'accepts_marketing' => $customerData['accepts_marketing'] ?? false,
                'state' => $customerData['state'],
                'orders_count' => $customerData['orders_count'] ?? 0,
                'total_spent' => $customerData['total_spent'] ?? 0,
                'tags' => $customerData['tags'],
                'shopify_created_at' => $customerData['created_at'],
                'shopify_updated_at' => $customerData['updated_at'],
            ]
        );
    }
}