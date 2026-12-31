<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckApiKey;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\SalesPayment;
use App\Models\Shipment;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class WebhookStatusDetailsSyncTest extends TestCase
{
    use DatabaseTransactions;

    private function createTestSale(string $orderNo, int $paymentStatus = Sale::UNPAID): Sale
    {
        $customer = Customer::first() ?? Customer::create([
            'name' => 'Test Customer',
            'email' => 'test-details@example.com',
            'phone' => '123456789',
            'country' => 'DE',
            'city' => 'Berlin',
            'address' => 'Test Street 1',
        ]);

        $warehouse = Warehouse::where('country_code', 'SI')->first() ?? Warehouse::first();

        return Sale::create([
            'date' => '2026-12-31',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'tax_type' => Sale::INCLUSIVE,
            'discount' => 0,
            'shipping' => 0,
            'grand_total' => 106.13,
            'received_amount' => 0,
            'paid_amount' => $paymentStatus === Sale::PAID ? 106.13 : 0,
            'payment_type' => 1,
            'status' => 1,
            'payment_status' => $paymentStatus,
            'order_no' => $orderNo,
        ]);
    }

    public function test_statuschanged_syncs_paid_and_unpaid_from_order_details_payment_status(): void
    {
        $sale = $this->createTestSale('TEST_OD_PAY_001', Sale::UNPAID);
        $warehouse = Warehouse::findOrFail($sale->warehouse_id);

        $this->withoutMiddleware(CheckApiKey::class)
            ->postJson('/api/webhook/order/statuschanged', [
                'order_no' => $sale->order_no,
                'operation' => 'Confirmed',
                'warehouse' => $warehouse->country_code,
                'items' => [],
                'orderDetails' => [
                    'paymentStatus' => 'PAID',
                ],
            ])
            ->assertStatus(200);

        $sale->refresh();
        $this->assertSame(Sale::PAID, (int) $sale->payment_status);
        $this->assertSame(1, SalesPayment::where('sale_id', $sale->id)->count());

        $this->withoutMiddleware(CheckApiKey::class)
            ->postJson('/api/webhook/order/statuschanged', [
                'order_no' => $sale->order_no,
                'operation' => 'Pending',
                'warehouse' => $warehouse->country_code,
                'items' => [],
                'orderDetails' => [
                    'paymentStatus' => 'UNPAID',
                ],
            ])
            ->assertStatus(200);

        $sale->refresh();
        $this->assertSame(Sale::UNPAID, (int) $sale->payment_status);
        $this->assertSame(0, SalesPayment::where('sale_id', $sale->id)->count());
    }

    public function test_statuschanged_syncs_courier_from_ecombackend_code_and_tracking_number(): void
    {
        $sale = $this->createTestSale('TEST_OD_COURIER_001', Sale::UNPAID);
        $warehouse = Warehouse::findOrFail($sale->warehouse_id);

        $this->withoutMiddleware(CheckApiKey::class)
            ->postJson('/api/webhook/order/statuschanged', [
                'order_no' => $sale->order_no,
                'operation' => 'Confirmed',
                'warehouse' => $warehouse->country_code,
                'items' => [],
                'orderDetails' => [
                    'paymentStatus' => 'UNPAID',
                    'trackingNumber' => 'GLS-TRACK-777',
                    'courierServices' => [
                        'name' => 'GLS Home Delivery',
                        'code' => 'ghd',
                    ],
                ],
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('shipments', [
            'sale_id' => $sale->id,
            'parcel_company_id' => 1,
            'parcel_number' => 'GLS-TRACK-777',
        ]);

        // Re-assign to Packeta (phd -> 5)
        $this->withoutMiddleware(CheckApiKey::class)
            ->postJson('/api/webhook/order/statuschanged', [
                'order_no' => $sale->order_no,
                'operation' => 'Picked Up',
                'warehouse' => $warehouse->country_code,
                'items' => [],
                'orderDetails' => [
                    'trackingNumber' => 'PKT-TRACK-888',
                    'courierServices' => [
                        'name' => 'Packeta Home',
                        'code' => 'phd',
                    ],
                ],
            ])
            ->assertStatus(200);

        $this->assertSame(1, Shipment::where('sale_id', $sale->id)->count());
        $this->assertDatabaseHas('shipments', [
            'sale_id' => $sale->id,
            'parcel_company_id' => 5,
            'parcel_number' => 'PKT-TRACK-888',
        ]);
    }
}
