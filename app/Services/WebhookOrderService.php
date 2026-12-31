<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\SalesPayment;
use App\Models\Shipment;
use Carbon\Carbon;

class WebhookOrderService
{
    private const COURIER_MAP = [
        'GLS' => 1,
        'GHD' => 1,
        'MYGLS' => 1,
        'EXPEDICO' => 2,
        'REDEX' => 3,
        'REDX' => 3,
        'PACTIC' => 4,
        'PACTICHD' => 4,
        'PACKETA' => 5,
        'PHD' => 5,
        'PATHAO' => 6,
        'FAN COURIER' => 7,
        'FANEU' => 7,
        'FEDEX' => 8,
        'OVERSEAS' => 9,
        'WAREHOUSE' => 10,
        'WP' => 10,
        'HD' => 10,
        'DHL' => 11,
    ];

    /**
     * Split an external combo unit price across its constituent sale items
     * so their sum matches the external combo price without rounding drift.
     *
     * @return array<int, float>
     */
    public function splitComboUnitPrices(float $comboUnitPrice, int $count): array
    {
        if ($count <= 0) {
            return [];
        }

        $totalCents = (int) round($comboUnitPrice * 100);
        $baseCents = intdiv($totalCents, $count);
        $remainderCents = $totalCents - ($baseCents * $count);

        $prices = [];
        for ($i = 0; $i < $count; $i++) {
            $itemCents = $baseCents + ($i < $remainderCents ? 1 : 0);
            $prices[] = round($itemCents / 100, 2);
        }

        return $prices;
    }

    /**
     * Normalize external payment_status values ('paid'/1 or 'unpaid'/2).
     */
    public function normalizePaymentStatus($rawStatus): ?int
    {
        if ($rawStatus === null || $rawStatus === '') {
            return null;
        }

        if (is_numeric($rawStatus)) {
            $intStatus = (int) $rawStatus;
            return in_array($intStatus, [Sale::PAID, Sale::UNPAID], true) ? $intStatus : null;
        }

        $normalized = strtolower(trim((string) $rawStatus));
        if ($normalized === 'paid') {
            return Sale::PAID;
        }
        if (in_array($normalized, ['unpaid', 'pending', 'failed', 'cancelled'], true)) {
            return Sale::UNPAID;
        }

        return null;
    }

    /**
     * Sync sale payment_status, paid_amount, and SalesPayment records idempotently.
     */
    public function syncPaymentStatus(Sale $sale, int $paymentStatus): void
    {
        if ($paymentStatus === Sale::PAID) {
            $sale->payment_status = Sale::PAID;
            $sale->paid_amount = $sale->grand_total;

            SalesPayment::firstOrCreate(
                ['sale_id' => $sale->id],
                [
                    'payment_date' => Carbon::now(),
                    'payment_type' => $sale->payment_type,
                    'amount' => $sale->grand_total,
                    'received_amount' => $sale->grand_total,
                ]
            );
        } elseif ($paymentStatus === Sale::UNPAID) {
            $sale->payment_status = Sale::UNPAID;
            $sale->paid_amount = 0;
            SalesPayment::where('sale_id', $sale->id)->delete();
        }
    }

    /**
     * Assign or update courier & tracking details for an order's shipment.
     */
    public function assignCourier(Sale $sale, array $payload): Shipment
    {
        $parcelCompanyId = $payload['parcel_company_id'] ?? null;
        if ($parcelCompanyId === null) {
            $candidates = [
                $payload['code'] ?? null,
                $payload['courier_code'] ?? null,
                $payload['courier'] ?? null,
                $payload['courier_name'] ?? null,
                $payload['name'] ?? null,
            ];
            foreach ($candidates as $candidate) {
                $key = strtoupper(trim((string) $candidate));
                if ($key === '') {
                    continue;
                }
                if (isset(self::COURIER_MAP[$key])) {
                    $parcelCompanyId = self::COURIER_MAP[$key];
                    break;
                }
                foreach (self::COURIER_MAP as $mapKey => $mapId) {
                    if (strlen($mapKey) >= 3 && str_contains($key, $mapKey)) {
                        $parcelCompanyId = $mapId;
                        break 2;
                    }
                }
            }
        }

        $attributes = [];
        if ($parcelCompanyId !== null) {
            $attributes['parcel_company_id'] = (int) $parcelCompanyId;
        }
        $parcelNumber = $payload['parcel_number'] ?? $payload['tracking_number'] ?? null;
        if ($parcelNumber !== null) {
            $attributes['parcel_number'] = $parcelNumber;
        }
        if (!empty($payload['status_description'])) {
            $attributes['status_description'] = $payload['status_description'];
        }

        return Shipment::updateOrCreate(
            ['sale_id' => $sale->id],
            $attributes
        );
    }
}
