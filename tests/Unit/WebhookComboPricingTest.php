<?php

namespace Tests\Unit;

use App\Http\Controllers\API\StockManagementAPIController;
use Tests\TestCase;

class WebhookComboPricingTest extends TestCase
{
    public function test_splits_even_combo_price_across_two_items(): void
    {
        $controller = app(StockManagementAPIController::class);

        $prices = $controller->splitComboUnitPrices(73.50, 2);

        $this->assertSame([36.75, 36.75], $prices);
        $this->assertEqualsWithDelta(73.50, array_sum($prices), 0.0001);
    }

    public function test_splits_odd_cent_combo_price_without_rounding_drift(): void
    {
        $controller = app(StockManagementAPIController::class);

        $prices = $controller->splitComboUnitPrices(58.99, 2);

        $this->assertSame([29.50, 29.49], $prices);
        $this->assertEqualsWithDelta(58.99, array_sum($prices), 0.0001);
    }

    public function test_splits_combo_price_across_three_items_with_remainder(): void
    {
        $controller = app(StockManagementAPIController::class);

        $prices = $controller->splitComboUnitPrices(100.00, 3);

        $this->assertSame([33.34, 33.33, 33.33], $prices);
        $this->assertEqualsWithDelta(100.00, array_sum($prices), 0.0001);
    }

    public function test_returns_empty_array_when_count_is_zero(): void
    {
        $controller = app(StockManagementAPIController::class);

        $this->assertSame([], $controller->splitComboUnitPrices(73.50, 0));
    }

    public function test_sale_item_fillable_includes_combo_code(): void
    {
        $this->assertTrue(in_array('combo_code', (new \App\Models\SaleItem())->getFillable(), true));
    }

    public function test_sale_items_table_has_combo_code_column(): void
    {
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('sale_items', 'combo_code'));
    }
}
