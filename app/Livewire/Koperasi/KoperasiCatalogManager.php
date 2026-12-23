<?php

namespace App\Livewire\Koperasi;

use App\Exports\KoperasiFinancialReportExport;
use App\Exports\KoperasiProductExport;
use App\Exports\KoperasiProductTemplateExport;
use App\Exports\KoperasiStockMovementExport;
use App\Livewire\Concerns\SendsToast;
use App\Modules\Koperasi\Models\KoperasiCategory;
use App\Modules\Koperasi\Models\KoperasiOrder;
use App\Modules\Koperasi\Models\KoperasiOrderItem;
use App\Modules\Koperasi\Models\KoperasiPayment;
use App\Modules\Koperasi\Models\KoperasiProduct;
use App\Modules\Koperasi\Models\KoperasiSetting;
use App\Modules\Koperasi\Models\KoperasiStockMovement;
use App\Modules\Koperasi\Services\KoperasiImageService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use ZipArchive;

class KoperasiCatalogManager extends Component
{
    use SendsToast, WithFileUploads, WithPagination;

    // Navigasi Tab Utama: 'catalog' | 'categories' | 'bulk_import' | 'settings'
    public string $activeTab = 'catalog';
    public string $viewMode = 'table'; // 'table' | 'grid'

    // Filter Katalog
    public string $search = '';
    public string $categoryFilter = '';
    public string $stockFilter = 'all'; // 'all' | 'available' | 'low' | 'out' | 'inactive'
    public int $perPage = 12;

    // Modal Form Tambah / Edit Kitab (Mendukung hingga 3 Foto + Deskripsi)
    public bool $showProductModal = false;
    public ?string $editingProductId = null;
    public string $sku = '';
    public string $name = '';
    public string $author = '';
    public string $category = 'Fiqih';
    public string $customCategory = '';
    public string $description = '';
    public string $costPrice = '0';
    public string $sellingPrice = '0';
    public string $initialStock = '0';
    public string $minStockAlert = '10';
    public string $unit = 'Eks';
    public bool $isActive = true;

    // 3 Slot Foto Sampul / Halaman Kitab
    public $photoUpload = null;
    public $photoUpload2 = null;
    public $photoUpload3 = null;
    public ?string $existingPhotoPath = null;
    public ?string $existingPhotoPath2 = null;
    public ?string $existingPhotoPath3 = null;

    // Lightbox / Galeri Preview 3 Foto Kitab
    public bool $showGalleryModal = false;
    public string $galleryKitabName = '';
    public string $galleryKitabSku = '';
    public string $galleryKitabDesc = '';
    public array $galleryPhotos = [];
    public int $galleryActiveIndex = 0;

    // Modal Konfirmasi Hapus Kitab
    public bool $showDeleteModal = false;
    public ?string $deletingProductId = null;
    public string $deletingProductName = '';

    // Modal Konfirmasi Ubah Status Tampil Katalog (Cegah Kepencet di HP)
    public bool $showToggleStatusModal = false;
    public string $toggleTargetType = 'product'; // 'product' | 'category'
    public ?string $togglingItemId = null;
    public string $togglingItemName = '';
    public bool $togglingCurrentState = true;

    // -------------------------------------------------------------------------
    // Tab 2: CRUD Master Kategori / Fan Ilmu
    // -------------------------------------------------------------------------
    public bool $showCategoryModal = false;
    public ?string $editingCategoryId = null;
    public string $catName = '';
    public string $catCodePrefix = '';
    public string $catDescription = '';
    public string $catSortOrder = '10';
    public bool $catIsActive = true;

    public bool $showDeleteCategoryModal = false;
    public ?string $deletingCategoryId = null;
    public string $deletingCategoryName = '';

    // -------------------------------------------------------------------------
    // Tab 3: Import & Export Massal (Excel Preview + Batch Foto SKU / ZIP)
    // -------------------------------------------------------------------------
    public $excelImportFile = null;
    public bool $excelPreviewReady = false;
    public array $excelValidRows = [];
    public array $excelInvalidRows = [];

    public array $batchPhotoFiles = [];
    public $batchZipFile = null;
    public array $batchPhotoResults = [];

    // -------------------------------------------------------------------------
    // Tab 4: Pengaturan Koperasi
    // -------------------------------------------------------------------------
    public string $settingKoperasiName = '';
    public string $settingAdminContactName = '';
    public string $settingWhatsappAdmin = '';
    public string $settingPickupLocation = '';
    public string $settingBankName = '';
    public string $settingBankAccountNumber = '';
    public string $settingBankAccountHolder = '';
    public string $settingReceiptFooterNote = '';
    public $qrisUpload = null;
    public ?string $existingQrisPath = null;

    // -------------------------------------------------------------------------
    // Tahap 2: Antrean Cetak, Barang Masuk + Biaya Cetak, Retur Rusak & Kartu Stok
    // -------------------------------------------------------------------------
    public string $printQueueFilter = 'needs_print'; // 'needs_print' | 'out_only' | 'low_only' | 'all_products'
    public array $selectedQueueProductIds = [];
    public string $movementSearch = '';
    public string $movementTypeFilter = 'all'; // 'all' | 'restock_print' | 'restock_buy' | 'adjustment_damage' | 'adjustment_opname' | 'initial' | 'sale'
    public string $movementProductFilter = '';

    // Modal 1: Batch Catat Selesai Cetak / Barang Masuk + Biaya Cetak (Multi-Kitab)
    public bool $showRestockModal = false;
    public string $restockType = 'restock_print'; // 'restock_print' | 'restock_buy'
    public string $restockCostMode = 'total'; // 'total' (Input Total Biaya Cetak per Kitab) | 'unit' (Input Biaya per Eks)
    public string $restockPickerSearch = '';
    public array $restockBatchItems = []; // [productId => ['product_id', 'sku', 'name', 'category', 'unit', 'stock_before', 'qty', 'unit_cost', 'total_cost']]
    public bool $restockUpdateProductCost = true;
    public bool $restockAutoReadyOrders = true;
    public string $restockDate = '';
    public string $restockNotes = '';

    // Modal 2: Batch Koreksi Kitab Rusak / Retur Cetak / Lembar Kerja Stok Opname (Multi-Kitab)
    public bool $showAdjustmentModal = false;
    public string $adjustType = 'adjustment_damage'; // 'adjustment_damage' | 'adjustment_opname'
    public string $adjustPickerSearch = '';
    public string $adjustLoadCategory = '';
    public array $adjustBatchItems = []; // [productId => ['product_id', 'sku', 'name', 'category', 'unit', 'stock_before', 'damage_qty', 'actual_stock', 'note']]
    public string $adjustDate = '';
    public string $adjustNotes = '';

    // -------------------------------------------------------------------------
    // Tahap 4A: Kasir POS, Antrean Pesanan Masuk, Edit Item & Multi-Cicilan
    // -------------------------------------------------------------------------
    public string $posSubTab = 'orders_list'; // 'orders_list' | 'pos_cashier'

    // State Kasir Langsung (POS)
    public string $posSearch = '';
    public string $posCategoryFilter = '';
    public array $posCart = []; // [productId => qty]
    public string $posBuyerType = 'santri_putra'; // 'santri_putra' | 'santri_putri' | 'pengurus' | 'umum'
    public string $posBuyerName = 'Pembeli Langsung';
    public string $posBuyerUnit = '';
    public string $posBuyerPhone = '';
    public string $posOrderStatus = 'completed'; // 'completed' | 'ready_pickup' | 'waiting_print'
    public string $posDiscountAmount = '0';
    public string $posDiscountNote = '';
    public string $posPaymentMode = 'full'; // 'full' | 'partial' | 'unpaid'
    public string $posPayAmount = '0';
    public string $posPaymentMethod = 'cash'; // 'cash' | 'qris' | 'transfer'
    public string $posDueDate = '';
    public string $posNotes = '';
    public ?string $lastPosOrderNo = null;

    // Filter Antrean & Riwayat Pesanan Masuk
    public string $orderSearch = '';
    public string $orderStatusFilter = 'all'; // 'all' | 'active_queue' | 'pending_confirm' | 'waiting_print' | 'ready_pickup' | 'completed' | 'cancelled'
    public string $orderPaymentFilter = 'all'; // 'all' | 'needs_verification' | 'unpaid' | 'partial' | 'paid'
    public string $orderSourceFilter = 'all'; // 'all' | 'online' | 'pos'
    public int $ordersPerPage = 12;

    // Modal Pusat Kendali Pesanan (Edit Item, Diskon Manual, Status Barang & Multi-Cicilan)
    public bool $showOrderManageModal = false;
    public ?string $managingOrderId = null;
    public string $orderModalTab = 'items_status'; // 'items_status' | 'payments'
    public array $editOrderItems = []; // [productId => ['product_id', 'sku', 'name', 'unit', 'unit_price', 'cost_price', 'current_stock', 'old_deducted_qty', 'max_available_for_order', 'qty', 'deficit_qty']]
    public string $orderEditPickerSearch = '';
    public string $editOrderBuyerName = '';
    public string $editOrderBuyerUnit = '';
    public string $editOrderBuyerPhone = '';
    public string $editOrderStatus = 'pending_confirm';
    public string $editOrderDiscountAmount = '0';
    public string $editOrderDiscountNote = '';
    public string $editOrderDueDate = '';
    public string $editOrderNotes = '';

    // Form Catat Pembayaran / Cicilan oleh Admin di dalam Modal Pesanan
    public string $adminPayAmount = '';
    public string $adminPayMethod = 'cash'; // 'cash' | 'qris' | 'transfer'
    public string $adminPayDate = '';
    public string $adminPayNotes = '';

    // Form Koreksi / Edit & Hapus Pembayaran Salah Catat
    public ?string $editingPaymentId = null;
    public string $editPayAmount = '';
    public string $editPayMethod = 'cash'; // 'cash' | 'qris' | 'transfer'
    public string $editPayDate = '';
    public string $editPayNotes = '';
    public string $editPayStatus = 'verified'; // 'verified' | 'pending_verification' | 'rejected'

    public ?string $deletingPaymentId = null;
    public string $deletingPaymentNo = '';
    public float $deletingPaymentAmount = 0;

    // -------------------------------------------------------------------------
    // Tahap 4B: Buku Piutang & Laporan Kas Bersih Koperasi
    // -------------------------------------------------------------------------
    public string $financeSubTab = 'receivables'; // 'receivables' | 'cash_profit'
    public string $reportPreset = 'this_month'; // 'this_month' | 'last_month' | 'this_year' | 'all_time' | 'custom'
    public string $reportDateFrom = '';
    public string $reportDateTo = '';
    public string $receivableSearch = '';
    public string $receivableFilter = 'all_unpaid'; // 'all_unpaid' | 'completed_unpaid' | 'overdue'
    public string $receivableBuyerTypeFilter = 'all'; // 'all' | 'santri_putri' | 'santri_putra' | 'pengurus' | 'umum'
    public int $receivablePerPage = 10;

    protected $queryString = [
        'activeTab'      => ['except' => 'catalog'],
        'search'         => ['except' => ''],
        'categoryFilter' => ['except' => ''],
        'stockFilter'    => ['except' => 'all'],
        'viewMode'       => ['except' => 'table'],
    ];

    public function mount(): void
    {
        if (!$this->canAccessAdminPanel()) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka halaman Manajemen Koperasi Kitab.');
        }

        if (!$this->canAccessTab($this->activeTab)) {
            $this->activeTab = $this->firstAllowedTab();
        }

        if ($this->canManageProducts()) {
            $this->ensureDefaultCategoriesExist();
        }

        if ($this->canManageSettings() || $this->canViewOrders() || $this->canViewFinance()) {
            $this->loadSettings();
        }

