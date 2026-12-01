<?php

namespace App\Filament\Admin\Resources\Sts\Pages;

use App\Filament\Admin\Resources\Sts\StResource;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreStock;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;

class BranchInventoryManager extends Page
{
    protected static string $resource = StResource::class;

    protected string $view = 'filament.admin.resources.sts.pages.branch-inventory-manager';

    public Store $record;

    public array $stocksData = [];

    public array $originalStocksData = [];

    // Filter & Search
    public string $search = '';
    public string $filterStorage = 'all'; // all, cold, room
    public string $filterStatus = 'all';  // all, out_of_stock, low_stock, safe
    public string $filterPrice = 'all';   // all, custom, default

    public function mount(Store $record): void
    {
        $this->record = $record;
        $this->loadStocks();
    }

    public function loadStocks(): void
    {
        $products = Product::where('is_active', true)->orderBy('name')->get();
        $existingStocks = StoreStock::where('store_id', $this->record->id)
            ->get()
            ->keyBy('product_id');

        $this->stocksData = [];

        foreach ($products as $product) {
            $stockItem = $existingStocks->get($product->id);

            $this->stocksData[$product->id] = [
                'product_name' => $product->name,
                'sku' => $product->sku,
                'is_cold_ready' => (bool) $product->is_cold_ready,
                'master_price' => (float) ($product->price ?? 0),
                'master_strike_price' => $product->strike_price !== null ? (float) $product->strike_price : null,
                'price' => $stockItem?->price !== null ? (string) (float) $stockItem->price : '',
                'strike_price' => $stockItem?->strike_price !== null ? (string) (float) $stockItem->strike_price : '',
                'stock' => (int) ($stockItem?->stock ?? 0),
                'cold_stock' => (int) ($stockItem?->cold_stock ?? 0),
            ];
        }

        $this->originalStocksData = $this->stocksData;
    }

    public function resetItemPrice(string $productId): void
    {
        if (! isset($this->stocksData[$productId])) {
            return;
        }

        $this->stocksData[$productId]['price'] = '';
        $this->stocksData[$productId]['strike_price'] = '';
    }

    public function isRowDirty(string $productId): bool
    {
        $current = $this->stocksData[$productId] ?? null;
        $original = $this->originalStocksData[$productId] ?? null;

        if (! $current || ! $original) {
            return false;
        }

        $currentPrice = ($current['price'] === '' || $current['price'] === null) ? null : (float) $current['price'];
        $originalPrice = ($original['price'] === '' || $original['price'] === null) ? null : (float) $original['price'];

        $currentStrike = ($current['strike_price'] === '' || $current['strike_price'] === null) ? null : (float) $current['strike_price'];
        $originalStrike = ($original['strike_price'] === '' || $original['strike_price'] === null) ? null : (float) $original['strike_price'];

        return $currentPrice !== $originalPrice
            || $currentStrike !== $originalStrike
            || (int) $current['stock'] !== (int) $original['stock']
            || (int) $current['cold_stock'] !== (int) $original['cold_stock'];
    }

    public function getDirtyCountProperty(): int
    {
        $count = 0;

        foreach (array_keys($this->stocksData) as $productId) {
            if ($this->isRowDirty($productId)) {
                $count++;
            }
        }

        return $count;
    }

    public function getFilteredStocksProperty(): array
    {
        return collect($this->stocksData)->filter(function ($item) {
            $matchesSearch = empty($this->search) ||
                str_contains(strtolower($item['product_name']), strtolower($this->search)) ||
                str_contains(strtolower($item['sku']), strtolower($this->search));

            $matchesStorage = match ($this->filterStorage) {
                'cold' => $item['is_cold_ready'] === true,
                'room' => $item['is_cold_ready'] === false,
                default => true,
            };

            $matchesStatus = match ($this->filterStatus) {
                'out_of_stock' => $item['stock'] <= 0,
                'low_stock' => $item['stock'] > 0 && $item['stock'] <= 5,
                'safe' => $item['stock'] > 5,
                default => true,
            };

            $hasCustomPrice = $item['price'] !== '' && $item['price'] !== null;
            $matchesPrice = match ($this->filterPrice) {
                'custom' => $hasCustomPrice,
                'default' => ! $hasCustomPrice,
                default => true,
            };

            return $matchesSearch && $matchesStorage && $matchesStatus && $matchesPrice;
        })->toArray();
    }

    public function getStatsProperty(): array
    {
        $totalSku = count($this->stocksData);
        $totalItems = collect($this->stocksData)->sum('stock');
        $totalColdItems = collect($this->stocksData)->sum('cold_stock');
        $lowStockCount = collect($this->stocksData)->filter(fn ($i) => $i['stock'] <= 5)->count();
        $customPriceCount = collect($this->stocksData)->filter(fn ($i) => $i['price'] !== '' && $i['price'] !== null)->count();

        return [
            'total_sku' => $totalSku,
            'total_items' => $totalItems,
            'total_cold_items' => $totalColdItems,
            'low_stock_count' => $lowStockCount,
            'custom_price_count' => $customPriceCount,
        ];
    }

    public function save(): void
    {
        $dirtyProductIds = [];

        foreach ($this->stocksData as $productId => $data) {
            $stock = (int) $data['stock'];
            $coldStock = (int) $data['cold_stock'];

            if ($coldStock > $stock) {
                Notification::make()
                    ->title('Gagal Menyimpan!')
                    ->body("Stok dingin untuk SKU '{$data['sku']}' tidak boleh melebihi Total Stok.")
                    ->danger()
                    ->send();
                return;
            }

            if ($data['price'] !== '' && $data['price'] !== null && (float) $data['price'] < 0) {
                Notification::make()
                    ->title('Gagal Menyimpan!')
                    ->body("Harga jual untuk SKU '{$data['sku']}' tidak boleh negatif.")
                    ->danger()
                    ->send();
                return;
            }

            if ($this->isRowDirty($productId)) {
                $dirtyProductIds[] = $productId;
            }
        }

        if (empty($dirtyProductIds)) {
            Notification::make()
                ->title('Tidak Ada Perubahan')
                ->body('Belum ada data stok atau harga cabang yang diubah.')
                ->info()
                ->send();
            return;
        }

        foreach ($dirtyProductIds as $productId) {
            $data = $this->stocksData[$productId];

            $price = ($data['price'] === '' || $data['price'] === null)
                ? null
                : (float) $data['price'];

            $strikePrice = ($data['strike_price'] === '' || $data['strike_price'] === null)
                ? null
                : (float) $data['strike_price'];

            StoreStock::updateOrCreate(
                [
                    'store_id' => $this->record->id,
                    'product_id' => $productId,
                ],
                [
                    'price' => $price,
                    'strike_price' => $strikePrice,
                    'stock' => (int) $data['stock'],
                    'cold_stock' => (int) $data['cold_stock'],
                ]
            );
        }

        $this->originalStocksData = $this->stocksData;

        $savedCount = count($dirtyProductIds);

        Notification::make()
            ->title('Inventaris & Harga Berhasil Diperbarui')
            ->body("{$savedCount} produk pada cabang {$this->record->name} berhasil disimpan.")
            ->success()
            ->send();
    }
}