<?php

namespace App\Services;

use App\Models\Warehouse;

/**
 * FulfillmentOriginService — titik asal tarif pengiriman dari gudang pemenuh (T06.6/T40).
 *
 * Tarif ongkir harus dihitung dari gudang yang benar-benar mengirim barang, bukan dari
 * pengaturan asal global toko. Dipakai bersama oleh tampilan tarif (checkout FE) dan
 * pembuatan pesanan (CheckoutController) agar angka keduanya konsisten.
 */
class FulfillmentOriginService
{
    public function __construct(private readonly WarehouseAllocationService $allocation)
    {
    }

    /**
     * Gudang pemenuh untuk daftar item (alokasi item pertama, sama seperti checkout);
     * fallback ke gudang utama.
     *
     * @param  array<int, array{product_id: int|string, product_variant_id?: int|string|null, quantity: int|string}>  $items
     */
    public function warehouseIdForItems(array $items): ?int
    {
        $warehouseId = null;

        $first = $items[0] ?? null;
        if ($first && ! empty($first['product_id'])) {
            $balance = $this->allocation->allocate(
                (int) $first['product_id'],
                ! empty($first['product_variant_id']) ? (int) $first['product_variant_id'] : null,
                max(1, (int) ($first['quantity'] ?? 1))
            );
            $warehouseId = $balance?->warehouse_id;
        }

        return $warehouseId
            ?: Warehouse::query()->where('is_primary', true)->value('id');
    }

    /**
     * Konteks asal tarif (Area ID Biteship + kode pos) dari satu gudang.
     *
     * @return array{origin_biteship_area_id: ?string, origin_postal_code: ?string}
     */
    public function originForWarehouse(?int $warehouseId): array
    {
        $warehouse = $warehouseId ? Warehouse::query()->find($warehouseId) : null;

        $area = trim((string) ($warehouse?->biteship_area_id ?? ''));
        $postal = trim((string) ($warehouse?->postal_code ?? ''));

        return [
            'origin_biteship_area_id' => $area !== '' ? $area : null,
            'origin_postal_code' => $postal !== '' ? $postal : null,
        ];
    }
}