        if ($this->canViewFinance()) {
            $this->applyReportPreset('this_month', false);
        }
    }

    protected function ensureDefaultCategoriesExist(): void
    {
        if (KoperasiCategory::count() === 0) {
            $order = 1;
            foreach (KoperasiProduct::defaultCategories() as $catName) {
                KoperasiCategory::firstOrCreate(
                    ['name' => $catName],
                    [
                        'code_prefix' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $catName), 0, 3)),
                        'description' => 'Kategori kitab bahan ajar pondok (' . $catName . ').',
                        'sort_order'  => $order++,
                        'is_active'   => true,
                    ]
                );
            }
        }
    }

    public function canAccessAdminPanel(): bool
    {
        $user = auth()->user();
        return $user && $user->canAny([
            'view-produk',
            'manage-produk',
            'manage-stok',
            'view-penjualan',
            'create-penjualan',
            'manage-supplier',
        ]);
    }

    public function canViewCatalog(): bool
    {
        $user = auth()->user();
        return $user && $user->canAny(['view-produk', 'manage-produk']);
    }

    public function canManageProducts(): bool
    {
        $user = auth()->user();
        return $user && $user->can('manage-produk');
    }

    public function canManageStock(): bool
    {
        $user = auth()->user();
        return $user && $user->can('manage-stok');
    }

    public function canViewOrders(): bool
    {
        $user = auth()->user();
        return $user && $user->canAny(['create-penjualan', 'view-penjualan']);
    }

    public function canManageOrders(): bool
    {
        $user = auth()->user();
        return $user && $user->can('create-penjualan');
    }

    public function canViewFinance(): bool
    {
        $user = auth()->user();
        return $user && $user->can('view-penjualan');
    }

    public function canManageSettings(): bool
    {
        $user = auth()->user();
        return $user && $user->can('manage-supplier');
    }

    public function canViewCostPrice(): bool
    {
        $user = auth()->user();
        return $user && $user->canAny(['manage-produk', 'manage-stok', 'view-penjualan']);
    }

    public function canAccessTab(string $tab): bool
    {
        return match ($tab) {
            'catalog'        => $this->canViewCatalog(),
            'pos_orders'     => $this->canViewOrders(),
            'finance_report' => $this->canViewFinance(),
            'stock_print'    => $this->canManageStock(),
            'categories'     => $this->canViewCatalog(),
            'bulk_import'    => $this->canManageProducts(),
            'settings'       => $this->canManageSettings(),
            default          => false,
        };
    }

    protected function firstAllowedTab(): string
    {
        foreach (['catalog', 'pos_orders', 'finance_report', 'stock_print', 'categories', 'bulk_import', 'settings'] as $tab) {
            if ($this->canAccessTab($tab)) {
                return $tab;
            }
        }

        return 'catalog';
    }

    public function updatingOrderSearch(): void
    {
        $this->resetPage('ordersPage');
    }

    public function updatingOrderStatusFilter(): void
    {
        $this->resetPage('ordersPage');
    }

    public function updatingOrderPaymentFilter(): void
    {
        $this->resetPage('ordersPage');
    }

    public function updatingOrderSourceFilter(): void
    {
        $this->resetPage('ordersPage');
    }

    public function updatingOrdersPerPage(): void
    {
        $this->resetPage('ordersPage');
    }

    public function updatingReceivableSearch(): void
    {
        $this->resetPage('receivablePage');
    }

    public function updatingReceivableFilter(): void
    {
        $this->resetPage('receivablePage');
    }

    public function updatingReceivableBuyerTypeFilter(): void
    {
        $this->resetPage('receivablePage');
    }

    public function updatingReceivablePerPage(): void
    {
        $this->resetPage('receivablePage');
    }

    public function switchFinanceSubTab(string $subTab): void
    {
        $this->financeSubTab = in_array($subTab, ['receivables', 'cash_profit'], true) ? $subTab : 'receivables';
    }

    public function updatingMovementSearch(): void
    {
        $this->resetPage('stockPage');
    }

    public function updatingMovementTypeFilter(): void
    {
        $this->resetPage('stockPage');
    }

    public function updatingMovementProductFilter(): void
    {
        $this->resetPage('stockPage');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStockFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function setStockFilter(string $filter): void
    {
        if (!$this->canViewCatalog()) {
            return;
        }
        $this->activeTab = 'catalog';
        $this->stockFilter = $filter;
        $this->resetPage();
    }

    public function switchTab(string $tab): void
    {
        if (!$this->canAccessTab($tab)) {
            $this->toastError('Anda tidak memiliki hak akses untuk membuka tab tersebut.');
            return;
        }

        $this->activeTab = $tab;
        if ($tab === 'settings') {
            $this->loadSettings();
        }
        if ($tab === 'pos_orders' && $this->posSubTab === 'pos_cashier' && !$this->canManageOrders()) {
            $this->posSubTab = 'orders_list';
        }
    }

    // -------------------------------------------------------------------------
    // Galeri / Lightbox Preview 3 Foto Kitab
    // -------------------------------------------------------------------------

    public function openGalleryModal(string $productId, int $startIndex = 0): void
    {
        $product = KoperasiProduct::findOrFail($productId);
        $photos = $product->all_photos;
        if (empty($photos)) {
            return;
        }

        $this->galleryKitabName = $product->name;
        $this->galleryKitabSku = $product->sku;
        $this->galleryKitabDesc = (string) ($product->description ?? '');
        $this->galleryPhotos = $photos;
        $this->galleryActiveIndex = isset($photos[$startIndex]) ? $startIndex : 0;
        $this->showGalleryModal = true;
    }

    public function setGalleryIndex(int $index): void
    {
        if (isset($this->galleryPhotos[$index])) {
            $this->galleryActiveIndex = $index;
        }
    }

    // -------------------------------------------------------------------------
    // Tab 1: CRUD Katalog Kitab (Mendukung 3 Foto Terkompresi + Deskripsi)
    // -------------------------------------------------------------------------

    public function generateNextSku(): string
    {
        $count = KoperasiProduct::withTrashed()->count() + 1;
        do {
            $candidate = 'KTB-' . str_pad((string) $count, 3, '0', STR_PAD_LEFT);
            $exists = KoperasiProduct::withTrashed()->where('sku', $candidate)->exists();
            $count++;
        } while ($exists);

        return $candidate;
    }

    public function openCreateModal(): void
    {
        if (!$this->canManageProducts()) {
            $this->toastError('Anda tidak memiliki izin untuk menambah katalog kitab.');
            return;
        }

        $this->resetValidation();
        $firstCat = KoperasiCategory::where('is_active', true)->orderBy('sort_order')->value('name') ?: 'Fiqih';

        $this->editingProductId = null;
        $this->sku = $this->generateNextSku();
        $this->name = '';
        $this->author = '';
        $this->category = $firstCat;
        $this->customCategory = '';
        $this->description = '';
        $this->costPrice = '0';
        $this->sellingPrice = '';
        $this->initialStock = '0';
        $this->minStockAlert = '10';
        $this->unit = 'Eks';
        $this->isActive = true;
        $this->photoUpload = null;
        $this->photoUpload2 = null;
        $this->photoUpload3 = null;
        $this->existingPhotoPath = null;
        $this->existingPhotoPath2 = null;
        $this->existingPhotoPath3 = null;
        $this->showProductModal = true;
    }

    public function openEditModal(string $productId): void
    {
        if (!$this->canManageProducts()) {
            $this->toastError('Anda tidak memiliki izin untuk mengubah katalog kitab.');
            return;
        }

        $this->resetValidation();
        $product = KoperasiProduct::findOrFail($productId);

        $this->editingProductId = $product->id;
        $this->sku = $product->sku;
        $this->name = $product->name;
        $this->author = (string) ($product->author ?? '');

        $activeCats = KoperasiCategory::orderBy('sort_order')->pluck('name')->toArray();
        if (in_array($product->category, $activeCats, true)) {
            $this->category = $product->category;
            $this->customCategory = '';
        } else {
            $this->category = '__custom__';
            $this->customCategory = $product->category;
        }

        $this->description = (string) ($product->description ?? '');
        $this->costPrice = (string) ((int) round((float) $product->cost_price));
        $this->sellingPrice = (string) ((int) round((float) $product->selling_price));
        $this->initialStock = (string) $product->stock;
        $this->minStockAlert = (string) $product->min_stock_alert;
        $this->unit = $product->unit ?: 'Eks';
        $this->isActive = (bool) $product->is_active;

        $this->photoUpload = null;
        $this->photoUpload2 = null;
        $this->photoUpload3 = null;
        $this->existingPhotoPath = $product->photo_path;
        $this->existingPhotoPath2 = $product->photo_path_2;
        $this->existingPhotoPath3 = $product->photo_path_3;

        $this->showProductModal = true;
    }

    public function saveProduct(): void
    {
        if (!$this->canManageProducts()) {
            $this->toastError('Anda tidak memiliki izin untuk menyimpan data kitab.');
            return;
        }

        $uniqueSkuRule = 'required|string|max:50|unique:koperasi_products,sku';
        if ($this->editingProductId) {
            $uniqueSkuRule .= ',' . $this->editingProductId . ',id';
        }

        $this->validate([
            'sku'           => $uniqueSkuRule,
            'name'          => 'required|string|max:255',
            'author'        => 'nullable|string|max:255',
            'category'      => 'required|string|max:100',
            'description'   => 'nullable|string|max:2000',
            'costPrice'     => 'required|numeric|min:0',
            'sellingPrice'  => 'required|numeric|min:0',
            'initialStock'  => 'required|integer|min:0',
            'minStockAlert' => 'required|integer|min:0',
            'unit'          => 'required|string|max:30',
            'photoUpload'   => 'nullable|image|max:5120', // Maks 5MB sebelum dikompres
            'photoUpload2'  => 'nullable|image|max:5120',
            'photoUpload3'  => 'nullable|image|max:5120',
        ], [
            'sku.required'          => 'Kode Kitab (SKU) wajib diisi.',
            'sku.unique'            => 'Kode Kitab (SKU) ini sudah dipakai kitab lain.',
            'name.required'         => 'Nama Kitab wajib diisi.',
            'sellingPrice.required' => 'Harga jual wajib diisi.',
            'photoUpload.image'     => 'Foto 1 harus berupa file gambar (JPG/PNG/WebP).',
            'photoUpload2.image'    => 'Foto 2 harus berupa file gambar (JPG/PNG/WebP).',
            'photoUpload3.image'    => 'Foto 3 harus berupa file gambar (JPG/PNG/WebP).',
        ]);

        $finalCategory = $this->category === '__custom__'
            ? trim($this->customCategory ?: 'Kitab Umum & Buku Ajar')
            : $this->category;

        // Pastikan kategori baru otomatis tercatat di Master Fan Ilmu
        KoperasiCategory::firstOrCreate(
            ['name' => $finalCategory],
            [
                'code_prefix' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $finalCategory), 0, 3)),
                'description' => 'Kategori kitab ' . $finalCategory,
                'sort_order'  => KoperasiCategory::count() + 1,
                'is_active'   => true,
            ]
        );

        $cleanSku = strtoupper(trim($this->sku));

        // Kompres & simpan Foto 1, 2, 3 jika ada upload baru
        $photoPath1 = $this->existingPhotoPath;
        if ($this->photoUpload) {
            if ($photoPath1 && Storage::disk('public')->exists($photoPath1)) {
                Storage::disk('public')->delete($photoPath1);
            }
            $res1 = KoperasiImageService::compressAndStore($this->photoUpload, 'koperasi/products', $cleanSku . '-1');
            $photoPath1 = $res1['path'];
        }

        $photoPath2 = $this->existingPhotoPath2;
        if ($this->photoUpload2) {
            if ($photoPath2 && Storage::disk('public')->exists($photoPath2)) {
                Storage::disk('public')->delete($photoPath2);
            }
            $res2 = KoperasiImageService::compressAndStore($this->photoUpload2, 'koperasi/products', $cleanSku . '-2');
            $photoPath2 = $res2['path'];
        }

        $photoPath3 = $this->existingPhotoPath3;
        if ($this->photoUpload3) {
            if ($photoPath3 && Storage::disk('public')->exists($photoPath3)) {
                Storage::disk('public')->delete($photoPath3);
            }
            $res3 = KoperasiImageService::compressAndStore($this->photoUpload3, 'koperasi/products', $cleanSku . '-3');
            $photoPath3 = $res3['path'];
        }

        DB::transaction(function () use ($cleanSku, $finalCategory, $photoPath1, $photoPath2, $photoPath3) {
            if ($this->editingProductId) {
                $product = KoperasiProduct::findOrFail($this->editingProductId);
                $product->update([
                    'sku'             => $cleanSku,
                    'name'            => trim($this->name),
                    'author'          => trim($this->author) ?: null,
                    'category'        => $finalCategory,
                    'description'     => trim($this->description) ?: null,
                    'photo_path'      => $photoPath1,
                    'photo_path_2'    => $photoPath2,
                    'photo_path_3'    => $photoPath3,
                    'cost_price'      => (float) $this->costPrice,
                    'selling_price'   => (float) $this->sellingPrice,
                    'min_stock_alert' => (int) $this->minStockAlert,
                    'unit'            => trim($this->unit) ?: 'Eks',
                    'is_active'       => $this->isActive,
                ]);

                $this->toastSuccess("Data kitab '{$product->name}' berhasil diperbarui.");
            } else {
                $stockQty = (int) $this->initialStock;
                $costVal = (float) $this->costPrice;

                $product = KoperasiProduct::create([
                    'sku'             => $cleanSku,
                    'name'            => trim($this->name),
                    'author'          => trim($this->author) ?: null,
                    'category'        => $finalCategory,
                    'description'     => trim($this->description) ?: null,
                    'photo_path'      => $photoPath1,
                    'photo_path_2'    => $photoPath2,
                    'photo_path_3'    => $photoPath3,
                    'cost_price'      => $costVal,
                    'selling_price'   => (float) $this->sellingPrice,
                    'stock'           => $stockQty,
                    'min_stock_alert' => (int) $this->minStockAlert,
                    'unit'            => trim($this->unit) ?: 'Eks',
                    'is_active'       => $this->isActive,
                ]);

                if ($stockQty > 0) {
                    KoperasiStockMovement::create([
                        'product_id'    => $product->id,
                        'movement_code' => 'INIT-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                        'type'          => 'initial',
                        'quantity'      => $stockQty,
                        'stock_before'  => 0,
                        'stock_after'   => $stockQty,
                        'unit_cost'     => $costVal,
                        'total_cost'    => $stockQty * $costVal,
                        'movement_date' => now()->toDateString(),
                        'notes'         => 'Stok awal pendaftaran katalog kitab baru',
                        'created_by'    => auth()->id(),
                    ]);
                }

                $this->toastSuccess("Kitab '{$product->name}' berhasil ditambahkan ke katalog.");
            }
        });

        $this->showProductModal = false;
        $this->photoUpload = null;
        $this->photoUpload2 = null;
        $this->photoUpload3 = null;
    }

    public function removePhotoSlot(int $slot): void
    {
        if (!$this->canManageProducts()) {
            $this->toastError('Anda tidak memiliki izin untuk menghapus foto kitab.');
            return;
        }

        $col = match ($slot) {
            2 => 'photo_path_2',
            3 => 'photo_path_3',
            default => 'photo_path',
        };

        $existingProp = match ($slot) {
            2 => 'existingPhotoPath2',
            3 => 'existingPhotoPath3',
            default => 'existingPhotoPath',
        };

        $uploadProp = match ($slot) {
            2 => 'photoUpload2',
            3 => 'photoUpload3',
            default => 'photoUpload',
        };

        if ($this->editingProductId && $this->{$existingProp}) {
            $product = KoperasiProduct::find($this->editingProductId);
            if ($product && $product->{$col}) {
                if (Storage::disk('public')->exists($product->{$col})) {
                    Storage::disk('public')->delete($product->{$col});
                }
                $product->update([$col => null]);
            }
        }

        $this->{$existingProp} = null;
        $this->{$uploadProp} = null;
        $this->toastInfo("Foto slot {$slot} telah dihapus.");
    }

    public function confirmToggleActive(string $productId): void
    {
        if (!$this->canManageProducts()) {
            $this->toastError('Anda tidak memiliki izin untuk mengubah status kitab.');
            return;
        }

        $product = KoperasiProduct::findOrFail($productId);
        $this->toggleTargetType = 'product';
        $this->togglingItemId = $product->id;
        $this->togglingItemName = $product->name;
        $this->togglingCurrentState = (bool) $product->is_active;
        $this->showToggleStatusModal = true;
    }

    public function confirmToggleCategoryActive(string $categoryId): void
    {
        if (!$this->canManageProducts()) {
            $this->toastError('Anda tidak memiliki izin untuk mengubah status kategori.');
            return;
        }

        $cat = KoperasiCategory::findOrFail($categoryId);
        $this->toggleTargetType = 'category';
        $this->togglingItemId = $cat->id;
        $this->togglingItemName = $cat->name;
        $this->togglingCurrentState = (bool) $cat->is_active;
        $this->showToggleStatusModal = true;
    }

    public function executeToggleStatus(): void
    {
        if (!$this->canManageProducts() || !$this->togglingItemId) {
            return;
        }

        if ($this->toggleTargetType === 'category') {
            $cat = KoperasiCategory::findOrFail($this->togglingItemId);
            $cat->is_active = !$cat->is_active;
            $cat->save();

            $statusLabel = $cat->is_active ? 'diaktifkan' : 'dinonaktifkan';
            $this->toastSuccess("Kategori Fan Ilmu '{$cat->name}' berhasil {$statusLabel}.");
        } else {
            $product = KoperasiProduct::findOrFail($this->togglingItemId);
            $product->is_active = !$product->is_active;
            $product->save();

            $statusLabel = $product->is_active ? 'ditampilkan di katalog' : 'disembunyikan dari katalog';
            $this->toastSuccess("Kitab '{$product->name}' berhasil {$statusLabel}.");
        }

        $this->showToggleStatusModal = false;
        $this->togglingItemId = null;
        $this->togglingItemName = '';
    }

    public function confirmDeleteProduct(string $productId): void
    {
        if (!$this->canManageProducts()) {
            $this->toastError('Anda tidak memiliki izin untuk menghapus kitab.');
            return;
        }

        $product = KoperasiProduct::findOrFail($productId);
        $this->deletingProductId = $product->id;
        $this->deletingProductName = $product->name;
        $this->showDeleteModal = true;
    }

    public function deleteProduct(): void
    {
        if (!$this->canManageProducts() || !$this->deletingProductId) {
            return;
        }

        $product = KoperasiProduct::findOrFail($this->deletingProductId);
        $name = $product->name;
        $product->delete();

        $this->showDeleteModal = false;
        $this->deletingProductId = null;
        $this->deletingProductName = '';

        $this->toastSuccess("Kitab '{$name}' berhasil dihapus dari katalog aktif.");
    }

    public function seedSampleKitab(): void
    {
        if (!$this->canManageProducts()) {
            $this->toastError('Anda tidak memiliki izin untuk menambah katalog kitab.');
            return;
        }

        $samples = [
            ['name' => 'Safinatun Najah (Kuning / Kosongan)', 'author' => 'Syaikh Salim bin Sumair Al-Hadhrami', 'category' => 'Fiqih', 'cost' => 6000, 'price' => 9000, 'stock' => 45, 'min' => 15, 'desc' => 'Kitab fiqih dasar ibadah cetakan kertas kuning kosongan untuk dimaknai santri kelas 1 Ula.'],
            ['name' => 'Fathul Qorib Al-Mujib (Taqrib)', 'author' => 'Syaikh Ibnu Qosim Al-Ghozzi', 'category' => 'Fiqih', 'cost' => 14000, 'price' => 20000, 'stock' => 8, 'min' => 15, 'desc' => 'Syarah Matan Taqrib fiqih madzhab Syafi\'i, cetakan pondok kertas kuning renggang.'],
            ['name' => 'Matan Al-Jurumiyah & Nadzom Imrithi', 'author' => 'Syaikh Ash-Shonhaji & Syaikh Syarafuddin', 'category' => 'Nahwu & Shorof', 'cost' => 8500, 'price' => 13000, 'stock' => 60, 'min' => 20, 'desc' => 'Gabungan kitab matan Jurumiyah dan nadhom Imrithi ukuran saku untuk hafalan & sorogan.'],
            ['name' => 'Amtsilatut Tashrifiyah (Shorof)', 'author' => 'KH. Muhammad Ma\'shum bin Ali', 'category' => 'Nahwu & Shorof', 'cost' => 9000, 'price' => 14000, 'stock' => 5, 'min' => 15, 'desc' => 'Kitab panduan tashrif istilahi dan lughowi wajib bagi santri baru.'],
            ['name' => 'Nadzom Alfiyah Ibnu Malik (Saku)', 'author' => 'Syaikh Muhammad bin Abdullah bin Malik', 'category' => 'Nahwu & Shorof', 'cost' => 11000, 'price' => 16000, 'stock' => 0, 'min' => 12, 'desc' => 'Kitab 1002 bait nadhom kaidah nahwu shorof tingkat Wustho/Ulya.'],
            ['name' => 'Aqidatul Awam (Terjemah & Matan)', 'author' => 'Sayyid Ahmad Al-Marzuqi', 'category' => 'Tauhid / Aqidah', 'cost' => 5000, 'price' => 8000, 'stock' => 55, 'min' => 15, 'desc' => 'Nadhom tauhid dasar lengkap dengan makna gandul pegon Jawa.'],
            ['name' => 'Tijan Ad-Darori (Syarah Baijuri Tauhid)', 'author' => 'Syaikh Ibrahim Al-Baijuri', 'category' => 'Tauhid / Aqidah', 'cost' => 7000, 'price' => 11000, 'stock' => 10, 'min' => 10, 'desc' => 'Kitab tauhid sifat 20 bahan kajian madrasah diniyah.'],
            ['name' => 'Ta\'limul Muta\'allim Thoriqot Ta\'allum', 'author' => 'Syaikh Burhanuddin Az-Zarnuji', 'category' => 'Akhlak & Tasawuf', 'cost' => 9500, 'price' => 15000, 'stock' => 0, 'min' => 15, 'desc' => 'Kitab pedoman adab dan etika menuntut ilmu di pesantren.'],
            ['name' => 'Washoya Al-Abaa\' lil Abnaa\'', 'author' => 'Syaikh Muhammad Syakir', 'category' => 'Akhlak & Tasawuf', 'cost' => 7000, 'price' => 11000, 'stock' => 30, 'min' => 10, 'desc' => 'Kitab nasihat akhlak guru kepada murid tingkat dasar.'],
            ['name' => 'Arba\'in An-Nawawiyah (Matan Hadits)', 'author' => 'Imam Yahya bin Syaraf An-Nawawi', 'category' => 'Hadits & Ulumul Hadits', 'cost' => 6500, 'price' => 10000, 'stock' => 25, 'min' => 10, 'desc' => 'Kumpulan 42 hadits pokok ajaran Islam ukuran saku.'],
            ['name' => 'Bulughul Maram min Adillatil Ahkam', 'author' => 'Al-Hafidz Ibnu Hajar Al-Asqolani', 'category' => 'Hadits & Ulumul Hadits', 'cost' => 28000, 'price' => 38000, 'stock' => 4, 'min' => 8, 'desc' => 'Kitab hadits hukum lengkap hard cover kertas kuning.'],
            ['name' => 'Tuhfatul Athfal & Jazariyah (Tajwid)', 'author' => 'Syaikh Sulaiman Al-Jamzuri', 'category' => 'Tajwid & Qiroah', 'cost' => 5500, 'price' => 8500, 'stock' => 40, 'min' => 15, 'desc' => 'Nadhom hukum tajwid dasar dan makharijul huruf.'],
        ];

        $added = 0;
        DB::transaction(function () use ($samples, &$added) {
            foreach ($samples as $item) {
                $exists = KoperasiProduct::withTrashed()->where('name', $item['name'])->exists();
                if ($exists) {
                    continue;
                }

                $sku = $this->generateNextSku();
                $product = KoperasiProduct::create([
                    'sku'             => $sku,
                    'name'            => $item['name'],
                    'author'          => $item['author'],
                    'category'        => $item['category'],
                    'description'     => $item['desc'],
                    'cost_price'      => $item['cost'],
                    'selling_price'   => $item['price'],
                    'stock'           => $item['stock'],
                    'min_stock_alert' => $item['min'],
                    'unit'            => 'Eks',
                    'is_active'       => true,
                ]);

                if ($item['stock'] > 0) {
                    KoperasiStockMovement::create([
                        'product_id'    => $product->id,
                        'movement_code' => 'SEED-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                        'type'          => 'initial',
                        'quantity'      => $item['stock'],
                        'stock_before'  => 0,
                        'stock_after'   => $item['stock'],
                        'unit_cost'     => $item['cost'],
                        'total_cost'    => $item['stock'] * $item['cost'],
                        'movement_date' => now()->toDateString(),
                        'notes'         => 'Stok awal contoh katalog kitab',
                        'created_by'    => auth()->id(),
                    ]);
                }

                $added++;
            }
        });

        if ($added > 0) {
            $this->toastSuccess("Berhasil memuat {$added} contoh katalog kitab pondok lengkap dengan deskripsi.");
        } else {
            $this->toastInfo('Contoh kitab sudah pernah dimuat sebelumnya.');
        }
    }

    // -------------------------------------------------------------------------
    // Tab 2: CRUD Master Kategori / Fan Ilmu
    // -------------------------------------------------------------------------

    public function openCreateCategoryModal(): void
    {
        if (!$this->canManageProducts()) {
            $this->toastError('Anda tidak memiliki izin untuk menambah kategori Fan Ilmu.');
            return;
        }

        $this->resetValidation();
        $this->editingCategoryId = null;
        $this->catName = '';
        $this->catCodePrefix = '';
        $this->catDescription = '';
        $this->catSortOrder = (string) (KoperasiCategory::count() + 1);
        $this->catIsActive = true;
        $this->showCategoryModal = true;
    }

    public function openEditCategoryModal(string $categoryId): void
    {
        if (!$this->canManageProducts()) {
            $this->toastError('Anda tidak memiliki izin untuk mengubah kategori Fan Ilmu.');
            return;
        }

        $this->resetValidation();
        $cat = KoperasiCategory::findOrFail($categoryId);
        $this->editingCategoryId = $cat->id;
        $this->catName = $cat->name;
        $this->catCodePrefix = (string) ($cat->code_prefix ?? '');
        $this->catDescription = (string) ($cat->description ?? '');
        $this->catSortOrder = (string) $cat->sort_order;
        $this->catIsActive = (bool) $cat->is_active;
        $this->showCategoryModal = true;
    }

    public function saveCategory(): void
    {
        if (!$this->canManageProducts()) {
            return;
        }

        $uniqueRule = 'required|string|max:100|unique:koperasi_categories,name';
        if ($this->editingCategoryId) {
            $uniqueRule .= ',' . $this->editingCategoryId . ',id';
        }

        $this->validate([
            'catName'        => $uniqueRule,
            'catCodePrefix'  => 'nullable|string|max:20',
            'catDescription' => 'nullable|string|max:255',
            'catSortOrder'   => 'required|integer|min:0',
        ], [
            'catName.required' => 'Nama Fan Ilmu / Kategori wajib diisi.',
            'catName.unique'   => 'Nama Fan Ilmu / Kategori ini sudah terdaftar.',
        ]);

        DB::transaction(function () {
            $cleanName = trim($this->catName);
            $cleanPrefix = strtoupper(trim($this->catCodePrefix)) ?: null;

            if ($this->editingCategoryId) {
                $cat = KoperasiCategory::findOrFail($this->editingCategoryId);
                $oldName = $cat->name;

                $cat->update([
                    'name'        => $cleanName,
                    'code_prefix' => $cleanPrefix,
                    'description' => trim($this->catDescription) ?: null,
                    'sort_order'  => (int) $this->catSortOrder,
                    'is_active'   => $this->catIsActive,
                ]);

                // Sinkronkan nama kategori pada produk kitab yang memakai nama lama
                if ($oldName !== $cleanName) {
                    KoperasiProduct::withTrashed()
                        ->where('category', $oldName)
                        ->update(['category' => $cleanName]);
                }

                $this->toastSuccess("Kategori Fan Ilmu '{$cleanName}' berhasil diperbarui.");
            } else {
                KoperasiCategory::create([
                    'name'        => $cleanName,
                    'code_prefix' => $cleanPrefix,
                    'description' => trim($this->catDescription) ?: null,
                    'sort_order'  => (int) $this->catSortOrder,
                    'is_active'   => $this->catIsActive,
                ]);

                $this->toastSuccess("Kategori Fan Ilmu '{$cleanName}' berhasil ditambahkan.");
            }
        });

        $this->showCategoryModal = false;
    }

    public function toggleCategoryActive(string $categoryId): void
    {
        if (!$this->canManageProducts()) {
            return;
        }

        $cat = KoperasiCategory::findOrFail($categoryId);
        $cat->is_active = !$cat->is_active;
        $cat->save();

        $this->toastSuccess("Status kategori '{$cat->name}' berhasil diperbarui.");
    }

    public function confirmDeleteCategory(string $categoryId): void
    {
        if (!$this->canManageProducts()) {
            return;
        }

        $cat = KoperasiCategory::findOrFail($categoryId);
        $this->deletingCategoryId = $cat->id;
        $this->deletingCategoryName = $cat->name;
        $this->showDeleteCategoryModal = true;
    }

    public function deleteCategory(): void
    {
        if (!$this->canManageProducts() || !$this->deletingCategoryId) {
            return;
        }

        $cat = KoperasiCategory::findOrFail($this->deletingCategoryId);
        $usedCount = KoperasiProduct::where('category', $cat->name)->count();

        if ($usedCount > 0) {
            $this->toastError("Kategori '{$cat->name}' tidak dapat dihapus karena masih digunakan oleh {$usedCount} kitab. Ubah kategori kitab tersebut atau nonaktifkan saja kategori ini.");
            $this->showDeleteCategoryModal = false;
            return;
        }

        $name = $cat->name;
        $cat->delete();

        $this->showDeleteCategoryModal = false;
        $this->deletingCategoryId = null;
        $this->deletingCategoryName = '';

        $this->toastSuccess("Kategori Fan Ilmu '{$name}' berhasil dihapus.");
    }

    // -------------------------------------------------------------------------
    // Tab 3A: Export & Import Excel Katalog Kitab (Wajib Preview)
    // -------------------------------------------------------------------------

    public function downloadExcelTemplate()
    {
        if (!$this->canManageProducts()) {
            $this->toastError('Anda tidak memiliki izin untuk mengunduh template import katalog.');
            return null;
        }

        return Excel::download(
            new KoperasiProductTemplateExport(),
            'Template_Import_Katalog_Kitab_Koperasi.xlsx'
        );
    }

    public function exportCatalogExcel()
    {
        if (!$this->canManageProducts()) {
            $this->toastError('Anda tidak memiliki izin untuk mengekspor data katalog kitab.');
            return null;
        }

        $filename = 'Katalog_Kitab_Koperasi_' . now()->format('Y-m-d_Hi') . '.xlsx';
        return Excel::download(new KoperasiProductExport(), $filename);
    }

    public function updatedExcelImportFile(): void
    {
        $this->previewExcelImport();
    }

    public function previewExcelImport(): void
    {
        if (!$this->canManageProducts()) {
            $this->toastError('Anda tidak memiliki izin untuk mengimpor katalog kitab.');
            return;
        }

        $this->validate([
            'excelImportFile' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ], [
            'excelImportFile.required' => 'Pilih file Excel (.xlsx / .xls / .csv) terlebih dahulu.',
            'excelImportFile.mimes'    => 'Format file harus berupa Excel (.xlsx, .xls) atau .csv.',
        ]);

        try {
            $realPath = $this->excelImportFile->getRealPath();
            $spreadsheet = IOFactory::load($realPath);
            $sheet = $spreadsheet->getSheet(0);
            $rows = $sheet->toArray(null, true, true, false);

            $validRows = [];
            $invalidRows = [];
            $seenSkusInFile = [];

            $existingSkus = KoperasiProduct::withTrashed()
                ->pluck('id', 'sku')
                ->mapWithKeys(fn($id, $sku) => [strtoupper($sku) => $id])
                ->toArray();

            foreach ($rows as $idx => $row) {
                if ($idx === 0) {
                    continue; // Lewati baris header
                }

                $rowNum = $idx + 1;
                $sku = strtoupper(trim((string) ($row[0] ?? '')));
                $name = trim((string) ($row[1] ?? ''));
                $author = trim((string) ($row[2] ?? ''));
                $category = trim((string) ($row[3] ?? ''));
                $costRaw = preg_replace('/[^0-9.]/', '', (string) ($row[4] ?? '0'));
                $priceRaw = preg_replace('/[^0-9.]/', '', (string) ($row[5] ?? ''));
                $stockRaw = preg_replace('/[^0-9\-]/', '', (string) ($row[6] ?? '0'));
                $minAlertRaw = preg_replace('/[^0-9]/', '', (string) ($row[7] ?? '10'));
                $unit = trim((string) ($row[8] ?? 'Eks')) ?: 'Eks';
                $description = trim((string) ($row[9] ?? ''));
                $activeRaw = strtoupper(trim((string) ($row[10] ?? 'YA')));

                // Lewati baris yang benar-benar kosong
                if ($sku === '' && $name === '' && $priceRaw === '') {
                    continue;
                }

                $errors = [];
                if ($sku === '') {
                    $errors[] = 'Kode SKU kosong';
                } elseif (isset($seenSkusInFile[$sku])) {
                    $errors[] = "Kode SKU '{$sku}' ganda di dalam file Excel (baris {$seenSkusInFile[$sku]})";
                } else {
                    $seenSkusInFile[$sku] = $rowNum;
                }

                if ($name === '') {
                    $errors[] = 'Nama Kitab wajib diisi';
                }

                if ($category === '') {
                    $category = 'Kitab Umum & Buku Ajar';
                }

                if ($priceRaw === '' || !is_numeric($priceRaw) || (float) $priceRaw < 0) {
                    $errors[] = 'Harga Jual tidak valid';
                }

                $costPrice = is_numeric($costRaw) ? (float) $costRaw : 0.0;
                $sellingPrice = is_numeric($priceRaw) ? (float) $priceRaw : 0.0;
                $stock = is_numeric($stockRaw) ? max(0, (int) $stockRaw) : 0;
                $minAlert = ($minAlertRaw !== '' && is_numeric($minAlertRaw)) ? max(0, (int) $minAlertRaw) : 10;
                $isActive = !in_array($activeRaw, ['TIDAK', 'NO', '0', 'NONAKTIF', 'FALSE'], true);

                $isUpdate = isset($existingSkus[$sku]);

                if (!empty($errors)) {
                    $invalidRows[] = [
                        'row'    => $rowNum,
                        'sku'    => $sku ?: '(Tanpa SKU)',
                        'name'   => $name ?: '(Tanpa Nama)',
                        'errors' => $errors,
                    ];
                } else {
                    $validRows[] = [
                        'row'             => $rowNum,
                        'sku'             => $sku,
                        'name'            => $name,
                        'author'          => $author ?: null,
                        'category'        => $category,
                        'cost_price'      => $costPrice,
                        'selling_price'   => $sellingPrice,
                        'stock'           => $stock,
                        'min_stock_alert' => $minAlert,
                        'unit'            => $unit,
                        'description'     => $description ?: null,
                        'is_active'       => $isActive,
                        'mode'            => $isUpdate ? 'UPDATE' : 'BARU',
                    ];
                }
            }

            $this->excelValidRows = $validRows;
            $this->excelInvalidRows = $invalidRows;
            $this->excelPreviewReady = true;

            if (count($validRows) > 0) {
                $this->toastInfo('Pratinjau (Preview) Excel berhasil dimuat. Silakan periksa tabel di bawah sebelum klik Simpan ke Database.');
            } else {
                $this->toastError('Tidak ada baris data kitab yang valid untuk diimpor.');
            }
        } catch (\Throwable $e) {
            $this->toastError('Gagal membaca file Excel: ' . $e->getMessage());
        }
    }

    public function cancelExcelPreview(): void
    {
        $this->excelImportFile = null;
        $this->excelPreviewReady = false;
        $this->excelValidRows = [];
        $this->excelInvalidRows = [];
    }

    public function confirmExcelImport(): void
    {
        if (!$this->canManageProducts() || empty($this->excelValidRows)) {
            $this->toastError('Tidak ada data valid untuk disimpan.');
            return;
        }

        $createdCount = 0;
        $updatedCount = 0;

        DB::transaction(function () use (&$createdCount, &$updatedCount) {
            foreach ($this->excelValidRows as $item) {
                // Pastikan kategori tercatat di Master Fan Ilmu
                KoperasiCategory::firstOrCreate(
                    ['name' => $item['category']],
                    [
                        'code_prefix' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $item['category']), 0, 3)),
                        'description' => 'Kategori hasil import Excel (' . $item['category'] . ')',
                        'sort_order'  => KoperasiCategory::count() + 1,
                        'is_active'   => true,
                    ]
                );

                $existing = KoperasiProduct::withTrashed()->where('sku', $item['sku'])->first();

                if ($existing) {
                    if ($existing->trashed()) {
                        $existing->restore();
                    }

                    $oldStock = (int) $existing->stock;
                    $newStock = (int) $item['stock'];

                    $existing->update([
                        'name'            => $item['name'],
                        'author'          => $item['author'],
                        'category'        => $item['category'],
                        'cost_price'      => $item['cost_price'],
                        'selling_price'   => $item['selling_price'],
                        'stock'           => $newStock,
                        'min_stock_alert' => $item['min_stock_alert'],
                        'unit'            => $item['unit'],
                        'description'     => $item['description'],
                        'is_active'       => $item['is_active'],
                    ]);

                    if ($newStock !== $oldStock) {
                        KoperasiStockMovement::create([
                            'product_id'    => $existing->id,
                            'movement_code' => 'IMP-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                            'type'          => 'adjustment_opname',
                            'quantity'      => $newStock - $oldStock,
                            'stock_before'  => $oldStock,
                            'stock_after'   => $newStock,
                            'unit_cost'     => $item['cost_price'],
                            'total_cost'    => 0,
                            'movement_date' => now()->toDateString(),
                            'notes'         => 'Sinkronisasi stok via Import Excel Massal',
                            'created_by'    => auth()->id(),
                        ]);
                    }

                    $updatedCount++;
                } else {
                    $product = KoperasiProduct::create([
                        'sku'             => $item['sku'],
                        'name'            => $item['name'],
                        'author'          => $item['author'],
                        'category'        => $item['category'],
                        'cost_price'      => $item['cost_price'],
                        'selling_price'   => $item['selling_price'],
                        'stock'           => $item['stock'],
                        'min_stock_alert' => $item['min_stock_alert'],
                        'unit'            => $item['unit'],
                        'description'     => $item['description'],
                        'is_active'       => $item['is_active'],
                    ]);

                    if ($item['stock'] > 0) {
                        KoperasiStockMovement::create([
                            'product_id'    => $product->id,
                            'movement_code' => 'INIT-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                            'type'          => 'initial',
                            'quantity'      => $item['stock'],
                            'stock_before'  => 0,
                            'stock_after'   => $item['stock'],
                            'unit_cost'     => $item['cost_price'],
                            'total_cost'    => $item['stock'] * $item['cost_price'],
                            'movement_date' => now()->toDateString(),
                            'notes'         => 'Stok awal via Import Excel Massal',
                            'created_by'    => auth()->id(),
                        ]);
                    }

                    $createdCount++;
                }
            }
        });

        $this->cancelExcelPreview();
        $this->toastSuccess("Import Excel selesai! {$createdCount} kitab baru ditambahkan dan {$updatedCount} kitab diperbarui.");
    }

    // -------------------------------------------------------------------------
    // Tab 3B: Batch Upload Foto Kitab berdasarkan Kode SKU (Multi-File / ZIP)
    // -------------------------------------------------------------------------

    public function processBatchPhotoFiles(): void
    {
        if (!$this->canManageProducts()) {
            $this->toastError('Anda tidak memiliki izin untuk mengunggah foto kitab.');
            return;
        }

        $this->validate([
            'batchPhotoFiles'   => 'required|array|min:1',
            'batchPhotoFiles.*' => 'image|max:8192',
        ], [
            'batchPhotoFiles.required' => 'Pilih minimal 1 file foto kitab yang dinamai sesuai SKU.',
            'batchPhotoFiles.*.image'  => 'Seluruh file harus berupa gambar (JPG, PNG, WebP).',
        ]);

        $skuMap = KoperasiProduct::query()
            ->get()
            ->keyBy(fn(KoperasiProduct $p) => strtoupper($p->sku))
            ->all();

        $results = [];
        $matchedCount = 0;

        foreach ($this->batchPhotoFiles as $uploadedFile) {
            $origName = $uploadedFile->getClientOriginalName();
            $match = KoperasiImageService::matchSkuAndSlot($origName, $skuMap);

            if (!$match) {
                $results[] = [
                    'filename'      => $origName,
                    'status'        => 'unmatched',
                    'sku'           => '-',
                    'product_name'  => 'Tidak cocok dengan SKU kitab manapun',
                    'slot'          => '-',
                    'original_kb'   => round($uploadedFile->getSize() / 1024, 1),
                    'compressed_kb' => 0,
                    'saved_percent' => 0,
                ];
                continue;
            }

            /** @var KoperasiProduct $product */
            $product = $skuMap[$match['sku']];
            $slot = $match['slot'];
            $col = match ($slot) {
                2 => 'photo_path_2',
                3 => 'photo_path_3',
                default => 'photo_path',
            };

            if ($product->{$col} && Storage::disk('public')->exists($product->{$col})) {
                Storage::disk('public')->delete($product->{$col});
            }

            $comp = KoperasiImageService::compressAndStore(
                $uploadedFile,
                'koperasi/products',
                $product->sku . '-' . $slot
            );

            $product->update([$col => $comp['path']]);
            $matchedCount++;

            $results[] = [
                'filename'      => $origName,
                'status'        => 'matched',
                'sku'           => $product->sku,
                'product_name'  => $product->name,
                'slot'          => 'Foto ' . $slot,
                'original_kb'   => $comp['original_kb'],
                'compressed_kb' => $comp['compressed_kb'],
                'saved_percent' => $comp['saved_percent'],
            ];
        }

        $this->batchPhotoFiles = [];
        $this->batchPhotoResults = $results;

        if ($matchedCount > 0) {
            $this->toastSuccess("Berhasil memproses & mengompres {$matchedCount} foto kitab sesuai Kode SKU!");
        } else {
            $this->toastError('Tidak ada nama file foto yang cocok dengan Kode SKU kitab di katalog.');
        }
    }

    public function processBatchZipFile(): void
    {
        if (!$this->canManageProducts()) {
            $this->toastError('Anda tidak memiliki izin untuk mengunggah ZIP foto kitab.');
            return;
        }

        $this->validate([
            'batchZipFile' => 'required|file|mimes:zip|max:51200', // Maks 50MB ZIP
        ], [
            'batchZipFile.required' => 'Pilih file arsip .ZIP terlebih dahulu.',
            'batchZipFile.mimes'    => 'File harus berformat .ZIP.',
        ]);

        if (!class_exists(ZipArchive::class)) {
            $this->toastError('Ekstensi ZipArchive belum aktif di server ini. Silakan gunakan fitur Pilih Banyak File Gambar sekaligus.');
            return;
        }

        $skuMap = KoperasiProduct::query()
            ->get()
            ->keyBy(fn(KoperasiProduct $p) => strtoupper($p->sku))
            ->all();

        $tempDir = storage_path('app/temp_koperasi_zip_' . Str::random(8));
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $results = [];
        $matchedCount = 0;
        $failedCount = 0;

        try {
            $zip = new ZipArchive();
            if ($zip->open($this->batchZipFile->getRealPath()) === true) {
                $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];

                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entryName = $zip->getNameIndex($i);
                    if (!$entryName || str_ends_with($entryName, '/') || str_contains($entryName, '__MACOSX')) {
                        continue;
                    }

                    $baseName = basename($entryName);
                    $ext = strtolower(pathinfo($baseName, PATHINFO_EXTENSION));
                    if (!in_array($ext, $allowedExts, true)) {
                        continue;
                    }

                    $extractedPath = $tempDir . DIRECTORY_SEPARATOR . $i . '_' . $baseName;
                    $stream = $zip->getStream($entryName);
                    if (!$stream) {
                        continue;
                    }
                    file_put_contents($extractedPath, stream_get_contents($stream));
                    fclose($stream);

                    $match = KoperasiImageService::matchSkuAndSlot($baseName, $skuMap);
                    if (!$match) {
                        $results[] = [
                            'filename'      => $baseName,
                            'status'        => 'unmatched',
                            'sku'           => '-',
                            'product_name'  => 'Tidak cocok dengan SKU kitab manapun',
                            'slot'          => '-',
                            'original_kb'   => round(filesize($extractedPath) / 1024, 1),
                            'compressed_kb' => 0,
                            'saved_percent' => 0,
                        ];
                        @unlink($extractedPath);
                        continue;
                    }

                    /** @var KoperasiProduct $product */
                    $product = $skuMap[$match['sku']];
                    $slot = $match['slot'];
                    $col = match ($slot) {
                        2 => 'photo_path_2',
                        3 => 'photo_path_3',
                        default => 'photo_path',
                    };

                    try {
                        $comp = KoperasiImageService::compressAndStore(
                            $extractedPath,
                            'koperasi/products',
                            $product->sku . '-' . $slot
                        );

                        $previousPath = $product->{$col};
                        $product->update([$col => $comp['path']]);

                        if ($previousPath && $previousPath !== $comp['path'] && Storage::disk('public')->exists($previousPath)) {
                            Storage::disk('public')->delete($previousPath);
                        }
                    } catch (\Throwable) {
                        $failedCount++;
                        $results[] = [
                            'filename'      => $baseName,
                            'status'        => 'failed',
                            'sku'           => $product->sku,
                            'product_name'  => $product->name,
                            'slot'          => 'Foto ' . $slot,
                            'original_kb'   => round(filesize($extractedPath) / 1024, 1),
                            'compressed_kb' => 0,
                            'saved_percent' => 0,
                        ];
                        @unlink($extractedPath);
                        continue;
                    }

                    $matchedCount++;

                    $results[] = [
                        'filename'      => $baseName,
                        'status'        => 'matched',
                        'sku'           => $product->sku,
                        'product_name'  => $product->name,
                        'slot'          => 'Foto ' . $slot,
                        'original_kb'   => $comp['original_kb'],
                        'compressed_kb' => $comp['compressed_kb'],
                        'saved_percent' => $comp['saved_percent'],
                    ];

                    @unlink($extractedPath);
                }

                $zip->close();
            }
        } finally {
            @rmdir($tempDir);
        }

        $this->batchZipFile = null;
        $this->batchPhotoResults = $results;

        if ($failedCount > 0) {
            $this->toastError("{$matchedCount} foto terpasang, {$failedCount} gagal disimpan. Periksa izin tulis dan konfigurasi disk public pada server.");
        } elseif ($matchedCount > 0) {
            $this->toastSuccess("Ekstraksi & Kompresi ZIP selesai! {$matchedCount} foto kitab berhasil dipasang sesuai SKU.");
        } else {
            $this->toastError('Tidak ditemukan file gambar di dalam ZIP yang cocok dengan Kode SKU kitab.');
        }
    }

    // -------------------------------------------------------------------------
    // Tab 4: Pengaturan Koperasi (QRIS, Rekening, WA Admin)
    // -------------------------------------------------------------------------

    public function loadSettings(): void
    {
        $settings = KoperasiSetting::getAllSettings();
        $this->settingKoperasiName = (string) ($settings['koperasi_name'] ?? '');
        $this->settingAdminContactName = (string) ($settings['admin_contact_name'] ?? '');
        $this->settingWhatsappAdmin = (string) ($settings['whatsapp_admin'] ?? '');
        $this->settingPickupLocation = (string) ($settings['pickup_location'] ?? '');
        $this->settingBankName = (string) ($settings['bank_name'] ?? '');
        $this->settingBankAccountNumber = (string) ($settings['bank_account_number'] ?? '');
        $this->settingBankAccountHolder = (string) ($settings['bank_account_holder'] ?? '');
        $this->settingReceiptFooterNote = (string) ($settings['receipt_footer_note'] ?? '');
        $this->existingQrisPath = $settings['qris_image_path'] ?? null;
        $this->qrisUpload = null;
    }

    public function saveSettings(): void
    {
        if (!$this->canManageSettings()) {
            $this->toastError('Anda tidak memiliki izin untuk mengubah pengaturan koperasi.');
            return;
        }

        $this->validate([
            'settingKoperasiName'      => 'required|string|max:150',
            'settingAdminContactName'  => 'required|string|max:100',
            'settingWhatsappAdmin'     => 'required|string|max:30',
            'settingPickupLocation'    => 'nullable|string|max:200',
            'settingBankName'          => 'nullable|string|max:100',
            'settingBankAccountNumber' => 'nullable|string|max:60',
            'settingBankAccountHolder' => 'nullable|string|max:120',
            'settingReceiptFooterNote' => 'nullable|string|max:255',
            'qrisUpload'               => 'nullable|image|max:4096',
        ], [
            'settingKoperasiName.required'  => 'Nama unit koperasi wajib diisi.',
            'settingWhatsappAdmin.required' => 'Nomor WhatsApp Admin Koperasi wajib diisi.',
            'qrisUpload.image'              => 'File QRIS harus berupa gambar (JPG/PNG/WebP).',
        ]);

        $wa = preg_replace('/[^0-9]/', '', $this->settingWhatsappAdmin);
        if (str_starts_with($wa, '0')) {
            $wa = '62' . substr($wa, 1);
        }

        $qrisPath = $this->existingQrisPath;
        if ($this->qrisUpload) {
            if ($qrisPath && Storage::disk('public')->exists($qrisPath)) {
                Storage::disk('public')->delete($qrisPath);
            }
            $comp = KoperasiImageService::compressAndStore($this->qrisUpload, 'koperasi/qris', 'qris-koperasi', 1200, 85);
            $qrisPath = $comp['path'];
        }

        KoperasiSetting::setValue('koperasi_name', trim($this->settingKoperasiName));
        KoperasiSetting::setValue('admin_contact_name', trim($this->settingAdminContactName));
        KoperasiSetting::setValue('whatsapp_admin', $wa);
        KoperasiSetting::setValue('pickup_location', trim($this->settingPickupLocation));
        KoperasiSetting::setValue('bank_name', trim($this->settingBankName));
        KoperasiSetting::setValue('bank_account_number', trim($this->settingBankAccountNumber));
        KoperasiSetting::setValue('bank_account_holder', trim($this->settingBankAccountHolder));
        KoperasiSetting::setValue('receipt_footer_note', trim($this->settingReceiptFooterNote));
        KoperasiSetting::setValue('qris_image_path', $qrisPath);

        $this->settingWhatsappAdmin = $wa;
        $this->existingQrisPath = $qrisPath;
        $this->qrisUpload = null;

        $this->toastSuccess('Pengaturan Koperasi & Metode Pembayaran (QRIS/Rekening/WA) berhasil disimpan.');
    }

    public function removeQrisImage(): void
    {
        if (!$this->canManageSettings()) {
            $this->toastError('Anda tidak memiliki izin untuk menghapus gambar QRIS koperasi.');
            return;
        }

        if ($this->existingQrisPath && Storage::disk('public')->exists($this->existingQrisPath)) {
            Storage::disk('public')->delete($this->existingQrisPath);
        }

        KoperasiSetting::setValue('qris_image_path', null);
        $this->existingQrisPath = null;
        $this->qrisUpload = null;

        $this->toastInfo('Gambar QRIS Koperasi telah dihapus.');
    }

    // -------------------------------------------------------------------------
    // Tahap 2: Manajemen Antrean Cetak (Multi-Kitab Batch), Biaya Cetak, Retur Rusak & Opname Massal
    // -------------------------------------------------------------------------

    public function toggleQueueSelection(string $productId): void
    {
        if (in_array($productId, $this->selectedQueueProductIds, true)) {
            $this->selectedQueueProductIds = array_values(array_diff($this->selectedQueueProductIds, [$productId]));
        } else {
            $this->selectedQueueProductIds[] = $productId;
        }
    }

    public function selectAllVisibleQueue(array $visibleIds): void
    {
        $allSelected = !empty($visibleIds) && count(array_intersect($visibleIds, $this->selectedQueueProductIds)) === count($visibleIds);
        if ($allSelected) {
            $this->selectedQueueProductIds = array_values(array_diff($this->selectedQueueProductIds, $visibleIds));
        } else {
            $this->selectedQueueProductIds = array_values(array_unique(array_merge($this->selectedQueueProductIds, $visibleIds)));
        }
    }

    public function clearQueueSelection(): void
    {
        $this->selectedQueueProductIds = [];
    }

    protected function buildRestockBatchRow(KoperasiProduct $product): array
    {
        $pendingDeficit = (int) KoperasiOrderItem::query()
            ->where('product_id', $product->id)
            ->whereHas('order', fn($q) => $q->whereIn('order_status', ['pending_confirm', 'waiting_print']))
            ->sum('deficit_qty');

        $targetSafeStock = max(15, ((int) $product->min_stock_alert) * 2);
        $shortfallToSafe = max(10, $targetSafeStock - max(0, (int) $product->stock));
        $recommendedQty = $shortfallToSafe + $pendingDeficit;
        $unitCost = (int) round((float) $product->cost_price);

        return [
            'product_id'   => $product->id,
            'sku'          => $product->sku,
            'name'         => $product->name,
            'category'     => $product->category,
            'unit'         => $product->unit ?: 'Eks',
            'stock_before' => (int) $product->stock,
            'qty'          => $recommendedQty,
            'unit_cost'    => $unitCost,
            'total_cost'   => $recommendedQty * $unitCost,
        ];
    }

    protected function buildAdjustBatchRow(KoperasiProduct $product): array
    {
        return [
            'product_id'   => $product->id,
            'sku'          => $product->sku,
            'name'         => $product->name,
            'category'     => $product->category,
            'unit'         => $product->unit ?: 'Eks',
            'stock_before' => (int) $product->stock,
            'damage_qty'   => 1,
            'actual_stock' => (int) $product->stock,
            'note'         => '',
        ];
    }

    public function openRestockModal(?string $productId = null): void
    {
        if (!$this->canManageStock()) {
            $this->toastError('Anda tidak memiliki izin untuk mencatat mutasi cetak/stok kitab.');
            return;
        }

        $this->resetValidation();
        $this->restockType = 'restock_print';
        $this->restockCostMode = 'total';
        $this->restockDate = now()->toDateString();
        $this->restockNotes = '';
        $this->restockPickerSearch = '';
        $this->restockUpdateProductCost = true;
        $this->restockAutoReadyOrders = true;
        $this->restockBatchItems = [];

        if ($productId) {
            $product = KoperasiProduct::find($productId);
            if ($product) {
                $this->restockBatchItems[$product->id] = $this->buildRestockBatchRow($product);
            }
        } elseif (!empty($this->selectedQueueProductIds)) {
            $products = KoperasiProduct::whereIn('id', $this->selectedQueueProductIds)->orderBy('name')->get();
            foreach ($products as $p) {
                $this->restockBatchItems[$p->id] = $this->buildRestockBatchRow($p);
            }
        } else {
            // Default: muat kitab pertama yang butuh cetak jika ada
            $firstNeed = KoperasiProduct::where('is_active', true)
                ->whereColumn('stock', '<=', 'min_stock_alert')
                ->orderBy('stock')
                ->first();
            if ($firstNeed) {
                $this->restockBatchItems[$firstNeed->id] = $this->buildRestockBatchRow($firstNeed);
            }
        }

        $this->showRestockModal = true;
    }

    public function openBatchRestockFromQueue(): void
    {
        if (empty($this->selectedQueueProductIds)) {
            $this->toastInfo('Centang minimal 1 kitab pada tabel Antrean Cetak terlebih dahulu.');
            return;
        }
        $this->openRestockModal(null);
    }

    public function addProductToRestockBatch(string $productId): void
    {
        if (!$productId) {
            return;
        }
        if (isset($this->restockBatchItems[$productId])) {
            $this->toastInfo('Kitab tersebut sudah ada di dalam daftar cetak.');
            $this->restockPickerSearch = '';
            return;
        }

        $product = KoperasiProduct::find($productId);
        if ($product) {
            $this->restockBatchItems[$product->id] = $this->buildRestockBatchRow($product);
            $this->restockPickerSearch = '';
        }
    }

    public function addAllNeedsPrintToRestockBatch(): void
    {
        $products = KoperasiProduct::where('is_active', true)
            ->whereColumn('stock', '<=', 'min_stock_alert')
            ->orderBy('stock')
            ->orderBy('name')
            ->get();

        $added = 0;
        foreach ($products as $p) {
            if (!isset($this->restockBatchItems[$p->id])) {
                $this->restockBatchItems[$p->id] = $this->buildRestockBatchRow($p);
                $added++;
            }
        }

        if ($added > 0) {
            $this->toastInfo("Menambahkan {$added} kitab yang stoknya habis/menipis ke daftar cetak.");
        } else {
            $this->toastInfo('Seluruh kitab yang stoknya habis/menipis sudah ada di daftar.');
        }
    }

    public function removeRestockBatchItem(string $productId): void
    {
        unset($this->restockBatchItems[$productId]);
    }

    public function updatedRestockBatchItems($value, $key): void
    {
        // Format $key: "{productId}.{field}"
        $parts = explode('.', (string) $key);
        if (count($parts) !== 2) {
            return;
        }

        [$prodId, $field] = $parts;
        if (!isset($this->restockBatchItems[$prodId])) {
            return;
        }

        $row = $this->restockBatchItems[$prodId];
        $qty = max(1, (int) ($row['qty'] ?? 1));

        if ($field === 'qty') {
            if ($this->restockCostMode === 'total') {
                $total = max(0, (float) ($row['total_cost'] ?? 0));
                $this->restockBatchItems[$prodId]['unit_cost'] = (int) round($total / $qty);
            } else {
                $unit = max(0, (float) ($row['unit_cost'] ?? 0));
                $this->restockBatchItems[$prodId]['total_cost'] = (int) round($unit * $qty);
            }
        } elseif ($field === 'total_cost' && $this->restockCostMode === 'total') {
            $total = max(0, (float) ($row['total_cost'] ?? 0));
            $this->restockBatchItems[$prodId]['unit_cost'] = (int) round($total / $qty);
        } elseif ($field === 'unit_cost' && $this->restockCostMode === 'unit') {
            $unit = max(0, (float) ($row['unit_cost'] ?? 0));
            $this->restockBatchItems[$prodId]['total_cost'] = (int) round($unit * $qty);
        }
    }

    public function setRestockCostMode(string $mode): void
    {
        $this->restockCostMode = $mode;
        foreach ($this->restockBatchItems as $prodId => $row) {
            $qty = max(1, (int) ($row['qty'] ?? 1));
            if ($mode === 'total') {
                $total = max(0, (float) ($row['total_cost'] ?? 0));
                $this->restockBatchItems[$prodId]['unit_cost'] = (int) round($total / $qty);
            } else {
                $unit = max(0, (float) ($row['unit_cost'] ?? 0));
                $this->restockBatchItems[$prodId]['total_cost'] = (int) round($unit * $qty);
            }
        }
    }

    public function saveRestock(): void
    {
        if (!$this->canManageStock()) {
            $this->toastError('Anda tidak memiliki izin untuk menyimpan mutasi cetak kitab.');
            return;
        }

        if (empty($this->restockBatchItems)) {
            $this->toastError('Pilih minimal 1 kitab yang selesai dicetak / masuk.');
            return;
        }

        $this->validate([
            'restockType'  => 'required|in:restock_print,restock_buy',
            'restockDate'  => 'required|date',
            'restockNotes' => 'nullable|string|max:500',
        ]);

        foreach ($this->restockBatchItems as $row) {
            if ((int) ($row['qty'] ?? 0) < 1) {
                $this->toastError("Jumlah masuk untuk kitab '{$row['name']}' minimal 1 {$row['unit']}.");
                return;
            }
        }

        $savedBooksCount = 0;
        $totalEksAdded = 0;
        $grandTotalCost = 0.0;

        DB::transaction(function () use (&$savedBooksCount, &$totalEksAdded, &$grandTotalCost) {
            foreach ($this->restockBatchItems as $prodId => $row) {
                $product = KoperasiProduct::lockForUpdate()->find($prodId);
                if (!$product) {
                    continue;
                }

                $qty = max(1, (int) $row['qty']);
                $totalCost = $this->restockCostMode === 'total'
                    ? max(0.0, (float) ($row['total_cost'] ?? 0))
                    : (max(0.0, (float) ($row['unit_cost'] ?? 0)) * $qty);
                $unitCost = $qty > 0 ? round($totalCost / $qty, 2) : 0.0;

                $stockBefore = (int) $product->stock;
                $stockAfter = $stockBefore + $qty;

                $updateData = ['stock' => $stockAfter];
                if ($this->restockUpdateProductCost && $unitCost > 0) {
                    $updateData['cost_price'] = $unitCost;
                }
                $product->update($updateData);

                $prefix = $this->restockType === 'restock_print' ? 'CTK-' : 'KLK-';
                $defaultNote = $this->restockType === 'restock_print'
                    ? "Selesai cetak kitab {$qty} {$product->unit} (Biaya: Rp " . number_format($totalCost, 0, ',', '.') . ")"
                    : "Barang masuk kulakan {$qty} {$product->unit} (Biaya: Rp " . number_format($totalCost, 0, ',', '.') . ")";

                KoperasiStockMovement::create([
                    'product_id'    => $product->id,
                    'movement_code' => $prefix . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                    'type'          => $this->restockType,
                    'quantity'      => $qty,
                    'stock_before'  => $stockBefore,
                    'stock_after'   => $stockAfter,
                    'unit_cost'     => $unitCost,
                    'total_cost'    => $totalCost,
                    'movement_date' => $this->restockDate ?: now()->toDateString(),
                    'notes'         => trim($this->restockNotes) ? trim($this->restockNotes) . " ({$defaultNote})" : $defaultNote,
                    'created_by'    => auth()->id(),
                ]);

                if ($this->restockAutoReadyOrders) {
                    $waitingItems = KoperasiOrderItem::query()
                        ->where('product_id', $product->id)
                        ->where('deficit_qty', '>', 0)
                        ->whereHas('order', fn($q) => $q->where('order_status', 'waiting_print'))
                        ->orderBy('created_at')
                        ->get();

                    $availablePool = $qty;
                    foreach ($waitingItems as $wItem) {
                        if ($availablePool <= 0) {
                            break;
                        }
                        $covered = min($availablePool, (int) $wItem->deficit_qty);
                        $wItem->deficit_qty = max(0, (int) $wItem->deficit_qty - $covered);
                        $wItem->save();
                        $availablePool -= $covered;

                        $order = KoperasiOrder::find($wItem->order_id);
                        if ($order && $order->order_status === 'waiting_print') {
                            $remainingOrderDeficit = $order->items()->sum('deficit_qty');
                            if ($remainingOrderDeficit <= 0) {
                                $order->update(['order_status' => 'ready_pickup']);
                            }
                        }
                    }
                }

                $savedBooksCount++;
                $totalEksAdded += $qty;
                $grandTotalCost += $totalCost;
            }
        });

        $this->showRestockModal = false;
        $this->restockBatchItems = [];
        $this->selectedQueueProductIds = [];

        $typeStr = $this->restockType === 'restock_print' ? 'Batch Selesai Cetak' : 'Batch Kulakan';
        $this->toastSuccess("{$typeStr} berhasil disimpan! ({$savedBooksCount} Judul Kitab, +{$totalEksAdded} Eks, Total Biaya: Rp " . number_format($grandTotalCost, 0, ',', '.') . ")");
    }

    public function openAdjustmentModal(?string $productId = null, string $defaultType = 'adjustment_damage'): void
    {
        if (!$this->canManageStock()) {
            $this->toastError('Anda tidak memiliki izin untuk melakukan koreksi stok.');
            return;
        }

        $this->resetValidation();
        $this->adjustType = in_array($defaultType, ['adjustment_damage', 'adjustment_opname'], true)
            ? $defaultType
            : 'adjustment_damage';
        $this->adjustDate = now()->toDateString();
        $this->adjustNotes = '';
        $this->adjustPickerSearch = '';
        $this->adjustLoadCategory = '';
        $this->adjustBatchItems = [];

        if ($productId) {
            $product = KoperasiProduct::find($productId);
            if ($product) {
                $this->adjustBatchItems[$product->id] = $this->buildAdjustBatchRow($product);
            }
        } elseif (!empty($this->selectedQueueProductIds)) {
            $products = KoperasiProduct::whereIn('id', $this->selectedQueueProductIds)->orderBy('name')->get();
            foreach ($products as $p) {
                $this->adjustBatchItems[$p->id] = $this->buildAdjustBatchRow($p);
            }
        }

        $this->showAdjustmentModal = true;
    }

    public function openBatchAdjustFromQueue(string $type = 'adjustment_opname'): void
    {
        if (empty($this->selectedQueueProductIds)) {
            $this->toastInfo('Centang minimal 1 kitab pada tabel terlebih dahulu.');
            return;
        }
        $this->openAdjustmentModal(null, $type);
    }

    public function addProductToAdjustBatch(string $productId): void
    {
        if (!$productId) {
            return;
        }
        if (isset($this->adjustBatchItems[$productId])) {
            $this->toastInfo('Kitab tersebut sudah ada di dalam lembar kerja koreksi/opname.');
            $this->adjustPickerSearch = '';
            return;
        }

        $product = KoperasiProduct::find($productId);
        if ($product) {
            $this->adjustBatchItems[$product->id] = $this->buildAdjustBatchRow($product);
            $this->adjustPickerSearch = '';
        }
    }

    public function loadCategoryToAdjustBatch(): void
    {
        $query = KoperasiProduct::where('is_active', true)->orderBy('category')->orderBy('name');
        if ($this->adjustLoadCategory !== '' && $this->adjustLoadCategory !== '__ALL__') {
            $query->where('category', $this->adjustLoadCategory);
        }

        $products = $query->get();
        $added = 0;
        foreach ($products as $p) {
            if (!isset($this->adjustBatchItems[$p->id])) {
                $this->adjustBatchItems[$p->id] = $this->buildAdjustBatchRow($p);
                $added++;
            }
        }

        if ($added > 0) {
            $label = ($this->adjustLoadCategory && $this->adjustLoadCategory !== '__ALL__')
                ? "Fan Ilmu '{$this->adjustLoadCategory}'"
                : 'seluruh katalog aktif';
            $this->toastInfo("Memuat {$added} kitab dari {$label} ke lembar kerja.");
        } else {
            $this->toastInfo('Kitab pada kategori tersebut sudah ada di daftar lembar kerja.');
        }
    }

    public function removeAdjustBatchItem(string $productId): void
    {
        unset($this->adjustBatchItems[$productId]);
    }

    public function clearAdjustBatchItems(): void
    {
        $this->adjustBatchItems = [];
    }

    public function saveAdjustment(): void
    {
        if (!$this->canManageStock()) {
            $this->toastError('Anda tidak memiliki izin untuk melakukan koreksi stok.');
            return;
        }

        if (empty($this->adjustBatchItems)) {
            $this->toastError('Pilih minimal 1 kitab ke dalam daftar koreksi/opname.');
            return;
        }

        $this->validate([
            'adjustType'  => 'required|in:adjustment_damage,adjustment_opname',
            'adjustDate'  => 'required|date',
            'adjustNotes' => 'required|string|min:3|max:500',
        ], [
            'adjustNotes.required' => 'Alasan koreksi / keterangan opname wajib diisi agar tercatat di Kartu Stok.',
            'adjustNotes.min'      => 'Alasan koreksi minimal 3 karakter.',
        ]);

        // Validasi sebelum transaksi
        $itemsToProcess = [];
        foreach ($this->adjustBatchItems as $prodId => $row) {
            $product = KoperasiProduct::find($prodId);
            if (!$product) {
                continue;
            }
            $stockBefore = (int) $product->stock;

            if ($this->adjustType === 'adjustment_damage') {
                $damageQty = (int) ($row['damage_qty'] ?? 0);
                if ($damageQty < 1) {
                    $this->toastError("Jumlah kitab rusak/retur untuk '{$product->name}' minimal 1 {$product->unit}.");
                    return;
                }
                if ($damageQty > $stockBefore) {
                    $this->toastError("Jumlah rusak '{$product->name}' ({$damageQty} {$product->unit}) melebihi stok rak saat ini ({$stockBefore} {$product->unit}).");
                    return;
                }
                $itemsToProcess[] = [
                    'product'      => $product,
                    'stock_before' => $stockBefore,
                    'stock_after'  => $stockBefore - $damageQty,
                    'diff'         => -$damageQty,
                    'row_note'     => trim((string) ($row['note'] ?? '')),
                ];
            } else {
                $actualStock = max(0, (int) ($row['actual_stock'] ?? 0));
                $diff = $actualStock - $stockBefore;
                if ($diff === 0) {
                    continue; // Lewati baris yang stok fisiknya sama dengan stok sistem
                }
                $itemsToProcess[] = [
                    'product'      => $product,
                    'stock_before' => $stockBefore,
                    'stock_after'  => $actualStock,
                    'diff'         => $diff,
                    'row_note'     => trim((string) ($row['note'] ?? '')),
                ];
            }
        }

        if (empty($itemsToProcess)) {
            $this->toastInfo('Tidak ada perubahan/selisih stok fisik yang ditemukan pada lembar kerja opname.');
            return;
        }

        $prefix = $this->adjustType === 'adjustment_damage' ? 'RSK-' : 'OPN-';
        $processedCount = 0;

        DB::transaction(function () use ($itemsToProcess, $prefix, &$processedCount) {
            foreach ($itemsToProcess as $item) {
                /** @var KoperasiProduct $product */
                $product = $item['product'];
                $product->update(['stock' => $item['stock_after']]);

                $finalNote = trim($this->adjustNotes);
                if ($item['row_note'] !== '') {
                    $finalNote .= ' — ' . $item['row_note'];
                }

                KoperasiStockMovement::create([
                    'product_id'    => $product->id,
                    'movement_code' => $prefix . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                    'type'          => $this->adjustType,
                    'quantity'      => $item['diff'],
                    'stock_before'  => $item['stock_before'],
                    'stock_after'   => $item['stock_after'],
                    'unit_cost'     => (float) $product->cost_price,
                    'total_cost'    => 0,
                    'movement_date' => $this->adjustDate ?: now()->toDateString(),
                    'notes'         => $finalNote,
                    'created_by'    => auth()->id(),
                ]);

                $processedCount++;
            }
        });

        $this->showAdjustmentModal = false;
        $this->adjustBatchItems = [];
        $this->selectedQueueProductIds = [];

        $label = $this->adjustType === 'adjustment_damage' ? 'Koreksi Kitab Rusak/Retur' : 'Stok Opname Massal';
        $this->toastSuccess("{$label} untuk {$processedCount} judul kitab berhasil disimpan ke Kartu Stok!");
    }

    public function exportStockMovementsExcel()
    {
        if (!$this->canManageStock() && !$this->canViewFinance()) {
            $this->toastError('Anda tidak memiliki izin untuk mengekspor Kartu Stok Koperasi.');
            return null;
        }

        $filename = 'Kartu_Stok_dan_Biaya_Cetak_Koperasi_' . now()->format('Y-m-d_Hi') . '.xlsx';
        return Excel::download(
            new KoperasiStockMovementExport(
                $this->movementTypeFilter,
                $this->movementProductFilter,
                $this->movementSearch
            ),
            $filename
        );
    }

    // -------------------------------------------------------------------------
    // Tahap 4A: Kasir Langsung (POS), Proses/Edit Pesanan Masuk & Multi-Cicilan
    // -------------------------------------------------------------------------

    public function switchPosSubTab(string $subTab): void
    {
        if ($subTab === 'pos_cashier' && !$this->canManageOrders()) {
            $this->toastError('Anda tidak memiliki izin untuk membuka Kasir Langsung (POS).');
            $this->posSubTab = 'orders_list';
            return;
        }

        $this->posSubTab = in_array($subTab, ['orders_list', 'pos_cashier'], true) ? $subTab : 'orders_list';
    }

    public function openPosCashier(): void
    {
        if (!$this->canManageOrders()) {
            $this->toastError('Anda tidak memiliki izin untuk membuka Kasir Langsung (POS).');
            return;
        }

        $this->activeTab = 'pos_orders';
        $this->posSubTab = 'pos_cashier';
    }

    public function addToPosCart(string $productId, int $qty = 1): void
    {
        if (!$this->canManageOrders()) {
            return;
        }

        $product = KoperasiProduct::where('is_active', true)->find($productId);
        if (!$product) {
            return;
        }
        $current = (int) ($this->posCart[$productId] ?? 0);
        $this->posCart[$productId] = max(1, $current + max(1, $qty));
        $this->lastPosOrderNo = null;
    }

    public function incrementPosCart(string $productId): void
    {
        if (isset($this->posCart[$productId])) {
            $this->posCart[$productId] = (int) $this->posCart[$productId] + 1;
        }
    }

    public function decrementPosCart(string $productId): void
    {
        if (!isset($this->posCart[$productId])) {
            return;
        }
        $next = (int) $this->posCart[$productId] - 1;
        if ($next <= 0) {
            unset($this->posCart[$productId]);
        } else {
            $this->posCart[$productId] = $next;
        }
    }

    public function updatePosCartQty(string $productId, $qty): void
    {
        $parsed = (int) $qty;
        if ($parsed <= 0) {
            unset($this->posCart[$productId]);
            return;
        }
        $this->posCart[$productId] = min(5000, $parsed);
    }

    public function removePosCartItem(string $productId): void
    {
        unset($this->posCart[$productId]);
    }

    public function clearPosCart(): void
    {
        $this->posCart = [];
        $this->posDiscountAmount = '0';
        $this->posDiscountNote = '';
        $this->posPaymentMode = 'full';
        $this->posPayAmount = '0';
        $this->posDueDate = '';
        $this->posNotes = '';
    }

    protected function generateUniqueOrderNo(): string
    {
        $prefix = 'KOP-' . now()->format('Ymd') . '-';
        $countToday = KoperasiOrder::withTrashed()
            ->where('order_no', 'like', $prefix . '%')
            ->count();

        $candidate = $prefix . str_pad((string) ($countToday + 1), 3, '0', STR_PAD_LEFT);
        while (KoperasiOrder::withTrashed()->where('order_no', $candidate)->exists()) {
            $candidate = $prefix . strtoupper(Str::random(4));
        }

        return $candidate;
    }

    protected function generateUniquePaymentNo(): string
    {
        return 'PAY-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4));
    }

    public function savePosOrder(): void
    {
        if (!$this->canManageOrders()) {
            $this->toastError('Anda tidak memiliki izin untuk memproses transaksi kasir koperasi.');
            return;
        }

        if (empty($this->posCart)) {
            $this->toastError('Keranjang kasir masih kosong. Pilih minimal 1 kitab terlebih dahulu.');
            return;
        }

        $this->validate([
            'posBuyerName' => 'required|string|min:2|max:120',
            'posBuyerType' => 'required|in:santri_putra,santri_putri,pengurus,umum',
        ], [
            'posBuyerName.required' => 'Nama pembeli wajib diisi.',
        ]);

        $products = KoperasiProduct::whereIn('id', array_keys($this->posCart))->get()->keyBy('id');
        if ($products->isEmpty()) {
            $this->toastError('Data kitab tidak valid.');
            return;
        }

        $subtotal = 0.0;
        $hasDeficit = false;
        $preparedItems = [];

        foreach ($this->posCart as $prodId => $qty) {
            /** @var KoperasiProduct|null $product */
            $product = $products->get($prodId);
            $cleanQty = max(1, (int) $qty);
            if (!$product) {
                continue;
            }

            $availStock = max(0, (int) $product->stock);
            $deficitQty = max(0, $cleanQty - $availStock);
            if ($deficitQty > 0) {
                $hasDeficit = true;
            }

            $unitPrice = (float) $product->selling_price;
            $lineSubtotal = $cleanQty * $unitPrice;
            $subtotal += $lineSubtotal;

            $preparedItems[] = [
                'product'     => $product,
                'quantity'    => $cleanQty,
                'deficit_qty' => $deficitQty,
                'cost_price'  => (float) $product->cost_price,
                'unit_price'  => $unitPrice,
                'subtotal'    => $lineSubtotal,
            ];
        }

        $discountAmount = max(0.0, (float) preg_replace('/[^0-9.]/', '', $this->posDiscountAmount ?: '0'));
        if ($discountAmount > $subtotal) {
            $this->toastError('Potongan diskon tidak boleh melebihi subtotal belanja.');
            return;
        }

        $grandTotal = max(0.0, $subtotal - $discountAmount);

        if ($this->posPaymentMode === 'full') {
            $paidAmount = $grandTotal;
        } elseif ($this->posPaymentMode === 'unpaid') {
            $paidAmount = 0.0;
        } else {
            $paidAmount = max(0.0, (float) preg_replace('/[^0-9.]/', '', $this->posPayAmount ?: '0'));
            if ($paidAmount <= 0) {
                $this->toastError('Untuk mode Cicil / DP, masukkan nominal pembayaran lebih dari Rp 0 (atau pilih mode Ambil Dulu Bayar Belakangan).');
                return;
            }
            if ($paidAmount > $grandTotal) {
                $paidAmount = $grandTotal;
            }
        }

        $remainingAmount = max(0.0, $grandTotal - $paidAmount);
        $paymentStatus = $remainingAmount <= 0
            ? 'paid'
            : ($paidAmount > 0 ? 'partial' : 'unpaid');

        $finalOrderStatus = in_array($this->posOrderStatus, ['completed', 'ready_pickup', 'waiting_print'], true)
            ? $this->posOrderStatus
            : 'completed';

        if ($hasDeficit && $finalOrderStatus === 'completed') {
            // Jika ada item yang kurang stoknya dan harus dicetak dulu
            $finalOrderStatus = 'waiting_print';
        }

        $orderNo = $this->generateUniqueOrderNo();

        DB::transaction(function () use (
            $orderNo,
            $preparedItems,
            $subtotal,
            $discountAmount,
            $grandTotal,
            $paidAmount,
            $remainingAmount,
            $paymentStatus,
            $finalOrderStatus
        ) {
            $order = KoperasiOrder::create([
                'order_no'         => $orderNo,
                'source'           => 'pos',
                'user_id'          => auth()->id(),
                'buyer_name'       => trim($this->posBuyerName),
                'buyer_type'       => $this->posBuyerType,
                'buyer_unit'       => trim($this->posBuyerUnit) ?: null,
                'buyer_phone'      => trim($this->posBuyerPhone) ?: null,
                'subtotal'         => $subtotal,
                'discount_amount'  => $discountAmount,
                'discount_note'    => trim($this->posDiscountNote) ?: null,
                'grand_total'      => $grandTotal,
                'paid_amount'      => $paidAmount,
                'remaining_amount' => $remainingAmount,
                'order_status'     => $finalOrderStatus,
                'payment_status'   => $paymentStatus,
                'stock_deducted'   => true,
                'ordered_at'       => now(),
                'completed_at'     => $finalOrderStatus === 'completed' ? now() : null,
                'due_date'         => ($remainingAmount > 0 && $this->posDueDate !== '') ? $this->posDueDate : null,
                'notes'            => trim($this->posNotes) ?: null,
                'handled_by'       => auth()->id(),
            ]);

            foreach ($preparedItems as $row) {
                /** @var KoperasiProduct $prod */
                $prod = $row['product'];
                $stockBefore = max(0, (int) $prod->stock);
                $deductedFromShelf = min($stockBefore, (int) $row['quantity']);
                $stockAfter = max(0, $stockBefore - $deductedFromShelf);

                KoperasiOrderItem::create([
                    'order_id'              => $order->id,
                    'product_id'            => $prod->id,
                    'product_name_snapshot' => $prod->name,
                    'quantity'              => $row['quantity'],
                    'deficit_qty'           => $row['deficit_qty'],
                    'cost_price'            => $row['cost_price'],
                    'unit_price'            => $row['unit_price'],
                    'subtotal'              => $row['subtotal'],
                ]);

                if ($deductedFromShelf > 0) {
                    $prod->update(['stock' => $stockAfter]);

                    KoperasiStockMovement::create([
                        'product_id'    => $prod->id,
                        'order_id'      => $order->id,
                        'movement_code' => 'POS-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                        'type'          => 'sale',
                        'quantity'      => -$deductedFromShelf,
                        'stock_before'  => $stockBefore,
                        'stock_after'   => $stockAfter,
                        'unit_cost'     => (float) $prod->cost_price,
                        'total_cost'    => 0,
                        'movement_date' => now()->toDateString(),
                        'notes'         => "Penjualan Kasir POS #{$orderNo} ({$order->buyer_name})",
                        'created_by'    => auth()->id(),
                    ]);
                }
            }

            if ($paidAmount > 0) {
                KoperasiPayment::create([
                    'order_id'       => $order->id,
                    'payment_no'     => $this->generateUniquePaymentNo(),
                    'amount'         => $paidAmount,
                    'payment_method' => in_array($this->posPaymentMethod, ['cash', 'qris', 'transfer'], true) ? $this->posPaymentMethod : 'cash',
                    'status'         => 'verified',
                    'payment_date'   => now()->toDateString(),
                    'submitted_by'   => auth()->id(),
                    'received_by'    => auth()->id(),
                    'notes'          => $remainingAmount > 0 ? 'Pembayaran DP / Cicilan Awal di Kasir POS' : 'Pelunasan Langsung di Kasir POS',
                ]);
            }
        });

        $this->lastPosOrderNo = $orderNo;
        $this->clearPosCart();
        $this->posBuyerName = 'Pembeli Langsung';
        $this->posBuyerUnit = '';
        $this->posBuyerPhone = '';

        $this->toastSuccess("Transaksi Kasir #{$orderNo} berhasil disimpan! Silakan klik Cetak Nota jika diperlukan.");
    }

    // -------------------------------------------------------------------------
    // Modal Pusat Kendali Pesanan Masuk (Edit Item, Diskon, Status & Pembayaran)
    // -------------------------------------------------------------------------

    public function openOrderManageModal(string $orderId, string $defaultTab = 'items_status'): void
    {
        if (!$this->canManageOrders()) {
            $this->toastError('Anda tidak memiliki izin untuk mengelola pesanan atau pembayaran koperasi.');
            return;
        }

        $order = KoperasiOrder::with(['items.product', 'payments.receiver'])->find($orderId);
        if (!$order) {
            $this->toastError('Data pesanan tidak ditemukan.');
            return;
        }

        $this->resetValidation();
        $this->managingOrderId = $order->id;
        $this->orderModalTab = in_array($defaultTab, ['items_status', 'payments'], true) ? $defaultTab : 'items_status';

        $this->editOrderBuyerName = (string) $order->buyer_name;
        $this->editOrderBuyerUnit = (string) ($order->buyer_unit ?? '');
        $this->editOrderBuyerPhone = (string) ($order->buyer_phone ?? '');
        $this->editOrderStatus = (string) $order->order_status;
        $this->editOrderDiscountAmount = (string) ((int) round((float) $order->discount_amount));
        $this->editOrderDiscountNote = (string) ($order->discount_note ?? '');
        $this->editOrderDueDate = $order->due_date ? $order->due_date->format('Y-m-d') : '';
        $this->editOrderNotes = (string) ($order->notes ?? '');
        $this->orderEditPickerSearch = '';

        $this->editOrderItems = [];
        $wasStockDeducted = (bool) $order->stock_deducted;
        foreach ($order->items as $item) {
            $prod = $item->product;
            $key = $item->product_id;
            $currentShelfStock = max(0, (int) ($prod?->stock ?? 0));
            $oldDeductedFromShelf = $wasStockDeducted
                ? max(0, (int) $item->quantity - (int) $item->deficit_qty)
                : 0;
            $maxAvailForOrder = $currentShelfStock + $oldDeductedFromShelf;

            $this->editOrderItems[$key] = [
                'product_id'              => $item->product_id,
                'sku'                     => $prod?->sku ?? 'KTB',
                'name'                    => $item->product_name_snapshot ?: ($prod?->name ?? 'Kitab'),
                'unit'                    => $prod?->unit ?? 'Eks',
                'unit_price'              => (float) $item->unit_price,
                'cost_price'              => (float) $item->cost_price,
                'current_stock'           => $currentShelfStock,
                'old_deducted_qty'        => $oldDeductedFromShelf,
                'max_available_for_order' => $maxAvailForOrder,
                'qty'                     => (int) $item->quantity,
                'deficit_qty'             => (int) $item->deficit_qty,
            ];
        }

        $this->adminPayAmount = (string) max(0, (int) round((float) $order->remaining_amount));
        $this->adminPayMethod = 'cash';
        $this->adminPayDate = now()->toDateString();
        $this->adminPayNotes = '';
        $this->editingPaymentId = null;
        $this->deletingPaymentId = null;

        $this->showOrderManageModal = true;
    }

    public function addProductToEditOrder(string $productId): void
    {
        if (!$productId) {
            return;
        }
        $product = KoperasiProduct::find($productId);
        if (!$product) {
            return;
        }

        if (isset($this->editOrderItems[$productId])) {
            $this->editOrderItems[$productId]['qty'] = (int) $this->editOrderItems[$productId]['qty'] + 1;
        } else {
            $currentShelf = max(0, (int) $product->stock);
            $this->editOrderItems[$productId] = [
                'product_id'              => $product->id,
                'sku'                     => $product->sku,
                'name'                    => $product->name,
                'unit'                    => $product->unit,
                'unit_price'              => (float) $product->selling_price,
                'cost_price'              => (float) $product->cost_price,
                'current_stock'           => $currentShelf,
                'old_deducted_qty'        => 0,
                'max_available_for_order' => $currentShelf,
                'qty'                     => 1,
                'deficit_qty'             => $currentShelf <= 0 ? 1 : 0,
            ];
        }

        $this->orderEditPickerSearch = '';
    }

    public function incrementEditOrderItem(string $productId): void
    {
        if (isset($this->editOrderItems[$productId])) {
            $this->editOrderItems[$productId]['qty'] = (int) $this->editOrderItems[$productId]['qty'] + 1;
        }
    }

    public function decrementEditOrderItem(string $productId): void
    {
        if (!isset($this->editOrderItems[$productId])) {
            return;
        }
        $next = (int) $this->editOrderItems[$productId]['qty'] - 1;
        if ($next <= 0) {
            unset($this->editOrderItems[$productId]);
        } else {
            $this->editOrderItems[$productId]['qty'] = $next;
        }
    }

    public function updateEditOrderItemQty(string $productId, $qty): void
    {
        $parsed = (int) $qty;
        if ($parsed <= 0) {
            unset($this->editOrderItems[$productId]);
            return;
        }
        if (isset($this->editOrderItems[$productId])) {
            $this->editOrderItems[$productId]['qty'] = min(5000, $parsed);
        }
    }

    public function removeEditOrderItem(string $productId): void
    {
        unset($this->editOrderItems[$productId]);
    }

    protected function recalculateAndSyncOrderFinancials(KoperasiOrder $order): void
    {
        $order->refresh();
        $subtotal = (float) $order->items()->sum('subtotal');
        $discount = min($subtotal, max(0.0, (float) $order->discount_amount));
        $grandTotal = max(0.0, $subtotal - $discount);

        $verifiedPaid = (float) $order->payments()
            ->where('status', 'verified')
            ->sum('amount');

        $remaining = max(0.0, $grandTotal - $verifiedPaid);
        $paymentStatus = $remaining <= 0
            ? 'paid'
            : ($verifiedPaid > 0 ? 'partial' : 'unpaid');

        $order->update([
            'subtotal'         => $subtotal,
            'discount_amount'  => $discount,
            'grand_total'      => $grandTotal,
            'paid_amount'      => $verifiedPaid,
            'remaining_amount' => $remaining,
            'payment_status'   => $paymentStatus,
        ]);
    }

    public function saveOrderItemsAndDiscount(): void
    {
        if (!$this->canManageOrders() || !$this->managingOrderId) {
            $this->toastError('Anda tidak memiliki izin untuk mengubah pesanan.');
            return;
        }

        if (empty($this->editOrderItems)) {
            $this->toastError('Pesanan harus memiliki minimal 1 item kitab. Jika ingin membatalkan pesanan, gunakan tombol Batalkan Pesanan.');
            return;
        }

        $order = KoperasiOrder::with('items')->find($this->managingOrderId);
        if (!$order) {
            return;
        }

        $this->validate([
            'editOrderBuyerName' => 'required|string|min:2|max:120',
        ], [
            'editOrderBuyerName.required' => 'Nama pemesan tidak boleh kosong.',
        ]);

        $newSubtotal = 0.0;
        foreach ($this->editOrderItems as $row) {
            $qty = max(1, (int) ($row['qty'] ?? 1));
            $price = max(0.0, (float) ($row['unit_price'] ?? 0));
            $newSubtotal += ($qty * $price);
        }

        $discountAmount = max(0.0, (float) preg_replace('/[^0-9.]/', '', $this->editOrderDiscountAmount ?: '0'));
        if ($discountAmount > $newSubtotal) {
            $this->toastError('Potongan diskon manual tidak boleh melebihi subtotal kitab.');
            return;
        }

        DB::transaction(function () use ($order, $discountAmount) {
            $oldItemsByProduct = $order->items->keyBy('product_id');
            $wasStockDeducted = (bool) $order->stock_deducted;

            // 1. Jika ada kitab lama yang dihapus dari pesanan, kembalikan stoknya bila dulu sudah terpotong
            foreach ($oldItemsByProduct as $oldProdId => $oldItem) {
                if (!isset($this->editOrderItems[$oldProdId])) {
                    if ($wasStockDeducted) {
                        $prod = KoperasiProduct::find($oldProdId);
                        $oldDeductedFromShelf = max(0, (int) $oldItem->quantity - (int) $oldItem->deficit_qty);
                        if ($prod && $oldDeductedFromShelf > 0) {
                            $stockBefore = (int) $prod->stock;
                            $stockAfter = $stockBefore + $oldDeductedFromShelf;
                            $prod->update(['stock' => $stockAfter]);

                            KoperasiStockMovement::create([
                                'product_id'    => $prod->id,
                                'order_id'      => $order->id,
                                'movement_code' => 'REV-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                                'type'          => 'adjustment_opname',
                                'quantity'      => $oldDeductedFromShelf,
                                'stock_before'  => $stockBefore,
                                'stock_after'   => $stockAfter,
                                'unit_cost'     => (float) $prod->cost_price,
                                'total_cost'    => 0,
                                'movement_date' => now()->toDateString(),
                                'notes'         => "Pengembalian stok karena item dihapus pada revisi pesanan #{$order->order_no}",
                                'created_by'    => auth()->id(),
                            ]);
                        }
                    }
                    $oldItem->delete();
                }
            }

            // 2. Proses item baru / item yang berubah jumlahnya
            foreach ($this->editOrderItems as $prodId => $row) {
                $prod = KoperasiProduct::find($prodId);
                $newQty = max(1, (int) ($row['qty'] ?? 1));
                $unitPrice = (float) ($row['unit_price'] ?? ($prod?->selling_price ?? 0));
                $costPrice = (float) ($row['cost_price'] ?? ($prod?->cost_price ?? 0));
                $lineSubtotal = $newQty * $unitPrice;

                /** @var KoperasiOrderItem|null $oldItem */
                $oldItem = $oldItemsByProduct->get($prodId);

                if ($wasStockDeducted && $prod) {
                    $oldDeducted = $oldItem ? max(0, (int) $oldItem->quantity - (int) $oldItem->deficit_qty) : 0;
                    $virtualShelfStock = max(0, (int) $prod->stock) + $oldDeducted;
                    $newDeducted = min($virtualShelfStock, $newQty);
                    $newDeficit = max(0, $newQty - $virtualShelfStock);
                    $deltaShelf = $oldDeducted - $newDeducted; // positif = stok kembali ke rak, negatif = stok diambil lagi dari rak

                    if ($deltaShelf !== 0) {
                        $stockBefore = (int) $prod->stock;
                        $stockAfter = max(0, $stockBefore + $deltaShelf);
                        $prod->update(['stock' => $stockAfter]);

                        KoperasiStockMovement::create([
                            'product_id'    => $prod->id,
                            'order_id'      => $order->id,
                            'movement_code' => 'REV-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                            'type'          => 'sale',
                            'quantity'      => $deltaShelf,
                            'stock_before'  => $stockBefore,
                            'stock_after'   => $stockAfter,
                            'unit_cost'     => (float) $prod->cost_price,
                            'total_cost'    => 0,
                            'movement_date' => now()->toDateString(),
                            'notes'         => "Revisi jumlah kitab pada pesanan #{$order->order_no} ({$order->buyer_name})",
                            'created_by'    => auth()->id(),
                        ]);
                    }
                } else {
                    $availStock = $prod ? max(0, (int) $prod->stock) : 0;
                    $newDeficit = max(0, $newQty - $availStock);
                }

                KoperasiOrderItem::updateOrCreate(
                    [
                        'order_id'   => $order->id,
                        'product_id' => $prodId,
                    ],
                    [
                        'product_name_snapshot' => $row['name'] ?? ($prod?->name ?? 'Kitab'),
                        'quantity'              => $newQty,
                        'deficit_qty'           => $newDeficit,
                        'cost_price'            => $costPrice,
                        'unit_price'            => $unitPrice,
                        'subtotal'              => $lineSubtotal,
                    ]
                );
            }

            $totalNewDeficitAfterEdit = (int) $order->items()->sum('deficit_qty');
            $nextOrderStatus = $order->order_status;
            if ($totalNewDeficitAfterEdit > 0 && in_array($order->order_status, ['ready_pickup', 'completed'], true)) {
                $nextOrderStatus = 'waiting_print';
            }

            $order->update([
                'buyer_name'      => trim($this->editOrderBuyerName),
                'buyer_unit'      => trim($this->editOrderBuyerUnit) ?: null,
                'buyer_phone'     => trim($this->editOrderBuyerPhone) ?: null,
                'discount_amount' => $discountAmount,
                'discount_note'   => trim($this->editOrderDiscountNote) ?: null,
                'due_date'        => $this->editOrderDueDate !== '' ? $this->editOrderDueDate : null,
                'notes'           => trim($this->editOrderNotes) ?: null,
                'order_status'    => $nextOrderStatus,
                'handled_by'      => auth()->id(),
            ]);

            $this->recalculateAndSyncOrderFinancials($order);
        });

        $updatedOrder = KoperasiOrder::with('items')->find($this->managingOrderId);
        $remainingDeficit = $updatedOrder ? (int) $updatedOrder->items->sum('deficit_qty') : 0;

        $this->openOrderManageModal($this->managingOrderId, 'items_status');

        if ($remainingDeficit > 0) {
            $this->toastInfo("Rincian pesanan disimpan! Perhatian: Terdapat {$remainingDeficit} Eks yang melebihi stok fisik rak dan otomatis tercatat sebagai antrean Pre-Order Cetak.");
        } else {
            $this->toastSuccess('Rincian item kitab, diskon manual, dan total tagihan pesanan berhasil diperbarui!');
        }
    }

    public function changeOrderStatus(string $newStatus): void
    {
        if (!$this->canManageOrders() || !$this->managingOrderId) {
            $this->toastError('Anda tidak memiliki izin untuk mengubah status pesanan.');
            return;
        }

        if (!in_array($newStatus, ['pending_confirm', 'waiting_print', 'ready_pickup', 'completed', 'cancelled'], true)) {
            return;
        }

        $order = KoperasiOrder::with('items.product')->find($this->managingOrderId);
        if (!$order) {
            return;
        }

        // Pengaman: Jika mau diubah ke "Siap Diambil" atau "Sudah Diambil", pastikan stok fisik rak cukup untuk memenuhi kekurangan (deficit)
        if (in_array($newStatus, ['ready_pickup', 'completed'], true)) {
            $shortfallTitles = [];
            foreach ($order->items as $item) {
                $prod = $item->product;
                $currentShelf = max(0, (int) ($prod?->stock ?? 0));
                $neededFromShelfNow = $order->stock_deducted
                    ? max(0, (int) $item->deficit_qty)
                    : max(0, (int) $item->quantity);

                if ($neededFromShelfNow > $currentShelf) {
                    $kurang = $neededFromShelfNow - $currentShelf;
                    $shortfallTitles[] = "{$item->product_name_snapshot} (Kurang {$kurang} Eks)";
                }
            }

            if (!empty($shortfallTitles)) {
                $listStr = implode(', ', $shortfallTitles);
                $this->toastError("Stok fisik di rak belum mencukupi untuk status Siap/Sudah Diambil: {$listStr}. Silakan catat Selesai Cetak dulu atau sesuaikan jumlah kitab yang diambil.");
                return;
            }
        }

        DB::transaction(function () use ($order, $newStatus) {
            $wasDeducted = (bool) $order->stock_deducted;

            // Jika pesanan dikonfirmasi / diproses / diserahkan dan stok belum dipotong -> potong stok fisik rak sekarang
            if (in_array($newStatus, ['waiting_print', 'ready_pickup', 'completed'], true) && !$wasDeducted) {
                foreach ($order->items as $item) {
                    $prod = $item->product;
                    if (!$prod) {
                        continue;
                    }
                    $stockBefore = max(0, (int) $prod->stock);
                    $deducted = min($stockBefore, (int) $item->quantity);
                    $deficit = max(0, (int) $item->quantity - $deducted);
                    $stockAfter = max(0, $stockBefore - $deducted);

                    $item->update(['deficit_qty' => $deficit]);

                    if ($deducted > 0) {
                        $prod->update(['stock' => $stockAfter]);

                        KoperasiStockMovement::create([
                            'product_id'    => $prod->id,
                            'order_id'      => $order->id,
                            'movement_code' => 'ORD-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                            'type'          => 'sale',
                            'quantity'      => -$deducted,
                            'stock_before'  => $stockBefore,
                            'stock_after'   => $stockAfter,
                            'unit_cost'     => (float) $prod->cost_price,
                            'total_cost'    => 0,
                            'movement_date' => now()->toDateString(),
                            'notes'         => "Penyerahan/Konfirmasi Pesanan #{$order->order_no} ({$order->buyer_name})",
                            'created_by'    => auth()->id(),
                        ]);
                    }
                }
                $wasDeducted = true;
            }

            // Jika pesanan sebelumnya memiliki deficit_qty (Pre-Order) lalu diubah ke Siap Diambil / Sudah Diambil setelah cetak selesai
            if (in_array($newStatus, ['ready_pickup', 'completed'], true) && $wasDeducted) {
                foreach ($order->items as $item) {
                    if ((int) $item->deficit_qty > 0 && $item->product) {
                        $prod = $item->product;
                        $stockBefore = max(0, (int) $prod->stock);
                        $takeForDeficit = min($stockBefore, (int) $item->deficit_qty);
                        if ($takeForDeficit > 0) {
                            $stockAfter = max(0, $stockBefore - $takeForDeficit);
                            $prod->update(['stock' => $stockAfter]);

                            KoperasiStockMovement::create([
                                'product_id'    => $prod->id,
                                'order_id'      => $order->id,
                                'movement_code' => 'PO-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                                'type'          => 'sale',
                                'quantity'      => -$takeForDeficit,
                                'stock_before'  => $stockBefore,
                                'stock_after'   => $stockAfter,
                                'unit_cost'     => (float) $prod->cost_price,
                                'total_cost'    => 0,
                                'movement_date' => now()->toDateString(),
                                'notes'         => "Pemenuhan Stok Pre-Order Pesanan #{$order->order_no} ({$order->buyer_name})",
                                'created_by'    => auth()->id(),
                            ]);
                        }
                        $item->update(['deficit_qty' => max(0, (int) $item->deficit_qty - $takeForDeficit)]);
                    }
                }
            }

            // Jika pesanan dibatalkan dan stok sudah terlanjur dipotong -> kembalikan stok ke rak
            if ($newStatus === 'cancelled' && $wasDeducted) {
                foreach ($order->items as $item) {
                    $prod = $item->product;
                    $deductedFromShelf = max(0, (int) $item->quantity - (int) $item->deficit_qty);
                    if ($prod && $deductedFromShelf > 0) {
                        $stockBefore = (int) $prod->stock;
                        $stockAfter = $stockBefore + $deductedFromShelf;
                        $prod->update(['stock' => $stockAfter]);

                        KoperasiStockMovement::create([
                            'product_id'    => $prod->id,
                            'order_id'      => $order->id,
                            'movement_code' => 'BTL-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                            'type'          => 'adjustment_opname',
                            'quantity'      => $deductedFromShelf,
                            'stock_before'  => $stockBefore,
                            'stock_after'   => $stockAfter,
                            'unit_cost'     => (float) $prod->cost_price,
                            'total_cost'    => 0,
                            'movement_date' => now()->toDateString(),
                            'notes'         => "Pengembalian stok karena pembatalan pesanan #{$order->order_no}",
                            'created_by'    => auth()->id(),
                        ]);
                    }
                }
                $wasDeducted = false;
            }

            $order->update([
                'order_status'   => $newStatus,
                'stock_deducted' => $wasDeducted,
                'completed_at'   => $newStatus === 'completed' ? ($order->completed_at ?? now()) : $order->completed_at,
                'handled_by'     => auth()->id(),
            ]);
        });

        $this->openOrderManageModal($this->managingOrderId, $this->orderModalTab);

        $statusLabel = match ($newStatus) {
            'pending_confirm' => 'Menunggu Konfirmasi',
            'waiting_print'   => 'Menunggu Cetak (Pre-Order)',
            'ready_pickup'    => 'Siap Diambil',
            'completed'       => 'Sudah Diambil / Diserahkan',
            'cancelled'       => 'Dibatalkan',
            default           => $newStatus,
        };

        $this->toastSuccess("Status barang pesanan #{$order->order_no} berhasil diubah menjadi: {$statusLabel}");
    }

    public function fillFullRemainingPayment(): void
    {
        if (!$this->managingOrderId) {
            return;
        }
        $order = KoperasiOrder::find($this->managingOrderId);
        if ($order) {
            $this->adminPayAmount = (string) max(0, (int) round((float) $order->remaining_amount));
        }
    }

    public function recordAdminPayment(): void
    {
        if (!$this->canManageOrders() || !$this->managingOrderId) {
            $this->toastError('Anda tidak memiliki izin untuk mencatat pembayaran.');
            return;
        }

        $order = KoperasiOrder::find($this->managingOrderId);
        if (!$order) {
            return;
        }

        if ($order->order_status === 'cancelled') {
            $this->toastError('Pesanan yang sudah dibatalkan tidak dapat menerima pembayaran.');
            return;
        }

        $amount = max(0.0, (float) preg_replace('/[^0-9.]/', '', $this->adminPayAmount ?: '0'));
        if ($amount <= 0) {
            $this->toastError('Masukkan nominal pembayaran cicilan/pelunasan lebih dari Rp 0.');
            return;
        }

        $maxPayable = max(0.0, (float) $order->remaining_amount);
        if ($maxPayable <= 0) {
            $this->toastInfo('Tagihan pesanan ini sudah LUNAS.');
            return;
        }

        if ($amount > $maxPayable) {
            $amount = $maxPayable;
        }

        DB::transaction(function () use ($order, $amount) {
            KoperasiPayment::create([
                'order_id'       => $order->id,
                'payment_no'     => $this->generateUniquePaymentNo(),
                'amount'         => $amount,
                'payment_method' => in_array($this->adminPayMethod, ['cash', 'qris', 'transfer'], true) ? $this->adminPayMethod : 'cash',
                'status'         => 'verified',
                'payment_date'   => $this->adminPayDate ?: now()->toDateString(),
                'submitted_by'   => auth()->id(),
                'received_by'    => auth()->id(),
                'notes'          => trim($this->adminPayNotes) ?: 'Dicatat langsung oleh Admin Koperasi',
            ]);

            $this->recalculateAndSyncOrderFinancials($order);
        });

        $this->openOrderManageModal($this->managingOrderId, 'payments');
        $this->toastSuccess('Pembayaran sebesar Rp ' . number_format($amount, 0, ',', '.') . ' berhasil dicatat dan sisa hutang telah diperbarui!');
    }

    public function verifyBuyerPayment(string $paymentId): void
    {
        if (!$this->canManageOrders()) {
            $this->toastError('Anda tidak memiliki izin untuk memverifikasi bukti pembayaran.');
            return;
        }

        $payment = KoperasiPayment::with('order')->find($paymentId);
        if (!$payment || !$payment->order) {
            return;
        }

        DB::transaction(function () use ($payment) {
            $payment->update([
                'status'      => 'verified',
                'received_by' => auth()->id(),
            ]);

            $this->recalculateAndSyncOrderFinancials($payment->order);
        });

        if ($this->managingOrderId) {
            $this->openOrderManageModal($this->managingOrderId, 'payments');
        }

        $this->toastSuccess("Bukti pembayaran #{$payment->payment_no} (Rp " . number_format((float) $payment->amount, 0, ',', '.') . ") berhasil diverifikasi!");
    }

    public function rejectBuyerPayment(string $paymentId): void
    {
        if (!$this->canManageOrders()) {
            $this->toastError('Anda tidak memiliki izin untuk menolak bukti pembayaran.');
            return;
        }

        $payment = KoperasiPayment::with('order')->find($paymentId);
        if (!$payment || !$payment->order) {
            return;
        }

        DB::transaction(function () use ($payment) {
            $payment->update([
                'status'      => 'rejected',
                'received_by' => auth()->id(),
            ]);

            $this->recalculateAndSyncOrderFinancials($payment->order);
        });

        if ($this->managingOrderId) {
            $this->openOrderManageModal($this->managingOrderId, 'payments');
        }

        $this->toastInfo("Bukti pembayaran #{$payment->payment_no} ditolak. Tagihan tetap tercatat belum terbayar.");
    }

    public function startEditPayment(string $paymentId): void
    {
        if (!$this->canManageOrders()) {
            return;
        }
        $payment = KoperasiPayment::find($paymentId);
        if (!$payment) {
            return;
        }

        $this->deletingPaymentId = null;
        $this->editingPaymentId = $payment->id;
        $this->editPayAmount = (string) ((int) round((float) $payment->amount));
        $this->editPayMethod = in_array($payment->payment_method, ['cash', 'qris', 'transfer'], true)
            ? $payment->payment_method
            : 'cash';
        $this->editPayDate = $payment->payment_date ? $payment->payment_date->format('Y-m-d') : now()->toDateString();
        $this->editPayNotes = (string) ($payment->notes ?? '');
        $this->editPayStatus = in_array($payment->status, ['verified', 'pending_verification', 'rejected'], true)
            ? $payment->status
            : 'verified';
    }

    public function cancelEditPayment(): void
    {
        $this->editingPaymentId = null;
    }

    public function saveEditedPayment(): void
    {
        if (!$this->canManageOrders() || !$this->editingPaymentId) {
            $this->toastError('Anda tidak memiliki izin untuk mengoreksi pembayaran.');
            return;
        }

        $payment = KoperasiPayment::with('order')->find($this->editingPaymentId);
        if (!$payment || !$payment->order) {
            $this->editingPaymentId = null;
            return;
        }

        $newAmount = max(0.0, (float) preg_replace('/[^0-9.]/', '', $this->editPayAmount ?: '0'));
        if ($newAmount <= 0) {
            $this->toastError('Nominal pembayaran harus lebih dari Rp 0. Jika ingin membatalkan pembayaran yang salah catat, gunakan tombol Hapus.');
            return;
        }

        $newMethod = in_array($this->editPayMethod, ['cash', 'qris', 'transfer'], true)
            ? $this->editPayMethod
            : 'cash';

        $newStatus = in_array($this->editPayStatus, ['verified', 'pending_verification', 'rejected'], true)
            ? $this->editPayStatus
            : 'verified';

        DB::transaction(function () use ($payment, $newAmount, $newMethod, $newStatus) {
            $payment->update([
                'amount'         => $newAmount,
                'payment_method' => $newMethod,
                'payment_date'   => $this->editPayDate ?: now()->toDateString(),
                'status'         => $newStatus,
                'notes'          => trim($this->editPayNotes) ?: null,
                'received_by'    => auth()->id(),
            ]);

            $this->recalculateAndSyncOrderFinancials($payment->order);
        });

        $payNo = $payment->payment_no;
        $this->editingPaymentId = null;

        if ($this->managingOrderId) {
            $this->openOrderManageModal($this->managingOrderId, 'payments');
        }

        $this->toastSuccess("Data pembayaran #{$payNo} berhasil dikoreksi dan saldo tagihan telah diperbarui!");
    }

    public function confirmDeletePayment(string $paymentId): void
    {
        if (!$this->canManageOrders()) {
            return;
        }
        $payment = KoperasiPayment::find($paymentId);
        if (!$payment) {
            return;
        }

        $this->editingPaymentId = null;
        $this->deletingPaymentId = $payment->id;
        $this->deletingPaymentNo = (string) $payment->payment_no;
        $this->deletingPaymentAmount = (float) $payment->amount;
    }

    public function cancelDeletePayment(): void
    {
        $this->deletingPaymentId = null;
        $this->deletingPaymentNo = '';
        $this->deletingPaymentAmount = 0;
    }

    public function deleteMistakenPayment(): void
    {
        if (!$this->canManageOrders() || !$this->deletingPaymentId) {
            $this->toastError('Anda tidak memiliki izin untuk menghapus pembayaran.');
            return;
        }

        $payment = KoperasiPayment::with('order')->find($this->deletingPaymentId);
        if (!$payment || !$payment->order) {
            $this->cancelDeletePayment();
            return;
        }

        $order = $payment->order;
        $payNo = $payment->payment_no;
        $amount = (float) $payment->amount;

        DB::transaction(function () use ($payment, $order) {
            if ($payment->proof_path && Storage::disk('public')->exists($payment->proof_path)) {
                Storage::disk('public')->delete($payment->proof_path);
            }
            $payment->delete();

            $this->recalculateAndSyncOrderFinancials($order);
        });

        $this->cancelDeletePayment();

        if ($this->managingOrderId) {
            $this->openOrderManageModal($this->managingOrderId, 'payments');
        }

        $this->toastSuccess("Pembayaran #{$payNo} (Rp " . number_format($amount, 0, ',', '.') . ") yang salah catat berhasil dihapus dan sisa tagihan telah disesuaikan!");
    }

    // -------------------------------------------------------------------------
    // Tahap 4B: Buku Piutang & Laporan Kas Bersih Koperasi
    // -------------------------------------------------------------------------

    public function applyReportPreset(string $preset, bool $showToast = true): void
    {
        $this->reportPreset = $preset;

        if ($preset === 'this_month') {
            $this->reportDateFrom = now()->startOfMonth()->toDateString();
            $this->reportDateTo = now()->endOfMonth()->toDateString();
        } elseif ($preset === 'last_month') {
            $this->reportDateFrom = now()->subMonthNoOverflow()->startOfMonth()->toDateString();
            $this->reportDateTo = now()->subMonthNoOverflow()->endOfMonth()->toDateString();
        } elseif ($preset === 'this_year') {
            $this->reportDateFrom = now()->startOfYear()->toDateString();
            $this->reportDateTo = now()->endOfYear()->toDateString();
        } elseif ($preset === 'all_time') {
            $this->reportDateFrom = '2020-01-01';
            $this->reportDateTo = now()->addYear()->toDateString();
        }

        if ($showToast) {
            $this->toastInfo('Rentang periode laporan keuangan diperbarui.');
        }
    }

    public function exportFinancialReportExcel()
    {
        if (!$this->canViewFinance()) {
            $this->toastError('Anda tidak memiliki izin untuk mengekspor Laporan Kas & Buku Piutang Koperasi.');
            return null;
        }

        $from = $this->reportDateFrom ?: now()->startOfMonth()->toDateString();
        $to = $this->reportDateTo ?: now()->endOfMonth()->toDateString();
        $filename = "Laporan_Kas_dan_Buku_Piutang_Koperasi_{$from}_sd_{$to}.xlsx";

        return Excel::download(new KoperasiFinancialReportExport($from, $to), $filename);
    }

    public function resolveBuyerWhatsappPhone(KoperasiOrder $order): ?string
    {
        $rawPhone = preg_replace('/[^0-9]/', '', (string) ($order->buyer_phone ?: ($order->person?->phone ?? ($order->user?->person?->phone ?? ''))));
        if (!$rawPhone) {
            return null;
        }

        if (str_starts_with($rawPhone, '0')) {
            $rawPhone = '62' . substr($rawPhone, 1);
        } elseif (!str_starts_with($rawPhone, '62')) {
            $rawPhone = '62' . $rawPhone;
        }

        return $rawPhone;
    }

    /**
     * Bangun URL WhatsApp dari Admin Koperasi ke Pemesan sesuai konteks:
     * - 'auto': Otomatis memilih template berdasarkan status barang & sisa tagihan
     * - 'ready_pickup': Pemberitahuan kitab sudah siap diambil di Kantor Koperasi
     * - 'bill_reminder': Pengingat sopan tagihan / cicilan belum lunas + Info Rekening
     * - 'order_update': Informasi status pesanan & rincian nota resmi
     */
    public function buildOrderWhatsappUrl(KoperasiOrder $order, string $mode = 'auto'): ?string
    {
        $rawPhone = $this->resolveBuyerWhatsappPhone($order);
        if (!$rawPhone) {
            return null;
        }

        if ($mode === 'auto') {
            if ($order->order_status === 'ready_pickup') {
                $mode = 'ready_pickup';
            } elseif ((float) $order->remaining_amount > 0 && $order->order_status !== 'cancelled') {
                $mode = 'bill_reminder';
            } else {
                $mode = 'order_update';
            }
        }

        $koperasiName = $this->settingKoperasiName ?: 'Koperasi Kitab Pondok Pesantren Al-Fithroh';
        $pickupLoc = $this->settingPickupLocation ?: 'Kantor Koperasi Kitab';
        $bankName = trim($this->settingBankName);
        $bankAcc = trim($this->settingBankAccountNumber);
        $bankHolder = trim($this->settingBankAccountHolder);

        $totalTitles = $order->items->count();
        $totalEks = (int) $order->items->sum('quantity');
        $itemsList = $order->items->map(function ($i, $idx) {
            $po = (int) $i->deficit_qty > 0 ? " _(PO Cetak: {$i->deficit_qty} Eks)_" : "";
            return ($idx + 1) . ". {$i->product_name_snapshot} — *{$i->quantity} Eks*" . $po;
        })->implode("\n");

        $totalStr = 'Rp ' . number_format((float) $order->grand_total, 0, ',', '.');
        $paidStr = 'Rp ' . number_format((float) $order->paid_amount, 0, ',', '.');
        $remStr = 'Rp ' . number_format((float) $order->remaining_amount, 0, ',', '.');
        $unitInfo = $order->buyer_unit ? " ({$order->buyer_unit})" : "";

        $statusLabel = match ($order->order_status) {
            'pending_confirm' => 'Menunggu Konfirmasi',
            'waiting_print'   => 'Sedang Proses Cetak (Pre-Order)',
            'ready_pickup'    => 'Siap Diambil di Koperasi',
            'completed'       => 'Selesai / Sudah Diambil',
            'cancelled'       => 'Dibatalkan',
            default           => $order->order_status,
        };

        $lines = [
            "Assalamu'alaikum Wr. Wb. *{$order->buyer_name}*{$unitInfo},",
            "",
        ];

        if ($mode === 'ready_pickup') {
            $lines[] = "*PEMBERITAHUAN KITAB SIAP DIAMBIL*";
            $lines[] = "*{$koperasiName}*";
            $lines[] = "";
            $lines[] = "Alhamdulillah, pesanan kitab Anda dengan nomor nota *#{$order->order_no}* telah selesai disiapkan dan *SIAP DIAMBIL* di *{$pickupLoc}*.";
        } elseif ($mode === 'bill_reminder') {
            $lines[] = "*INFORMASI TAGIHAN PEMESANAN KITAB*";
            $lines[] = "*{$koperasiName}*";
            $lines[] = "";
            $lines[] = "Mengingatkan dengan hormat terkait rincian tagihan pemesanan kitab Anda pada nota *#{$order->order_no}*:";
        } else {
            $lines[] = "*INFORMASI STATUS PESANAN KITAB*";
            $lines[] = "*{$koperasiName}*";
            $lines[] = "";
            $lines[] = "Berikut rincian terbaru untuk pesanan kitab Anda pada nota *#{$order->order_no}*:";
        }

        $lines[] = "";
        $lines[] = "*Rincian Pesanan ({$totalTitles} Judul / {$totalEks} Eks):*";
        $lines[] = $itemsList;
        $lines[] = "";
        $lines[] = "*Status & Tagihan:*";
        $lines[] = "• Status Kitab: *{$statusLabel}*";
        $lines[] = "• Total Tagihan: *{$totalStr}*";
        $lines[] = "• Sudah Dibayar: *{$paidStr}*";

        if ((float) $order->remaining_amount > 0 && $order->order_status !== 'cancelled') {
            $lines[] = "• Sisa Tagihan: *{$remStr}*";
            if ($order->due_date) {
                $lines[] = "• Jatuh Tempo: *" . $order->due_date->format('d/m/Y') . "*";
            }
            $lines[] = "";
            $lines[] = "*Metode Pelunasan / Cicilan:*";
            $lines[] = "1. Tunai langsung di *{$pickupLoc}*";
            if ($bankAcc !== '') {
                $lines[] = "2. Transfer ke *" . ($bankName ?: 'Bank') . "* — No. Rek: *{$bankAcc}* (a.n. " . ($bankHolder ?: 'Koperasi Pondok') . ")";
            }
            $lines[] = "3. Unggah bukti bayar QRIS/Transfer melalui menu *Pesanan Saya* di Katalog Kitab Elvith.id";
        } else {
            $lines[] = "• Status Pembayaran: *LUNAS*";
        }

        $lines[] = "";
        if ($mode === 'ready_pickup') {
            $lines[] = "Silakan menunjukkan nomor nota *#{$order->order_no}* kepada petugas saat pengambilan kitab. Terima kasih, semoga ilmunya bermanfaat dan barokah.";
        } else {
            $lines[] = "Terima kasih atas perhatian dan kerja samanya. Semoga ilmunya bermanfaat dan barokah. Wassalamu'alaikum Wr. Wb.";
        }

        return 'https://wa.me/' . $rawPhone . '?text=' . rawurlencode(implode("\n", $lines));
    }

    public function buildReceivableWhatsappUrl(KoperasiOrder $order): ?string
    {
        return $this->buildOrderWhatsappUrl($order, 'bill_reminder');
    }

    public function render()
    {
        if (!$this->canAccessAdminPanel()) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka halaman Manajemen Koperasi Kitab.');
        }

        if (!$this->canAccessTab($this->activeTab)) {
            $this->activeTab = $this->firstAllowedTab();
        }

        if ($this->activeTab === 'pos_orders' && $this->posSubTab === 'pos_cashier' && !$this->canManageOrders()) {
            $this->posSubTab = 'orders_list';
        }

        $allProducts = KoperasiProduct::query()->get();
        $totalProductsCount = $allProducts->count();
        $activeProductsCount = $allProducts->where('is_active', true)->count();
        $totalPhysicalStock = $allProducts->sum(fn($p) => max(0, (int) $p->stock));
        $totalStockSellingValue = $allProducts->sum(fn($p) => max(0, (int) $p->stock) * (float) $p->selling_price);
        $lowStockProducts = $allProducts->filter(fn($p) => $p->is_active && $p->isLowStock())->values();
        $outOfStockProducts = $allProducts->filter(fn($p) => $p->is_active && $p->isOutOfStock())->values();

        // Master Kategori / Fan Ilmu beserta hitungan jumlah kitab per kategori
        $productCountByCategory = $allProducts->groupBy('category')->map->count()->toArray();
        $masterCategories = KoperasiCategory::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $existingCategories = $allProducts->pluck('category')->filter()->unique()->values()->toArray();
        $allCategories = collect(array_merge($masterCategories->pluck('name')->toArray(), $existingCategories))
            ->unique()
            ->values()
            ->toArray();

        $query = KoperasiProduct::query();

        if (trim($this->search) !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                  ->orWhere('sku', 'like', $term)
                  ->orWhere('author', 'like', $term)
                  ->orWhere('category', 'like', $term)
                  ->orWhere('description', 'like', $term);
            });
        }

        if ($this->categoryFilter !== '') {
            $query->where('category', $this->categoryFilter);
        }

        if ($this->stockFilter === 'available') {
            $query->where('is_active', true)->whereColumn('stock', '>', 'min_stock_alert');
        } elseif ($this->stockFilter === 'low') {
            $query->where('is_active', true)->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock_alert');
        } elseif ($this->stockFilter === 'out') {
            $query->where('is_active', true)->where('stock', '<=', 0);
        } elseif ($this->stockFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $allowedPerPage = in_array($this->perPage, [8, 12, 24, 48, 100], true) ? $this->perPage : 12;

        $products = $query
            ->orderByRaw('CASE WHEN stock <= 0 THEN 0 WHEN stock <= min_stock_alert THEN 1 ELSE 2 END ASC')
            ->orderBy('category')
            ->orderBy('name')
            ->paginate($allowedPerPage);

        // ---------------------------------------------------------------------
        // Data Tahap 2: Antrean Cetak, Ringkasan Biaya Cetak & Kartu Stok
        // ---------------------------------------------------------------------
        $deficitsByProduct = KoperasiOrderItem::query()
            ->where('deficit_qty', '>', 0)
            ->whereHas('order', fn($q) => $q->whereIn('order_status', ['pending_confirm', 'waiting_print']))
            ->selectRaw('product_id, SUM(deficit_qty) as total_deficit, SUM(quantity) as total_ordered')
            ->groupBy('product_id')
            ->get()
            ->keyBy('product_id');

        $printQueueItems = $allProducts
            ->where('is_active', true)
            ->map(function (KoperasiProduct $p) use ($deficitsByProduct) {
                $defRow = $deficitsByProduct->get($p->id);
                $pendingDeficit = $defRow ? (int) $defRow->total_deficit : 0;
                $needsPrint = $p->isOutOfStock() || $p->isLowStock() || $pendingDeficit > 0;

                $targetSafeStock = max(15, ((int) $p->min_stock_alert) * 2);
                $shortfallToSafe = max(0, $targetSafeStock - max(0, (int) $p->stock));
                $recommendedPrintQty = $needsPrint ? max(10, $shortfallToSafe + $pendingDeficit) : 0;
                $estimatedPrintCost = $recommendedPrintQty * (float) $p->cost_price;

                return [
                    'product'               => $p,
                    'pending_deficit'       => $pendingDeficit,
                    'needs_print'           => $needsPrint,
                    'recommended_print_qty' => $recommendedPrintQty,
                    'estimated_print_cost'  => $estimatedPrintCost,
                ];
            });

        $needsPrintCount = $printQueueItems->where('needs_print', true)->count();
        $totalRecommendedPrintEks = $printQueueItems->where('needs_print', true)->sum('recommended_print_qty');
        $totalEstimatedPrintBudget = $printQueueItems->where('needs_print', true)->sum('estimated_print_cost');

        $filteredPrintQueue = $printQueueItems->filter(function (array $item) {
            if ($this->printQueueFilter === 'out_only') {
                return $item['product']->isOutOfStock() || $item['pending_deficit'] > 0;
            }
            if ($this->printQueueFilter === 'low_only') {
                return $item['product']->isLowStock();
            }
            if ($this->printQueueFilter === 'all_products') {
                return true;
            }
            return $item['needs_print'];
        })->sortBy(function (array $item) {
            if ($item['pending_deficit'] > 0) return 0;
            if ($item['product']->isOutOfStock()) return 1;
            if ($item['product']->isLowStock()) return 2;
            return 3;
        })->values();

        // Statistik Pengeluaran Biaya Cetak
        $monthStart = now()->startOfMonth()->toDateString();
        $thisMonthPrintCost = (float) KoperasiStockMovement::query()
            ->whereIn('type', ['restock_print', 'restock_buy'])
            ->where('movement_date', '>=', $monthStart)
            ->sum('total_cost');

        $allTimePrintCost = (float) KoperasiStockMovement::query()
            ->whereIn('type', ['restock_print', 'restock_buy'])
            ->sum('total_cost');

        $totalPrintBatchesCount = KoperasiStockMovement::query()
            ->whereIn('type', ['restock_print', 'restock_buy'])
            ->count();

        $totalDamagedBooksCount = abs((int) KoperasiStockMovement::query()
            ->where('type', 'adjustment_damage')
            ->sum('quantity'));

        // Query Tabel Riwayat Kartu Stok
        $movementQuery = KoperasiStockMovement::query()
            ->with(['product', 'creator'])
            ->orderByDesc('movement_date')
            ->orderByDesc('created_at');

        if ($this->movementTypeFilter !== '' && $this->movementTypeFilter !== 'all') {
            $movementQuery->where('type', $this->movementTypeFilter);
        }

        if ($this->movementProductFilter !== '') {
            $movementQuery->where('product_id', $this->movementProductFilter);
        }

        if (trim($this->movementSearch) !== '') {
            $mTerm = '%' . trim($this->movementSearch) . '%';
            $movementQuery->where(function ($q) use ($mTerm) {
                $q->where('movement_code', 'like', $mTerm)
                  ->orWhere('notes', 'like', $mTerm)
                  ->orWhereHas('product', function ($pq) use ($mTerm) {
                      $pq->where('name', 'like', $mTerm)
                         ->orWhere('sku', 'like', $mTerm);
                  });
            });
        }

        $stockMovements = $movementQuery->paginate(15, ['*'], 'stockPage');

        // Filter kandidat kitab untuk Searchable Select2 Picker di dalam Modal Batch Restock & Batch Opname
        $restockPickerResults = collect();
        if (trim($this->restockPickerSearch) !== '') {
            $needle = strtolower(trim($this->restockPickerSearch));
            $restockPickerResults = $allProducts->filter(function (KoperasiProduct $p) use ($needle) {
                return str_contains(strtolower($p->name), $needle)
                    || str_contains(strtolower($p->sku), $needle)
                    || str_contains(strtolower($p->category), $needle);
            })->take(12)->values();
        } else {
            $restockPickerResults = $allProducts
                ->reject(fn(KoperasiProduct $p) => isset($this->restockBatchItems[$p->id]))
                ->sortBy('stock')
                ->take(10)
                ->values();
        }

        $adjustPickerResults = collect();
        if (trim($this->adjustPickerSearch) !== '') {
            $needle = strtolower(trim($this->adjustPickerSearch));
            $adjustPickerResults = $allProducts->filter(function (KoperasiProduct $p) use ($needle) {
                return str_contains(strtolower($p->name), $needle)
                    || str_contains(strtolower($p->sku), $needle)
                    || str_contains(strtolower($p->category), $needle);
            })->take(12)->values();
        } else {
            $adjustPickerResults = $allProducts
                ->reject(fn(KoperasiProduct $p) => isset($this->adjustBatchItems[$p->id]))
                ->sortBy('name')
                ->take(10)
                ->values();
        }

        // ---------------------------------------------------------------------
        // Data Tahap 4A: Kasir POS, Antrean Pesanan Masuk & Multi-Cicilan
        // ---------------------------------------------------------------------
        $posProducts = $allProducts
            ->where('is_active', true)
            ->filter(function (KoperasiProduct $p) {
                if ($this->posCategoryFilter !== '' && $p->category !== $this->posCategoryFilter) {
                    return false;
                }
                if (trim($this->posSearch) !== '') {
                    $needle = strtolower(trim($this->posSearch));
                    return str_contains(strtolower($p->name), $needle)
                        || str_contains(strtolower($p->sku), $needle)
                        || str_contains(strtolower((string) $p->author), $needle)
                        || str_contains(strtolower($p->category), $needle);
                }
                return true;
            })
            ->sortBy('name')
            ->values();

        $allProductsById = $allProducts->keyBy('id');
        $posCartDetailed = [];
        $posSubtotal = 0.0;
        $posTotalEks = 0;
        $posTotalDeficit = 0;

        foreach ($this->posCart as $prodId => $qty) {
            /** @var KoperasiProduct|null $p */
            $p = $allProductsById->get($prodId);
            if (!$p) {
                continue;
            }
            $cleanQty = max(1, (int) $qty);
            $availStock = max(0, (int) $p->stock);
            $deficit = max(0, $cleanQty - $availStock);
            $lineSubtotal = $cleanQty * (float) $p->selling_price;

            $posSubtotal += $lineSubtotal;
            $posTotalEks += $cleanQty;
            $posTotalDeficit += $deficit;

            $posCartDetailed[] = [
                'product'       => $p,
                'qty'           => $cleanQty,
                'deficit_qty'   => $deficit,
                'line_subtotal' => $lineSubtotal,
            ];
        }

        $posParsedDiscount = min($posSubtotal, max(0.0, (float) preg_replace('/[^0-9.]/', '', $this->posDiscountAmount ?: '0')));
        $posGrandTotal = max(0.0, $posSubtotal - $posParsedDiscount);

        // Statistik Pesanan Masuk & Kasir
        $activeOrdersQueueCount = KoperasiOrder::query()
            ->whereIn('order_status', ['pending_confirm', 'waiting_print', 'ready_pickup'])
            ->count();

        $pendingPaymentVerifyCount = KoperasiPayment::query()
            ->where('status', 'pending_verification')
            ->whereHas('order', fn($q) => $q->where('order_status', '!=', 'cancelled'))
            ->count();

        $todayStart = now()->startOfDay();
        $todayOrdersQuery = KoperasiOrder::query()
            ->where('order_status', '!=', 'cancelled')
            ->where('ordered_at', '>=', $todayStart);
        $todayOrdersCount = (clone $todayOrdersQuery)->count();
        $todaySalesRevenue = (float) (clone $todayOrdersQuery)->sum('grand_total');

        // Query Daftar Pesanan Masuk & Transaksi Kasir
        $ordersQuery = KoperasiOrder::query()
            ->with(['items.product', 'payments'])
            ->orderByRaw("CASE WHEN order_status = 'pending_confirm' THEN 0 WHEN order_status = 'waiting_print' THEN 1 WHEN order_status = 'ready_pickup' THEN 2 WHEN order_status = 'completed' THEN 3 ELSE 4 END ASC")
            ->orderByDesc('ordered_at')
            ->orderByDesc('created_at');

        if ($this->orderStatusFilter === 'active_queue') {
            $ordersQuery->whereIn('order_status', ['pending_confirm', 'waiting_print', 'ready_pickup']);
        } elseif ($this->orderStatusFilter !== '' && $this->orderStatusFilter !== 'all') {
            $ordersQuery->where('order_status', $this->orderStatusFilter);
        }

        if ($this->orderPaymentFilter === 'needs_verification') {
            $ordersQuery->whereHas('payments', fn($pq) => $pq->where('status', 'pending_verification'));
        } elseif ($this->orderPaymentFilter !== '' && $this->orderPaymentFilter !== 'all') {
            $ordersQuery->where('payment_status', $this->orderPaymentFilter);
        }

        if ($this->orderSourceFilter !== '' && $this->orderSourceFilter !== 'all') {
            $ordersQuery->where('source', $this->orderSourceFilter);
        }

        if (trim($this->orderSearch) !== '') {
            $oTerm = '%' . trim($this->orderSearch) . '%';
            $ordersQuery->where(function ($q) use ($oTerm) {
                $q->where('order_no', 'like', $oTerm)
                  ->orWhere('buyer_name', 'like', $oTerm)
                  ->orWhere('buyer_unit', 'like', $oTerm)
                  ->orWhere('buyer_phone', 'like', $oTerm)
                  ->orWhere('notes', 'like', $oTerm);
            });
        }

        $allowedOrdersPerPage = in_array($this->ordersPerPage, [10, 12, 25, 50, 100], true) ? $this->ordersPerPage : 12;
        $ordersList = $ordersQuery->paginate($allowedOrdersPerPage, ['*'], 'ordersPage');

        $managingOrder = null;
        if ($this->showOrderManageModal && $this->managingOrderId) {
            $managingOrder = KoperasiOrder::with(['items.product', 'payments.receiver', 'handler'])->find($this->managingOrderId);
        }

        $orderEditPickerResults = collect();
        if (trim($this->orderEditPickerSearch) !== '') {
            $needle = strtolower(trim($this->orderEditPickerSearch));
            $orderEditPickerResults = $allProducts->where('is_active', true)->filter(function (KoperasiProduct $p) use ($needle) {
                return str_contains(strtolower($p->name), $needle)
                    || str_contains(strtolower($p->sku), $needle)
                    || str_contains(strtolower($p->category), $needle);
            })->take(10)->values();
        } else {
            $orderEditPickerResults = $allProducts
                ->where('is_active', true)
                ->reject(fn(KoperasiProduct $p) => isset($this->editOrderItems[$p->id]))
                ->sortBy('name')
                ->take(8)
                ->values();
        }

        // ---------------------------------------------------------------------
        // Data Tahap 4B: Buku Piutang & Laporan Kas Bersih Koperasi
        // ---------------------------------------------------------------------
        $allUnpaidOrdersBase = KoperasiOrder::query()
            ->where('order_status', '!=', 'cancelled')
            ->where('remaining_amount', '>', 0);

        $unpaidReceivablesCount = (clone $allUnpaidOrdersBase)->count();
        $totalReceivableAmount = (float) (clone $allUnpaidOrdersBase)->sum('remaining_amount');
        $completedUnpaidAmount = (float) (clone $allUnpaidOrdersBase)->where('order_status', 'completed')->sum('remaining_amount');
        $completedUnpaidCount = (clone $allUnpaidOrdersBase)->where('order_status', 'completed')->count();
        $overdueReceivablesCount = (clone $allUnpaidOrdersBase)->whereNotNull('due_date')->where('due_date', '<', now()->toDateString())->count();

        $receivableQuery = KoperasiOrder::query()
            ->with(['items', 'payments'])
            ->where('order_status', '!=', 'cancelled')
            ->where('remaining_amount', '>', 0)
            ->orderByRaw("CASE WHEN order_status = 'completed' THEN 0 ELSE 1 END ASC")
            ->orderBy('due_date')
            ->orderByDesc('remaining_amount');

        if ($this->receivableFilter === 'completed_unpaid') {
            $receivableQuery->where('order_status', 'completed');
        } elseif ($this->receivableFilter === 'overdue') {
            $receivableQuery->whereNotNull('due_date')->where('due_date', '<', now()->toDateString());
        }

        if ($this->receivableBuyerTypeFilter !== '' && $this->receivableBuyerTypeFilter !== 'all') {
            $receivableQuery->where('buyer_type', $this->receivableBuyerTypeFilter);
        }

        if (trim($this->receivableSearch) !== '') {
            $rTerm = '%' . trim($this->receivableSearch) . '%';
            $receivableQuery->where(function ($q) use ($rTerm) {
                $q->where('order_no', 'like', $rTerm)
                  ->orWhere('buyer_name', 'like', $rTerm)
                  ->orWhere('buyer_unit', 'like', $rTerm)
                  ->orWhere('buyer_phone', 'like', $rTerm);
            });
        }

        $allowedReceivablePerPage = in_array($this->receivablePerPage, [10, 25, 50, 100], true) ? $this->receivablePerPage : 10;
        $receivableOrders = $receivableQuery->paginate($allowedReceivablePerPage, ['*'], 'receivablePage');

        // Perhitungan Kas Bersih & Laba pada Periode Terpilih
        $dateFrom = $this->reportDateFrom ?: now()->startOfMonth()->toDateString();
        $dateTo = $this->reportDateTo ?: now()->endOfMonth()->toDateString();

        $periodPayments = KoperasiPayment::query()
            ->with(['order', 'receiver'])
            ->where('status', 'verified')
            ->whereBetween('payment_date', [$dateFrom, $dateTo])
            ->orderByDesc('payment_date')
            ->orderByDesc('created_at')
            ->get();

        $cashInTotal = (float) $periodPayments->sum('amount');
        $cashInTunai = (float) $periodPayments->where('payment_method', 'cash')->sum('amount');
        $cashInQris = (float) $periodPayments->where('payment_method', 'qris')->sum('amount');
        $cashInTransfer = (float) $periodPayments->where('payment_method', 'transfer')->sum('amount');

        $periodPrintMovements = KoperasiStockMovement::query()
            ->with('product')
            ->whereIn('type', ['restock_print', 'restock_buy'])
            ->whereBetween('movement_date', [$dateFrom, $dateTo])
            ->orderByDesc('movement_date')
            ->orderByDesc('created_at')
            ->get();

        $printCostOutPeriod = (float) $periodPrintMovements->sum('total_cost');
        $netCashFlowPeriod = $cashInTotal - $printCostOutPeriod;

        $periodOrders = KoperasiOrder::query()
            ->with('items')
            ->where('order_status', '!=', 'cancelled')
            ->whereBetween('ordered_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->get();

        $periodGrossSubtotal = (float) $periodOrders->sum('subtotal');
        $periodDiscountTotal = (float) $periodOrders->sum('discount_amount');
        $periodNetRevenue = (float) $periodOrders->sum('grand_total');

        $periodEstimatedCogs = 0.0;
        foreach ($periodOrders as $pOrd) {
            foreach ($pOrd->items as $pIt) {
                $periodEstimatedCogs += ((int) $pIt->quantity) * ((float) $pIt->cost_price);
            }
        }
        $periodEstimatedGrossProfit = $periodNetRevenue - $periodEstimatedCogs;

        return view('livewire.koperasi.koperasi-catalog-manager', [
            'products'                    => $products,
            'allProductsList'             => $allProducts->sortBy('name')->values(),
            'allCategories'               => $allCategories,
            'masterCategories'            => $masterCategories,
            'productCountByCategory'      => $productCountByCategory,
            'totalProductsCount'          => $totalProductsCount,
            'activeProductsCount'         => $activeProductsCount,
            'totalPhysicalStock'          => $totalPhysicalStock,
            'totalStockSellingValue'      => $totalStockSellingValue,
            'lowStockCount'               => $lowStockProducts->count(),
            'outOfStockCount'             => $outOfStockProducts->count(),
            'lowStockProducts'            => $lowStockProducts,
            'outOfStockProducts'          => $outOfStockProducts,
            'canViewCatalog'              => $this->canViewCatalog(),
            'canManage'                   => $this->canManageProducts(),
            'canManageStock'              => $this->canManageStock(),
            'canViewOrders'               => $this->canViewOrders(),
            'canManageOrders'             => $this->canManageOrders(),
            'canViewFinance'              => $this->canViewFinance(),
            'canManageSettings'           => $this->canManageSettings(),
            'canViewCostPrice'            => $this->canViewCostPrice(),
            // Tahap 2 Data
            'filteredPrintQueue'          => $filteredPrintQueue,
            'needsPrintCount'             => $needsPrintCount,
            'totalRecommendedPrintEks'    => $totalRecommendedPrintEks,
            'totalEstimatedPrintBudget'   => $totalEstimatedPrintBudget,
            'thisMonthPrintCost'          => $thisMonthPrintCost,
            'allTimePrintCost'            => $allTimePrintCost,
            'totalPrintBatchesCount'      => $totalPrintBatchesCount,
            'totalDamagedBooksCount'      => $totalDamagedBooksCount,
            'stockMovements'              => $stockMovements,
            'restockPickerResults'        => $restockPickerResults,
            'adjustPickerResults'         => $adjustPickerResults,
            // Tahap 4A Data (Kasir POS & Pesanan Masuk)
            'posProducts'                 => $posProducts,
            'posCartDetailed'             => $posCartDetailed,
            'posSubtotal'                 => $posSubtotal,
            'posTotalEks'                 => $posTotalEks,
            'posTotalDeficit'             => $posTotalDeficit,
            'posParsedDiscount'           => $posParsedDiscount,
            'posGrandTotal'               => $posGrandTotal,
            'activeOrdersQueueCount'      => $activeOrdersQueueCount,
            'pendingPaymentVerifyCount'   => $pendingPaymentVerifyCount,
            'todayOrdersCount'            => $todayOrdersCount,
            'todaySalesRevenue'           => $todaySalesRevenue,
            'ordersList'                  => $ordersList,
            'managingOrder'               => $managingOrder,
            'orderEditPickerResults'      => $orderEditPickerResults,
            // Tahap 4B Data (Buku Piutang & Laporan Kas Bersih)
            'unpaidReceivablesCount'      => $unpaidReceivablesCount,
            'totalReceivableAmount'       => $totalReceivableAmount,
            'completedUnpaidAmount'       => $completedUnpaidAmount,
            'completedUnpaidCount'        => $completedUnpaidCount,
            'overdueReceivablesCount'     => $overdueReceivablesCount,
            'receivableOrders'            => $receivableOrders,
            'cashInTotal'                 => $cashInTotal,
            'cashInTunai'                 => $cashInTunai,
            'cashInQris'                  => $cashInQris,
            'cashInTransfer'              => $cashInTransfer,
            'printCostOutPeriod'          => $printCostOutPeriod,
            'netCashFlowPeriod'           => $netCashFlowPeriod,
            'periodOrdersCount'           => $periodOrders->count(),
            'periodGrossSubtotal'         => $periodGrossSubtotal,
            'periodDiscountTotal'         => $periodDiscountTotal,
            'periodNetRevenue'            => $periodNetRevenue,
            'periodEstimatedCogs'         => $periodEstimatedCogs,
            'periodEstimatedGrossProfit'  => $periodEstimatedGrossProfit,
            'recentVerifiedPayments'      => $periodPayments->take(8),
            'recentPrintExpenses'         => $periodPrintMovements->take(8),
        ])->layout('layouts.app');
    }
}
