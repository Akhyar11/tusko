<?php

namespace App\Http\Resources\Concerns;

use App\Services\MenuService;
use Illuminate\Http\Request;

/**
 * Data internal produk (modal, margin, vendor, rak) hanya boleh diterima admin.
 */
trait HidesInternalProductData
{
    private const INTERNAL_PRODUCT_FIELDS = ['cost_price', 'profit_margin', 'vendor', 'vendor_id', 'warehouse_bin'];

    public static function viewerIsAdmin(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && app(MenuService::class)->isAdmin($user);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function forViewer(Request $request, array $data): array
    {
        if (self::viewerIsAdmin($request)) {
            return $data;
        }

        $hidden = array_flip(self::INTERNAL_PRODUCT_FIELDS);

        if (isset($data['variants'])) {
            $data['variants'] = collect($data['variants'])
                ->map(fn ($variant) => array_diff_key((array) $variant, $hidden))
                ->values()
                ->all();
        }

        return array_diff_key($data, $hidden);
    }
}
