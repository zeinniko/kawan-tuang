<x-filament-panels::page>
    <div class="space-y-6 font-sans">

        <!-- HEADER CABANG TOKO -->
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm transition-colors">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center space-x-4">
                    <div class="flex-shrink-0 w-12 h-12 rounded-2xl bg-teal-600/10 border border-teal-600/20 flex items-center justify-center text-teal-700 dark:text-teal-400">
                        <x-heroicon-o-building-storefront class="w-6 h-6" />
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="text-xl font-bold tracking-tight text-gray-900 dark:text-white">{{ $record->name }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-teal-500/10 text-teal-700 dark:text-teal-400 border border-teal-500/20">
                                {{ $record->store_code }}
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 flex items-center gap-1.5">
                            <x-heroicon-m-map-pin class="w-3.5 h-3.5 text-gray-400 shrink-0" />
                            {{ $record->address }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <x-filament::button
                        wire:click="loadStocks"
                        color="gray"
                        size="sm"
                        icon="heroicon-m-arrow-path">
                        Refresh Data
                    </x-filament::button>
                </div>
            </div>
        </div>

        <!-- SUMMARY KPI CARDS (HANYA PRODUK BERSTOK DI CABANG) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-slate-500/10 text-slate-600 dark:text-slate-400 flex items-center justify-center shrink-0">
                    <x-heroicon-o-cube class="w-5 h-5" />
                </div>
                <div>
                    <span class="text-[11px] font-medium text-gray-500 dark:text-gray-400 block">Produk Tersedia</span>
                    <span class="text-lg font-extrabold text-gray-900 dark:text-white">{{ number_format($this->stats['total_sku']) }} <span class="text-[11px] font-normal text-gray-400">SKU</span></span>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <x-heroicon-o-tag class="w-5 h-5" />
                </div>
                <div>
                    <span class="text-[11px] font-medium text-gray-500 dark:text-gray-400 block">Harga Cabang</span>
                    <span class="text-lg font-extrabold text-gray-900 dark:text-white">{{ number_format($this->stats['custom_price_count']) }} <span class="text-[11px] font-normal text-gray-400">SKU</span></span>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <x-heroicon-o-archive-box class="w-5 h-5" />
                </div>
                <div>
                    <span class="text-[11px] font-medium text-gray-500 dark:text-gray-400 block">Total Unit Fisik</span>
                    <span class="text-lg font-extrabold text-gray-900 dark:text-white">{{ number_format($this->stats['total_items']) }} <span class="text-[11px] font-normal text-gray-400">Pcs</span></span>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-cyan-500/10 text-cyan-600 dark:text-cyan-400 flex items-center justify-center shrink-0">
                    <x-heroicon-o-sparkles class="w-5 h-5" />
                </div>
                <div>
                    <span class="text-[11px] font-medium text-gray-500 dark:text-gray-400 block">Stok Dingin Ready</span>
                    <span class="text-lg font-extrabold text-gray-900 dark:text-white">{{ number_format($this->stats['total_cold_items']) }} <span class="text-[11px] font-normal text-gray-400">Pcs</span></span>
                </div>
            </div>

            <div class="col-span-2 sm:col-span-1 bg-white dark:bg-gray-900 rounded-2xl border {{ $this->stats['low_stock_count'] > 0 ? 'border-rose-300 dark:border-rose-900/80 bg-rose-50/20' : 'border-gray-200 dark:border-gray-800' }} p-4 shadow-sm flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl {{ $this->stats['low_stock_count'] > 0 ? 'bg-rose-500/20 text-rose-600 dark:text-rose-400' : 'bg-gray-100 dark:bg-gray-800 text-gray-400' }} flex items-center justify-center shrink-0">
                    <x-heroicon-o-exclamation-triangle class="w-5 h-5" />
                </div>
                <div>
                    <span class="text-[11px] font-medium text-gray-500 dark:text-gray-400 block">Stok Menipis (1-5)</span>
                    <span class="text-lg font-extrabold {{ $this->stats['low_stock_count'] > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-900 dark:text-white' }}">{{ number_format($this->stats['low_stock_count']) }} <span class="text-[11px] font-normal text-gray-400">SKU</span></span>
                </div>
            </div>
        </div>

        <!-- MASTER-DETAIL LAYOUT -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- PANEL KIRI (MASTER): DAFTAR PRODUK YANG SUDAH ADA STOK (> 0) + SEARCH TAMBAH PRODUK -->
            <div class="lg:col-span-7 bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col">

                <!-- Search & Autocomplete Tambah Produk -->
                <div class="p-4 border-b border-gray-200 dark:border-gray-800 space-y-3">
                    <div class="relative">
                        <input
                            type="text"
                            wire:model.live.debounce.250ms="search"
                            placeholder="Cari produk di daftar atau ketik nama/SKU produk baru untuk tambah stok..."
                            class="w-full text-xs pl-9 pr-8 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl outline-none focus:ring-2 focus:ring-teal-500 text-gray-900 dark:text-white" />
                        <x-heroicon-m-magnifying-glass class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" />

                        @if(trim($search) !== '')
                            <button
                                type="button"
                                wire:click="$set('search', '')"
                                class="absolute right-2.5 top-2.5 text-gray-400 hover:text-gray-600">
                                <x-heroicon-m-x-mark class="w-4 h-4" />
                            </button>
                        @endif

                        <!-- DROPDOWN BANTUAN TAMBAH PRODUK (UNTUK PRODUK YANG STOKNYA MASIH 0) -->
                        @if(count($this->searchSuggestions) > 0)
                            <div class="absolute left-0 right-0 mt-1.5 bg-white dark:bg-gray-900 border border-teal-200 dark:border-teal-800 rounded-xl shadow-lg z-30 overflow-hidden">
                                <div class="px-3 py-2 bg-teal-50/80 dark:bg-teal-950/50 border-b border-teal-100 dark:border-teal-900 flex items-center justify-between">
                                    <span class="text-[11px] font-bold text-teal-800 dark:text-teal-300 flex items-center gap-1.5">
                                        <x-heroicon-m-plus-circle class="w-4 h-4 text-teal-600" />
                                        Tambahkan Produk ke Stok Cabang (Saat ini 0 stok)
                                    </span>
                                    <span class="text-[10px] text-teal-600 dark:text-teal-400">Klik untuk isi stok</span>
                                </div>
                                <div class="divide-y divide-gray-100 dark:divide-gray-800 max-h-64 overflow-y-auto">
                                    @foreach($this->searchSuggestions as $suggestion)
                                        <button
                                            type="button"
                                            wire:click="selectProduct('{{ $suggestion['product_id'] }}', true)"
                                            class="w-full px-3.5 py-2.5 text-left hover:bg-teal-50/50 dark:hover:bg-teal-950/30 flex items-center justify-between gap-3 transition-colors">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <div class="w-8 h-8 rounded-lg bg-gray-100 dark:bg-gray-800 flex items-center justify-center overflow-hidden shrink-0">
                                                    @if($suggestion['image_url'])
                                                        <img src="{{ $suggestion['image_url'] }}" alt="" class="w-full h-full object-cover" />
                                                    @else
                                                        <x-heroicon-o-cube class="w-4 h-4 text-gray-400" />
                                                    @endif
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="text-xs font-bold text-gray-900 dark:text-white truncate">
                                                        {{ $suggestion['product_name'] }}
                                                    </div>
                                                    <div class="text-[10px] font-mono text-gray-400">
                                                        SKU: {{ $suggestion['sku'] }} • Master: Rp {{ number_format($suggestion['master_price'], 0, ',', '.') }}
                                                    </div>
                                                </div>
                                            </div>
                                            <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-teal-600 text-white shrink-0">
                                                + Tambah Stok
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- Filter Bar -->
                    <div class="flex flex-wrap items-center gap-2">
                        <select wire:model.live="filterStatus" class="text-[11px] bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-2 focus:ring-teal-500">
                            <option value="all">Semua Status Stok</option>
                            <option value="low_stock">Stok Menipis (1-5)</option>
                            <option value="safe">Stok Aman (> 5)</option>
                        </select>

                        <select wire:model.live="filterStorage" class="text-[11px] bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-2 focus:ring-teal-500">
                            <option value="all">Semua Tipe Simpan</option>
                            <option value="cold">Cold Ready</option>
                            <option value="room">Room Temp</option>
                        </select>

                        <select wire:model.live="filterPrice" class="text-[11px] bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-2 focus:ring-teal-500">
                            <option value="all">Semua Sumber Harga</option>
                            <option value="custom">Harga Khusus Cabang</option>
                            <option value="default">Default Master</option>
                        </select>
                    </div>
                </div>

                <!-- Tabel Produk Aktif (Hanya Stock >= 1) -->
                <div class="overflow-x-auto max-h-[68vh] overflow-y-auto rounded-b-2xl">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 text-[11px] text-gray-500 dark:text-gray-400 font-bold uppercase tracking-wider">
                            <tr>
                                <th class="py-3 pl-4 pr-2">Produk</th>
                                <th class="py-3 px-2 text-right">Harga Jual</th>
                                <th class="py-3 px-2 text-right">Stok</th>
                                <th class="py-3 pl-2 pr-4">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/80 text-gray-700 dark:text-gray-300">
                            @forelse($this->activeBranchStocks as $productId => $item)
                                @php
                                    $stockVal = (int) $item['stock'];
                                    $coldVal = (int) $item['cold_stock'];
                                    $hasCustomPrice = $item['price'] !== '' && $item['price'] !== null;
                                    $effectivePrice = $hasCustomPrice ? (float) $item['price'] : (float) $item['master_price'];
                                    $isSelected = $this->selectedProductId === $productId;
                                @endphp
                                <tr
                                    wire:key="active-stock-{{ $productId }}"
                                    wire:click="selectProduct('{{ $productId }}')"
                                    class="cursor-pointer transition-all {{ $isSelected ? 'bg-teal-50/80 dark:bg-teal-950/35 border-l-4 border-l-teal-600' : 'hover:bg-gray-50 dark:hover:bg-gray-800/50 border-l-4 border-l-transparent' }}">
                                    
                                    <!-- Produk -->
                                    <td class="py-3.5 pl-3 pr-2">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-xl bg-gray-100 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 flex items-center justify-center overflow-hidden shrink-0">
                                                @if($item['image_url'])
                                                    <img src="{{ $item['image_url'] }}" alt="{{ $item['product_name'] }}" class="w-full h-full object-cover" />
                                                @else
                                                    <x-heroicon-o-cube class="w-4 h-4 text-gray-400" />
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                <div class="font-bold text-gray-900 dark:text-white truncate">
                                                    {{ $item['product_name'] }}
                                                </div>
                                                <div class="flex items-center gap-1.5 text-[10px] text-gray-400 mt-0.5">
                                                    <span>{{ $item['category_name'] }}</span>
                                                    @if($item['is_cold_ready'])
                                                        <span>•</span>
                                                        <span class="text-cyan-600 dark:text-cyan-400 font-semibold">Cold Ready</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Harga Aktif -->
                                    <td class="py-3.5 px-2 text-right whitespace-nowrap">
                                        <span class="font-bold text-gray-900 dark:text-white">
                                            Rp {{ number_format($effectivePrice, 0, ',', '.') }}
                                        </span>
                                        <span class="block text-[10px] {{ $hasCustomPrice ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'text-gray-400' }}">
                                            {{ $hasCustomPrice ? 'Harga Cabang' : 'Harga Master' }}
                                        </span>
                                    </td>

                                    <!-- Stok -->
                                    <td class="py-3.5 px-2 text-right whitespace-nowrap">
                                        <span class="font-extrabold text-sm {{ $stockVal <= 5 ? 'text-amber-600' : 'text-gray-900 dark:text-white' }}">
                                            {{ $stockVal }}
                                        </span>
                                        @if($item['is_cold_ready'])
                                            <span class="block text-[10px] text-cyan-600 dark:text-cyan-400">
                                                {{ $coldVal }} dingin
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Status -->
                                    <td class="py-3.5 pl-2 pr-4 whitespace-nowrap">
                                        @if($stockVal <= 5)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-900">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                Menipis
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Aman
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-12 text-center">
                                        <div class="max-w-xs mx-auto space-y-2">
                                            <x-heroicon-o-archive-box-x-mark class="w-8 h-8 text-gray-300 dark:text-gray-600 mx-auto" />
                                            <p class="text-xs font-bold text-gray-600 dark:text-gray-300">
                                                Belum ada produk berstok ditampilkan
                                            </p>
                                            <p class="text-[11px] text-gray-400">
                                                Ketik nama produk atau SKU pada kolom pencarian di atas untuk menambahkan stok pertama ke cabang ini.
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- PANEL KANAN (DETAIL): FORM EDIT STOK & HARGA CABANG -->
            <div class="lg:col-span-5 lg:sticky lg:top-6">
                @if($this->selectedProduct)
                    @php
                        $selected = $this->selectedProduct;
                        $isNewToBranch = (int) $selected['stock'] <= 0;
                        $currentStock = (int) $selected['stock'];
                        $stockDiff = (int) $this->editStock - $currentStock;
                    @endphp

                    <div class="space-y-5">
                        <!-- CARD FORM EDIT STOK & HARGA -->
                        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm space-y-5">
                            
                            <!-- Header Produk Terpilih -->
                            <div class="flex items-start justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-800">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-12 h-12 rounded-xl bg-gray-100 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 flex items-center justify-center overflow-hidden shrink-0">
                                        @if($selected['image_url'])
                                            <img src="{{ $selected['image_url'] }}" alt="{{ $selected['product_name'] }}" class="w-full h-full object-cover" />
                                        @else
                                            <x-heroicon-o-cube class="w-6 h-6 text-gray-400" />
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <h3 class="text-base font-extrabold text-gray-900 dark:text-white truncate">
                                                {{ $selected['product_name'] }}
                                            </h3>
                                            @if($isNewToBranch)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-teal-100 text-teal-800 dark:bg-teal-900/60 dark:text-teal-300 shrink-0">
                                                    Baru di Cabang
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-xs font-mono text-gray-500 dark:text-gray-400 mt-0.5">
                                            SKU: {{ $selected['sku'] }} • {{ $selected['is_cold_ready'] ? 'Cold Ready' : 'Room Temp' }}
                                        </p>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    wire:click="clearSelection"
                                    title="Tutup panel"
                                    class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-800">
                                    <x-heroicon-m-x-mark class="w-4 h-4" />
                                </button>
                            </div>

                            <!-- Preview Perubahan Stok -->
                            <div class="grid grid-cols-3 gap-2 bg-gray-50 dark:bg-gray-800/70 p-3 rounded-xl border border-gray-200/70 dark:border-gray-700 text-center">
                                <div>
                                    <span class="text-[10px] font-medium text-gray-400 block">Stok Sebelumnya</span>
                                    <span class="text-lg font-extrabold text-gray-900 dark:text-white">{{ $currentStock }}</span>
                                </div>
                                <div class="border-x border-gray-200 dark:border-gray-700">
                                    <span class="text-[10px] font-medium text-gray-400 block">Selisih</span>
                                    <span class="text-lg font-extrabold {{ $stockDiff > 0 ? 'text-emerald-600' : ($stockDiff < 0 ? 'text-rose-600' : 'text-gray-400') }}">
                                        {{ $stockDiff > 0 ? '+' . $stockDiff : $stockDiff }}
                                    </span>
                                </div>
                                <div>
                                    <span class="text-[10px] font-medium text-gray-400 block">Stok Baru</span>
                                    <span class="text-lg font-extrabold text-teal-700 dark:text-teal-400">{{ (int) $editStock }}</span>
                                </div>
                            </div>

                            <!-- Input Nilai Stok -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                                        Total Stok Fisik (Pcs) <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="number"
                                        min="0"
                                        wire:model.live="editStock"
                                        class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white text-sm p-2.5 font-extrabold outline-none focus:border-teal-600 focus:ring-2 focus:ring-teal-500/20" />
                                    @if($isNewToBranch)
                                        <span class="text-[10px] text-teal-600 dark:text-teal-400 block mt-1">
                                            Minimal 1 agar tampil di daftar cabang.
                                        </span>
                                    @endif
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                                        Stok Dingin / Chiller (Pcs)
                                    </label>
                                    <input
                                        type="number"
                                        min="0"
                                        wire:model.live="editColdStock"
                                        @if(!$selected['is_cold_ready']) disabled @endif
                                        class="w-full rounded-xl border text-sm p-2.5 font-extrabold outline-none {{ $selected['is_cold_ready'] ? ((int) $editColdStock > (int) $editStock ? 'border-rose-500 bg-rose-50 text-rose-600' : 'border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:border-teal-600') : 'border-gray-200 dark:border-gray-800 bg-gray-100 dark:bg-gray-800/40 text-gray-400 cursor-not-allowed' }}" />
                                    @if(!$selected['is_cold_ready'])
                                        <span class="text-[10px] text-gray-400 block mt-1">Produk ini Room Temp.</span>
                                    @elseif((int) $editColdStock > (int) $editStock)
                                        <span class="text-[10px] text-rose-500 font-bold block mt-1">Melebihi total stok!</span>
                                    @endif
                                </div>
                            </div>

                            <!-- Input Harga Jual Cabang -->
                            <div class="pt-2 border-t border-gray-100 dark:border-gray-800">
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="text-xs font-bold text-gray-700 dark:text-gray-300">
                                        Harga Jual Khusus Cabang (Rp)
                                    </label>
                                    @if($editPrice !== '' && $editPrice !== null)
                                        <button
                                            type="button"
                                            wire:click="resetRightFormPrice"
                                            class="text-[11px] font-semibold text-amber-600 hover:underline">
                                            Gunakan Harga Master
                                        </button>
                                    @endif
                                </div>
                                <div class="relative">
                                    <span class="absolute left-3 top-2.5 text-xs font-bold text-gray-400">Rp</span>
                                    <input
                                        type="number"
                                        min="0"
                                        step="100"
                                        wire:model.live="editPrice"
                                        placeholder="Kosongkan untuk pakai harga master (Rp {{ number_format($selected['master_price'], 0, ',', '.') }})"
                                        class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white text-xs pl-9 pr-3 py-2.5 font-bold outline-none focus:border-teal-600 focus:ring-2 focus:ring-teal-500/20" />
                                </div>
                                <div class="flex items-center justify-between text-[11px] text-gray-400 mt-1.5">
                                    <span>Harga Master Produk: <strong class="text-gray-600 dark:text-gray-300">Rp {{ number_format($selected['master_price'], 0, ',', '.') }}</strong></span>
                                    <span class="{{ ($editPrice !== '' && $editPrice !== null) ? 'text-amber-600 font-bold' : '' }}">
                                        {{ ($editPrice !== '' && $editPrice !== null) ? 'Custom Cabang' : 'Pakai Master' }}
                                    </span>
                                </div>
                            </div>

                            <!-- Catatan Mutasi (Opsional saat stok berubah) -->
                            @if($stockDiff !== 0)
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-gray-100 dark:border-gray-800">
                                    <div>
                                        <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">
                                            Jenis Mutasi
                                        </label>
                                        <select
                                            wire:model="movementType"
                                            class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white text-xs p-2 outline-none focus:border-teal-600">
                                            <option value="restock">Restock / Stok Masuk</option>
                                            <option value="adjustment">Adjustment / Opname</option>
                                            <option value="transfer_in">Transfer Masuk</option>
                                            <option value="transfer_out">Transfer Keluar</option>
                                            <option value="damage">Rusak / Pecah</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">
                                            Keterangan / Referensi
                                        </label>
                                        <input
                                            type="text"
                                            wire:model="movementReason"
                                            class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white text-xs p-2 outline-none focus:border-teal-600" />
                                    </div>
                                </div>
                            @endif

                            <!-- Action Buttons -->
                            <div class="pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-2.5">
                                <x-filament::button
                                    type="button"
                                    wire:click="clearSelection"
                                    color="gray"
                                    size="sm">
                                    Batal
                                </x-filament::button>

                                <x-filament::button
                                    type="button"
                                    wire:click="saveSelectedProduct"
                                    color="primary"
                                    size="sm"
                                    icon="heroicon-m-check-badge">
                                    {{ $isNewToBranch ? 'Tambahkan & Simpan Stok' : 'Simpan Perubahan' }}
                                </x-filament::button>
                            </div>
                        </div>

                        <!-- RIWAYAT MUTASI STOK PRODUK INI -->
                        @if($this->selectedProductMovements->isNotEmpty())
                            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm">
                                <h4 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider mb-2.5">
                                    Riwayat Pergerakan Stok
                                </h4>
                                <div class="divide-y divide-gray-100 dark:divide-gray-800 text-[11px]">
                                    @foreach($this->selectedProductMovements as $movement)
                                        <div class="py-2 flex items-center justify-between gap-2">
                                            <div class="min-w-0">
                                                <span class="font-semibold text-gray-700 dark:text-gray-300 capitalize">
                                                    {{ str_replace('_', ' ', $movement->type) }}
                                                </span>
                                                <span class="text-gray-400 block truncate">
                                                    {{ $movement->created_at?->format('d M Y, H:i') }} • {{ $movement->reference_id ?: '-' }}
                                                </span>
                                            </div>
                                            <span class="font-mono font-bold px-2 py-0.5 rounded {{ $movement->change_amount > 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400' : 'bg-rose-50 text-rose-700 dark:bg-rose-950/50 dark:text-rose-400' }}">
                                                {{ $movement->change_amount > 0 ? '+' . $movement->change_amount : $movement->change_amount }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                @else
                    <!-- DEFAULT EMPTY STATE DI LAYAR KANAN -->
                    <div class="bg-white dark:bg-gray-900 rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-800 p-12 text-center shadow-sm">
                        <div class="w-14 h-14 rounded-2xl bg-gray-100 dark:bg-gray-800 text-gray-400 flex items-center justify-center mx-auto mb-4">
                            <x-heroicon-o-cursor-arrow-rays class="w-7 h-7" />
                        </div>
                        <h3 class="text-sm font-extrabold text-gray-900 dark:text-white">
                            Silakan pilih produk di sebelah kiri
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5 max-w-xs mx-auto leading-relaxed">
                            Klik salah satu produk pada tabel untuk mengubah jumlah stok dan harga jual cabang, atau ketik nama produk di kolom pencarian untuk menambahkan produk baru yang belum memiliki stok.
                        </p>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-filament-panels::page>