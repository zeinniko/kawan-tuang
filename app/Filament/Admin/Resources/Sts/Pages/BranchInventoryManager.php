<?php

namespace App\Filament\Admin\Resources\Sts\Pages;

use App\Filament\Admin\Resources\Sts\StResource;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\StoreStock;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BranchInventoryManager extends Page
{
    protected static string $resource = StResource::class;

    protected string $view = 'filament.admin.resources.sts.pages.branch-inventory-manager';

    public Store $record;

    // Menyimpan seluruh data master produk & kondisi stok cabang saat ini
    public array $allProductsData = [];

    // Produk yang sedang aktif dipilih di panel kanan (default null)
    public ?string $selectedProductId = null;

    // Form Edit di Panel Kanan (Harga + Stok)
    public string $editPrice = '';
    public string $editStrikePrice = '';
    public int $editStock = 0;
    public int $editColdStock = 0;
    public string $movementType = 'adjustment';
    public string $movementReason = 'Penambahan / penyesuaian stok cabang';

    // Filter & Search
    public string $search = '';
    public string $filterStorage = 'all'; // all, cold, room
    public string $filterStatus = 'all';  // all, low_stock, safe
    public string $filterPrice = 'all';   // all, custom, default

    public function mount(Store $record): void
    {
        $this->record = $record;
        $this->loadStocks();
    }

    public function loadStocks(): void
    {
        $products = Product::with(['primaryImage', 'category'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $existingStocks = StoreStock::where('store_id', $this->record->id)
            ->get()
            ->keyBy('product_id');

        $this->allProductsData = [];

        foreach ($products as $product) {
            $stockItem = $existingStocks->get($product->id);
            $primaryImg = $product->primaryImage->first()?->image_url;

            $this->allProductsData[$product->id] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'category_name' => $product->category?->name ?? 'Umum',
                'sku' => $product->sku,
                'image_url' => $primaryImg,
                'is_cold_ready' => (bool) $product->is_cold_ready,
                'master_price' => (float) ($product->price ?? 0),
                'master_strike_price' => $product->strike_price !== null ? (float) $product->strike_price : null,
                'price' => $stockItem?->price !== null ? (string) (float) $stockItem->price : '',
                'strike_price' => $stockItem?->strike_price !== null ? (string) (float) $stockItem->strike_price : '',
                'stock' => (int) ($stockItem?->stock ?? 0),
                'cold_stock' => (int) ($stockItem?->cold_stock ?? 0),
            ];
        }

        // Jika sebelumnya ada produk terpilih, sinkronkan ulang nilainya; jika tidak, biarkan null
        if ($this->selectedProductId && isset($this->allProductsData[$this->selectedProductId])) {
            $this->populateRightForm($this->selectedProductId);
        } else {
            $this->selectedProductId = null;
        }
    }

    /**
     * Memilih produk dari tabel (sudah berstok) atau dari dropdown search (stok 0 -> otomatis set minimal 1)
     */
    public function selectProduct(string $productId, bool $isAddingNew = false): void
    {
        if (! isset($this->allProductsData[$productId])) {
            return;
        }

        $this->selectedProductId = $productId;
        $this->populateRightForm($productId, $isAddingNew);

        if ($isAddingNew) {
            $this->search = '';
        }
    }

    public function clearSelection(): void
    {
        $this->selectedProductId = null;
    }

    protected function populateRightForm(string $productId, bool $isAddingNew = false): void
    {
        $item = $this->allProductsData[$productId];

        $this->editPrice = $item['price'];
        $this->editStrikePrice = $item['strike_price'];

        // Jika ditambahkan dari search karena stoknya 0, set minimal 1
        if ($isAddingNew || (int) $item['stock'] <= 0) {
            $this->editStock = 1;
            $this->editColdStock = $item['is_cold_ready'] ? 1 : 0;
            $this->movementType = 'restock';
            $this->movementReason = 'Stok awal produk masuk cabang';
        } else {
            $this->editStock = (int) $item['stock'];
            $this->editColdStock = (int) $item['cold_stock'];
            $this->movementType = 'adjustment';
            $this->movementReason = 'Penyesuaian stok / harga cabang';
        }
    }

    public function resetRightFormPrice(): void
    {
        $this->editPrice = '';
        $this->editStrikePrice = '';
    }

    /**
     * Daftar produk yang tampil di TABEL UTAMA: HANYA yang memiliki stock > 0
     */
    public function getActiveBranchStocksProperty(): array
    {
        return collect($this->allProductsData)
            ->filter(fn ($item) => (int) $item['stock'] > 0)
            ->filter(function ($item) {
                $matchesSearch = empty($this->search) ||
                    str_contains(strtolower($item['product_name']), strtolower($this->search)) ||
                    str_contains(strtolower($item['sku']), strtolower($this->search));

                $matchesStorage = match ($this->filterStorage) {
                    'cold' => $item['is_cold_ready'] === true,
                    'room' => $item['is_cold_ready'] === false,
                    default => true,
                };

                $matchesStatus = match ($this->filterStatus) {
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
            })
            ->toArray();
    }

    /**
     * Bantuan Autocomplete saat mengetik di Search:
     * Menampilkan produk yang stoknya masih 0 di cabang ini agar bisa dipilih & diberi stok >= 1
     */
    public function getSearchSuggestionsProperty(): array
    {
        $keyword = trim($this->search);

        if ($keyword === '') {
            return [];
        }

        return collect($this->allProductsData)
            ->filter(fn ($item) => (int) $item['stock'] <= 0)
            ->filter(function ($item) use ($keyword) {
                return str_contains(strtolower($item['product_name']), strtolower($keyword)) ||
                    str_contains(strtolower($item['sku']), strtolower($keyword));
            })
            ->take(6)
            ->toArray();
    }

    public function getSelectedProductProperty(): ?array
    {
        if (! $this->selectedProductId || ! isset($this->allProductsData[$this->selectedProductId])) {
            return null;
        }

        return $this->allProductsData[$this->selectedProductId];
    }

    public function getSelectedProductMovementsProperty(): Collection
    {
        if (! $this->selectedProductId) {
            return collect();
        }

        return StockMovement::where('store_id', $this->record->id)
            ->where('product_id', $this->selectedProductId)
            ->latest()
            ->limit(6)
            ->get();
    }

    /**
     * KPI Summary berdasarkan produk yang aktif berstok di cabang
     */
    public function getStatsProperty(): array
    {
        $stockedItems = collect($this->allProductsData)->filter(fn ($i) => (int) $i['stock'] > 0);

        return [
            'total_sku' => $stockedItems->count(),
            'total_items' => $stockedItems->sum('stock'),
            'total_cold_items' => $stockedItems->sum('cold_stock'),
            'low_stock_count' => $stockedItems->filter(fn ($i) => (int) $i['stock'] <= 5)->count(),
            'custom_price_count' => $stockedItems->filter(fn ($i) => $i['price'] !== '' && $i['price'] !== null)->count(),
        ];
    }

    /**
     * Simpan perubahan Stok & Harga dari Panel Kanan
     */
    public function saveSelectedProduct(): void
    {
        if (! $this->selectedProductId || ! isset($this->allProductsData[$this->selectedProductId])) {
            return;
        }

        $productId = $this->selectedProductId;
        $current = $this->allProductsData[$productId];

        $newStock = (int) $this->editStock;
        $newColdStock = $current['is_cold_ready'] ? (int) $this->editColdStock : 0;

        if ($newStock < 0 || $newColdStock < 0) {
            Notification::make()
                ->title('Nilai Tidak Valid')
                ->body('Jumlah stok tidak boleh kurang dari 0.')
                ->danger()
                ->send();
            return;
        }

        if ($newColdStock > $newStock) {
            Notification::make()
                ->title('Stok Dingin Melebihi Total Stok')
                ->body("Stok dingin ({$newColdStock}) tidak boleh melebihi total stok ({$newStock}).")
                ->danger()
                ->send();
            return;
        }

        if ($this->editPrice !== '' && $this->editPrice !== null && (float) $this->editPrice < 0) {
            Notification::make()
                ->title('Harga Tidak Valid')
                ->body('Harga jual cabang tidak boleh negatif.')
                ->danger()
                ->send();
            return;
        }

        $oldStock = (int) $current['stock'];
        $stockDelta = $newStock - $oldStock;

        $price = ($this->editPrice === '' || $this->editPrice === null) ? null : (float) $this->editPrice;
        $strikePrice = ($this->editStrikePrice === '' || $this->editStrikePrice === null) ? null : (float) $this->editStrikePrice;

        DB::transaction(function () use ($productId, $price, $strikePrice, $newStock, $newColdStock, $stockDelta) {
            StoreStock::updateOrCreate(
                [
                    'store_id' => $this->record->id,
                    'product_id' => $productId,
                ],
                [
                    'price' => $price,
                    'strike_price' => $strikePrice,
                    'stock' => $newStock,
                    'cold_stock' => $newColdStock,
                ]
            );

            if ($stockDelta !== 0) {
                StockMovement::create([
                    'product_id' => $productId,
                    'store_id' => $this->record->id,
                    'change_amount' => $stockDelta,
                    'type' => $this->movementType,
                    'reference_id' => $this->movementReason,
                ]);
            }
        });

        // Perbarui state lokal
        $this->allProductsData[$productId]['price'] = $price !== null ? (string) $price : '';
        $this->allProductsData[$productId]['strike_price'] = $strikePrice !== null ? (string) $strikePrice : '';
        $this->allProductsData[$productId]['stock'] = $newStock;
        $this->allProductsData[$productId]['cold_stock'] = $newColdStock;

        // Jika stok diubah menjadi 0, produk otomatis hilang dari tabel aktif sehingga seleksi direset
        if ($newStock <= 0) {
            $this->selectedProductId = null;
            Notification::make()
                ->title('Produk Dinonaktifkan dari Daftar Stok')
                ->body("{$current['product_name']} kini berstok 0 dan disembunyikan dari daftar aktif cabang.")
                ->info()
                ->send();
            return;
        }

        Notification::make()
            ->title('Stok & Harga Cabang Tersimpan')
            ->body("{$current['product_name']} diperbarui (Stok: {$newStock} Pcs).")
            ->success()
            ->send();
    }
}