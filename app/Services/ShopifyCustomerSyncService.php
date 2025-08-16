<?php

namespace App\Services;

use App\Models\Customer;
use Osiset\ShopifyApp\Contracts\ShopModel;
use Gnikyt\BasicShopifyAPI\BasicShopifyAPI;
use Gnikyt\BasicShopifyAPI\Options;
use Gnikyt\BasicShopifyAPI\Session;

class ShopifyCustomerSyncService
{
    public function syncCustomers(ShopModel $shop): int
    {
        $api = $this->createApiClient($shop);
        $customers = $this->fetchAllCustomers($api);
        $syncedCount = 0;

        foreach ($customers as $customerData) {
            $this->syncCustomer($customerData);
            $syncedCount++;
        }

        return $syncedCount;
    }

    private function createApiClient(ShopModel $shop): BasicShopifyAPI
    {
        $options = new Options();
        $options->setVersion(config('shopify-app.api_version'));
        
        $session = new Session(
            $shop->getDomain()->toNative(),
            $shop->password
        );

        return new BasicShopifyAPI($options, $session);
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
            $customers = $response['body']['customers'] ?? [];
            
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