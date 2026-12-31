<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckApiKey;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\Shipment;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class WebhookCourierAssignTest extends TestCase
{
    use DatabaseTransactions;

    private function createTestSale(string $orderNo = 'TEST_COURIER_001'): Sale
    {
        $customer = Customer::first() ?? Customer::create([
            'name' => 'Test Customer',
            'email' => 'test-courier@example.com',
            'phone' => '123456789',
            'country' => 'DE',
            'city' => 'Berlin',
            'address' => 'Test Street 1',
        ]);

        $warehouse = Warehouse::first() ?? Warehouse::create([
            'name' => 'Test Warehouse',
            'phone' => '123456789',
            'country' => 'SI',
            'city' => 'Celje',
            'email' => 'wh@example.com',
            'zip_code' => '3000',
        ]);

        return Sale::create([
            'date' => '2026-12-31',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'discount' => 0,
            'shipping' => 0,
            'grand_total' => 100,
            'received_amount' => 0,
            'paid_amount' => 0,
            'payment_type' => 1,
            'status' => 1,
            'payment_status' => Sale::UNPAID,
            'order_no' => $orderNo,
        ]);
    }

    public function test_assigns_courier_by_name_and_parcel_number_creates_shipment(): void
    {
        $sale = $this->createTestSale('TEST_COURIER_001');

        $response = $this->withoutMiddleware(CheckApiKey::class)
            ->postJson('/api/webhook/order/courier-assign', [
                'order_no' => $sale->order_no,
                'courier' => 'DHL',
                'parcel_number' => 'TRACK123',
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('shipments', [
            'sale_id' => $sale->id,
            'parcel_company_id' => 11,
            'parcel_number' => 'TRACK123',
        ]);
    }

    public function test_updates_existing_shipment_without_creating_duplicate(): void
    {
        $sale = $this->createTestSale('TEST_COURIER_002');
        Shipment::create([
            'sale_id' => $sale->id,
            'parcel_company_id' => 1,
            'parcel_number' => 'OLD_TRACK',
        ]);

        $response = $this->withoutMiddleware(CheckApiKey::class)
            ->postJson('/api/webhook/order/courier-assign', [
                'order_no' => $sale->order_no,
                'parcel_company_id' => 11,
                'parcel_number' => 'NEW_TRACK',
            ]);

        $response->assertStatus(200);
        $this->assertSame(1, Shipment::where('sale_id', $sale->id)->count());
        $this->assertDatabaseHas('shipments', [
            'sale_id' => $sale->id,
            'parcel_company_id' => 11,
            'parcel_number' => 'NEW_TRACK',
        ]);
    }

    public function test_returns_404_when_order_no_not_found(): void
    {
        $response = $this->withoutMiddleware(CheckApiKey::class)
            ->postJson('/api/webhook/order/courier-assign', [
                'order_no' => 'NON_EXISTENT_ORDER_99999',
                'courier' => 'GLS',
                'parcel_number' => 'TRACK999',
            ]);

        $response->assertStatus(404);
    }
}
