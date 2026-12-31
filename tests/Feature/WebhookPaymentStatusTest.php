<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckApiKey;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\SalesPayment;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class WebhookPaymentStatusTest extends TestCase
{
    use DatabaseTransactions;

    private function createTestSale(string $orderNo, int $paymentStatus = Sale::UNPAID): Sale
    {
        $customer = Customer::first() ?? Customer::create([
            'name' => 'Test Customer',
            'email' => 'test-payment@example.com',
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
            'grand_total' => 106.13,
            'received_amount' => 0,
            'paid_amount' => $paymentStatus === Sale::PAID ? 106.13 : 0,
            'payment_type' => 1,
            'status' => 1,
            'payment_status' => $paymentStatus,
            'order_no' => $orderNo,
        ]);
    }

    public function test_marks_unpaid_order_as_paid_and_creates_sales_payment_without_duplicates(): void
    {
        $sale = $this->createTestSale('TEST_PAY_001', Sale::UNPAID);
        $warehouse = Warehouse::findOrFail($sale->warehouse_id);

        $payload = [
            'order_no' => $sale->order_no,
            'operation' => 'Confirmed',
            'warehouse' => $warehouse->country_code ?? 'SI',
            'items' => [],
            'payment_status' => 'paid',
        ];

        $this->withoutMiddleware(CheckApiKey::class)
            ->postJson('/api/webhook/order/statuschanged', $payload)
            ->assertStatus(200);

        $this->withoutMiddleware(CheckApiKey::class)
            ->postJson('/api/webhook/order/statuschanged', array_merge($payload, ['payment_status' => Sale::PAID]))
            ->assertStatus(200);

        $sale->refresh();
        $this->assertSame(Sale::PAID, (int) $sale->payment_status);
        $this->assertEqualsWithDelta(106.13, (float) $sale->paid_amount, 0.01);
        $this->assertSame(1, SalesPayment::where('sale_id', $sale->id)->count());
    }

    public function test_marks_paid_order_as_unpaid_and_resets_paid_amount(): void
    {
        $sale = $this->createTestSale('TEST_PAY_002', Sale::PAID);
        $warehouse = Warehouse::findOrFail($sale->warehouse_id);
        SalesPayment::create([
            'sale_id' => $sale->id,
            'payment_date' => '2026-12-31',
            'payment_type' => 1,
            'amount' => 106.13,
            'received_amount' => 106.13,
        ]);

        $this->withoutMiddleware(CheckApiKey::class)
            ->postJson('/api/webhook/order/statuschanged', [
                'order_no' => $sale->order_no,
                'operation' => 'Pending',
                'warehouse' => $warehouse->country_code ?? 'SI',
                'items' => [],
                'payment_status' => 'unpaid',
            ])
            ->assertStatus(200);

        $sale->refresh();
        $this->assertSame(Sale::UNPAID, (int) $sale->payment_status);
        $this->assertEqualsWithDelta(0.0, (float) $sale->paid_amount, 0.01);
        $this->assertSame(0, SalesPayment::where('sale_id', $sale->id)->count());
    }
}
