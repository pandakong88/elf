<?php

namespace App\Livewire\Koperasi;

use App\Livewire\Concerns\SendsToast;
use App\Modules\Kepengasuhan\Models\Dormitory;
use App\Modules\Koperasi\Models\KoperasiCategory;
use App\Modules\Koperasi\Models\KoperasiOrder;
use App\Modules\Koperasi\Models\KoperasiOrderItem;
use App\Modules\Koperasi\Models\KoperasiPayment;
use App\Modules\Koperasi\Models\KoperasiProduct;
use App\Modules\Koperasi\Models\KoperasiSetting;
use App\Modules\Koperasi\Services\KoperasiImageService;
use App\Modules\Madrasah\Models\MadrasahKelas;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class PublicKoperasiCatalog extends Component
{
    use SendsToast, WithFileUploads, WithPagination;

    // Tab Utama: 'catalog' | 'my_orders'
    public string $activeTab = 'catalog';
    public string $viewMode = 'grid'; // 'grid' (2 kolom HP / 4 kolom Desktop) | 'list'

    // Filter Etalase Katalog
    public string $search = '';
    public string $categoryFilter = '';
    public array $selectedCategories = [];
    public string $availabilityFilter = 'all'; // 'all' | 'ready' | 'preorder'
    public int $perPage = 12;

    // Keranjang Belanja (Disimpan di Session agar tidak hilang saat redirect Login)
    // Format: [productId => qty]
    public array $cart = [];
    public bool $showCartModal = false;
    public int $cartStep = 1; // 1 = Review Keranjang, 2 = Form Checkout

    // Form Checkout (Untuk Pengguna Login maupun Pengunjung Umum via WA)
    public string $buyerName = '';
    public string $buyerType = 'santri_putri'; // 'santri_putri' | 'santri_putra' | 'pengurus' | 'umum'
    public string $buyerUnit = '';
    public string $buyerPhone = '';
    public string $plannedPaymentMethod = 'cash'; // 'cash' | 'qris' | 'transfer'
    public string $orderNotes = '';

    // Modal Detail Kitab & Lightbox 3 Foto
    public bool $showDetailModal = false;
    public ?KoperasiProduct $detailProduct = null;
    public array $detailPhotos = [];
    public int $detailPhotoIndex = 0;
    public int $detailInputQty = 1;

    // Modal Detail Pesanan Saya & Upload Bukti Bayar / Cicilan (QRIS / Transfer)
    public bool $showOrderDetailModal = false;
    public ?string $viewingOrderId = null;
    public bool $showUploadPaymentModal = false;
    public ?string $payingOrderId = null;
    public string $payMethod = 'qris'; // 'qris' | 'transfer'
    public string $payAmount = '';
    public string $payNotes = '';
    public $payProofUpload = null;

    // Filter & Pencarian Tab "Pesanan & Tagihan Saya"
    public string $myOrderSearch = '';
    public string $myOrderStatusFilter = 'all'; // 'all' | 'unpaid_active' | 'processing' | 'ready_pickup' | 'completed' | 'cancelled'
    public string $myOrderPaymentFilter = 'all'; // 'all' | 'unpaid' | 'partial' | 'pending_verification' | 'paid'
    public string $myOrderSort = 'newest'; // 'newest' | 'unpaid_first' | 'highest_bill' | 'oldest'
    public bool $showQrisPreviewModal = false;

    // Modal Konfirmasi Batalkan Pesanan
    public bool $showCancelOrderModal = false;
    public ?string $cancellingOrderId = null;
    public string $cancellingOrderNo = '';

    protected $queryString = [
        'activeTab'          => ['except' => 'catalog'],
        'search'             => ['except' => ''],
        'availabilityFilter' => ['except' => 'all'],
        'myOrderStatusFilter'=> ['except' => 'all'],
    ];

    public function mount(): void
    {
        $savedCart = session()->get('koperasi_cart', []);
        if (is_array($savedCart)) {
            $this->cart = array_filter(
                array_map('intval', $savedCart),
                fn(int $qty) => $qty > 0
            );
        }

        if (auth()->check()) {
            $user = auth()->user();
            $this->buyerName = $user->name;
            $this->buyerPhone = (string) ($user->person?->phone ?? '');

            if ($user->hasAnyRole(['sekretaris-putri', 'bendahara-putri', 'lurah-putri']) || $user->person?->gender === 'P') {
                $this->buyerType = 'santri_putri';
            } elseif ($user->hasAnyRole(['sekretaris-putra', 'bendahara-putra', 'lurah-putra'])) {
                $this->buyerType = 'santri_putra';
            } else {
                $this->buyerType = 'pengurus';
            }
        } else {
            $this->buyerType = 'umum';
            if ($this->activeTab === 'my_orders') {
                $this->activeTab = 'catalog';
            }
        }
    }

    public function canCheckoutSystem(): bool
    {
        if (!auth()->check()) {
            return false;
        }

        $user = auth()->user();
        return $user->hasAnyRole([
            'super-admin',
            'pengasuh',
            'manajemen',
            'pengurus-koperasi',
            'admin-koperasi',
            'pemesan-koperasi',
            'sekretaris-putri',
            'sekretaris-putra',
            'bendahara-putri',
            'bendahara-putra',
            'ketua-madrasah',
            'guru',
            'musyrif',
        ]) || $user->can('order-koperasi') || $user->can('view-produk') || $user->can('create-penjualan');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function toggleCategorySelection(string $category): void
    {
        if (in_array($category, $this->selectedCategories, true)) {
            $this->selectedCategories = array_values(array_diff($this->selectedCategories, [$category]));
        } else {
            $this->selectedCategories[] = $category;
        }
        $this->resetPage();
    }

    public function clearSelectedCategories(): void
    {
        $this->selectedCategories = [];
        $this->categoryFilter = '';
        $this->resetPage();
    }

    public function prevDetailPhoto(): void
    {
        $count = count($this->detailPhotos);
        if ($count > 1) {
            $this->detailPhotoIndex = ($this->detailPhotoIndex - 1 + $count) % $count;
        }
    }

    public function nextDetailPhoto(): void
    {
        $count = count($this->detailPhotos);
        if ($count > 1) {
            $this->detailPhotoIndex = ($this->detailPhotoIndex + 1) % $count;
        }
    }

    public function updatingAvailabilityFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function switchTab(string $tab): void
    {
        if ($tab === 'my_orders' && !auth()->check()) {
            $this->goToLoginForCheckout();
            return;
        }
        $this->activeTab = $tab;
    }

    // -------------------------------------------------------------------------
    // Manajemen Keranjang Belanja (Mendukung Ketik Jumlah Partai Besar / Pre-Order)
    // -------------------------------------------------------------------------

    protected function persistCart(): void
    {
        $this->cart = array_filter(
            array_map('intval', $this->cart),
            fn(int $qty) => $qty > 0
        );
        session()->put('koperasi_cart', $this->cart);
    }

    public function addToCart(string $productId, int $addQty = 1): void
    {
        $product = KoperasiProduct::where('is_active', true)->find($productId);
        if (!$product) {
            $this->toastError('Kitab tidak ditemukan atau sedang tidak aktif.');
            return;
        }

        $current = (int) ($this->cart[$productId] ?? 0);
        $newQty = max(1, min(5000, $current + $addQty));
        $this->cart[$productId] = $newQty;
        $this->persistCart();

        $deficit = max(0, $newQty - max(0, (int) $product->stock));
        if ($deficit > 0) {
            $this->toastInfo("'{$product->name}' ({$newQty} {$product->unit}) masuk keranjang. Catatan: {$deficit} {$product->unit} akan diproses sebagai Pre-Order Cetak.");
        } else {
            $this->toastSuccess("'{$product->name}' ({$newQty} {$product->unit}) ditambahkan ke keranjang pesanan.");
        }
    }

    public function incrementCartQty(string $productId): void
    {
        $current = (int) ($this->cart[$productId] ?? 0);
        $this->cart[$productId] = min(5000, $current + 1);
        $this->persistCart();
    }

    public function decrementCartQty(string $productId): void
    {
        $current = (int) ($this->cart[$productId] ?? 0);
        if ($current <= 1) {
            unset($this->cart[$productId]);
        } else {
            $this->cart[$productId] = $current - 1;
        }
        $this->persistCart();
    }

    public function updateCartQty(string $productId, $value): void
    {
        $qty = (int) $value;
        if ($qty <= 0) {
            unset($this->cart[$productId]);
        } else {
            $this->cart[$productId] = min(5000, $qty);
        }
        $this->persistCart();
    }

    public function removeFromCart(string $productId): void
    {
        unset($this->cart[$productId]);
        $this->persistCart();
        $this->toastInfo('Kitab dihapus dari keranjang.');
    }

    public function openCartDrawer(int $step = 1): void
    {
        $this->cartStep = empty($this->cart) ? 1 : $step;
        $this->showCartModal = true;
    }

    public function clearCart(): void
    {
        $this->cart = [];
        session()->forget('koperasi_cart');
        $this->cartStep = 1;
        $this->showCartModal = false;
        $this->toastInfo('Keranjang pesanan telah dikosongkan.');
    }

    // -------------------------------------------------------------------------
    // Modal Detail Kitab & Lightbox 3 Foto
    // -------------------------------------------------------------------------

    public function openDetailModal(string $productId): void
    {
        $product = KoperasiProduct::where('is_active', true)->findOrFail($productId);
        $this->detailProduct = $product;
        $this->detailPhotos = $product->all_photos;
        $this->detailPhotoIndex = 0;
        $this->detailInputQty = max(1, (int) ($this->cart[$productId] ?? 1));
        $this->showDetailModal = true;
    }

    public function saveDetailQtyToCart(): void
    {
        if (!$this->detailProduct) {
            return;
        }
        $qty = max(1, min(5000, (int) $this->detailInputQty));
        $this->cart[$this->detailProduct->id] = $qty;
        $this->persistCart();
        $this->showDetailModal = false;

        $this->toastSuccess("'{$this->detailProduct->name}' ({$qty} {$this->detailProduct->unit}) disimpan di keranjang.");
    }

    // -------------------------------------------------------------------------
    // Alur Checkout: Login Akun Elvith vs WhatsApp Admin (Umum)
    // -------------------------------------------------------------------------

    public function goToLoginForCheckout()
    {
        $this->persistCart();
        session()->put('url.intended', route('koperasi.public-catalog'));
        return redirect()->route('login');
    }

    protected function generateNextOrderNo(): string
    {
        $prefix = 'KOP-' . now()->format('Ym') . '-';
        $lastOrder = KoperasiOrder::withTrashed()
            ->where('order_no', 'like', $prefix . '%')
            ->orderByDesc('order_no')
            ->first();

        $nextSeq = 1;
        if ($lastOrder && preg_match('/-(\d+)$/', $lastOrder->order_no, $m)) {
            $nextSeq = ((int) $m[1]) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $exists = KoperasiOrder::withTrashed()->where('order_no', $candidate)->exists();
            $nextSeq++;
        } while ($exists);

        return $candidate;
    }

    public function submitAuthenticatedOrder(): void
    {
        if (!auth()->check()) {
            $this->toastError('Silakan login menggunakan akun Elvith terlebih dahulu untuk melakukan checkout.');
            return;
        }

        if (!$this->canCheckoutSystem()) {
            $this->toastError('Akun Anda belum memiliki wewenang pemesanan koperasi (order-koperasi). Silakan hubungi Admin.');
            return;
        }

        if (empty($this->cart)) {
            $this->toastError('Keranjang pesanan Anda masih kosong.');
            return;
        }

        $this->validate([
            'buyerName'  => 'required|string|max:255',
            'buyerType'  => 'required|in:santri_putri,santri_putra,pengurus,umum',
            'buyerUnit'  => 'required|string|max:150',
            'buyerPhone' => 'nullable|string|max:30',
            'orderNotes' => 'nullable|string|max:1000',
        ], [
            'buyerName.required' => 'Nama Pemesan / Koordinator wajib diisi.',
            'buyerUnit.required' => 'Asrama / Komplek / Kelas pemesan wajib diisi (misal: Komplek Putri Al-Fath / Kelas 2 Ula).',
        ]);

        $products = KoperasiProduct::where('is_active', true)
            ->whereIn('id', array_keys($this->cart))
            ->get()
            ->keyBy('id');

        if ($products->isEmpty()) {
            $this->toastError('Kitab di keranjang tidak valid.');
            return;
        }

        $createdOrder = null;

        DB::transaction(function () use ($products, &$createdOrder) {
            $orderNo = $this->generateNextOrderNo();
            $subtotal = 0.0;
            $hasPreOrderDeficit = false;
            $itemsPayload = [];

            foreach ($this->cart as $prodId => $qty) {
                /** @var KoperasiProduct|null $prod */
                $prod = $products->get($prodId);
                if (!$prod || $qty <= 0) {
                    continue;
                }

                $qtyInt = (int) $qty;
                $availableStock = max(0, (int) $prod->stock);
                $deficitQty = max(0, $qtyInt - $availableStock);
                if ($deficitQty > 0) {
                    $hasPreOrderDeficit = true;
                }

                $unitPrice = (float) $prod->selling_price;
                $lineSubtotal = $qtyInt * $unitPrice;
                $subtotal += $lineSubtotal;

                $itemsPayload[] = [
                    'product_id'            => $prod->id,
                    'product_name_snapshot' => $prod->name,
                    'quantity'              => $qtyInt,
                    'deficit_qty'           => $deficitQty,
                    'cost_price'            => (float) $prod->cost_price,
                    'unit_price'            => $unitPrice,
                    'subtotal'              => $lineSubtotal,
                    'notes'                 => $deficitQty > 0
                        ? "Stok Tersedia: {$availableStock} {$prod->unit}, Butuh Cetak: {$deficitQty} {$prod->unit}"
                        : null,
                ];
            }

            $combinedNotes = trim($this->orderNotes) ?: null;

            $createdOrder = KoperasiOrder::create([
                'order_no'         => $orderNo,
                'source'           => 'online',
                'user_id'          => auth()->id(),
                'person_id'        => auth()->user()->person_id,
                'buyer_name'       => trim($this->buyerName),
                'buyer_type'       => $this->buyerType,
                'buyer_unit'       => trim($this->buyerUnit),
                'buyer_phone'      => trim($this->buyerPhone) ?: null,
                'subtotal'         => $subtotal,
                'discount_amount'  => 0,
                'grand_total'      => $subtotal,
                'paid_amount'      => 0,
                'remaining_amount' => $subtotal,
                'order_status'     => $hasPreOrderDeficit ? 'waiting_print' : 'pending_confirm',
                'payment_status'   => 'unpaid',
                'stock_deducted'   => false,
                'ordered_at'       => now(),
                'notes'            => $combinedNotes,
            ]);

            foreach ($itemsPayload as $itemData) {
                $itemData['order_id'] = $createdOrder->id;
                KoperasiOrderItem::create($itemData);
            }
        });

        // Kosongkan keranjang setelah berhasil checkout
        $this->cart = [];
        session()->forget('koperasi_cart');
        $this->cartStep = 1;
        $this->showCartModal = false;
        $this->orderNotes = '';

        if ($createdOrder) {
            $this->activeTab = 'my_orders';
            $this->viewingOrderId = $createdOrder->id;
            $this->showOrderDetailModal = true;
            $this->toastSuccess("Pesanan #{$createdOrder->order_no} berhasil dikirim ke Admin Koperasi!");
        }
    }

    // -------------------------------------------------------------------------
    // Tab 2: Pesanan & Tagihan Saya (Filter, Detail, Upload Bukti, Repeat Order, Batal)
    // -------------------------------------------------------------------------

    public function resetMyOrderFilters(): void
    {
        $this->myOrderSearch = '';
        $this->myOrderStatusFilter = 'all';
        $this->myOrderPaymentFilter = 'all';
        $this->myOrderSort = 'newest';
    }

    public function setQuickPayAmount(string $mode): void
    {
        if (!auth()->check() || !$this->payingOrderId) {
            return;
        }

        $order = KoperasiOrder::where('user_id', auth()->id())->find($this->payingOrderId);
        if (!$order) {
            return;
        }

        $remaining = max(0.0, (float) $order->remaining_amount);
        if ($mode === 'half') {
            $half = max(1000, (int) round($remaining / 2));
            $this->payAmount = (string) $half;
        } else {
            $this->payAmount = (string) ((int) round($remaining));
        }
    }

    public function reorderFromPastOrder(string $orderId): void
    {
        if (!auth()->check()) {
            return;
        }

        $order = KoperasiOrder::with('items.product')
            ->where('user_id', auth()->id())
            ->findOrFail($orderId);

        $addedTitles = 0;
        foreach ($order->items as $item) {
            $prod = $item->product;
            if (!$prod || !$prod->is_active) {
                continue;
            }
            $current = (int) ($this->cart[$prod->id] ?? 0);
            $this->cart[$prod->id] = min(5000, $current + max(1, (int) $item->quantity));
            $addedTitles++;
        }

        if ($addedTitles === 0) {
            $this->toastError('Kitab pada pesanan tersebut saat ini sedang tidak aktif di katalog.');
            return;
        }

        $this->persistCart();
        $this->showOrderDetailModal = false;
        $this->showCartModal = true;
        $this->cartStep = 1;
        $this->toastSuccess("{$addedTitles} judul kitab dari pesanan #{$order->order_no} berhasil disalin ke keranjang.");
    }

    public function openOrderDetail(string $orderId): void
    {
        if (!auth()->check()) {
            return;
        }

        $order = KoperasiOrder::where('user_id', auth()->id())->findOrFail($orderId);
        $this->viewingOrderId = $order->id;
        $this->showOrderDetailModal = true;
    }

    public function buildBuyerOrderWhatsappUrl(KoperasiOrder $ord, array $settings = [], string $waNumber = ''): string
    {
        if ($waNumber === '') {
            $waNumber = preg_replace('/[^0-9]/', '', (string) ($settings['whatsapp_admin'] ?? '6281234567890'));
            if (str_starts_with($waNumber, '0')) {
                $waNumber = '62' . substr($waNumber, 1);
            } elseif (!str_starts_with($waNumber, '62')) {
                $waNumber = '62' . $waNumber;
            }
        }

        $adminName = $settings['admin_contact_name'] ?? 'Admin Koperasi Kitab';
        $koperasiName = $settings['koperasi_name'] ?? 'Koperasi Kitab Pondok Pesantren Al-Fithroh';
        $pickupLoc = $settings['pickup_location'] ?? 'Kantor Koperasi Kitab';

        $pendingPayments = $ord->payments->where('status', 'pending_verification');
        $pendingCount = $pendingPayments->count();
        $pendingAmount = (float) $pendingPayments->sum('amount');

        // Tentukan kalimat pembuka otomatis sesuai kondisi pesanan saat ini
        if ($pendingCount > 0) {
            $headerTitle = "*KONFIRMASI BUKTI PEMBAYARAN KITAB*";
            $introLine = "Saya telah mengunggah bukti pembayaran/cicilan sebesar *Rp " . number_format($pendingAmount, 0, ',', '.') . "* untuk pesanan berikut. Mohon bantuannya untuk diverifikasi:";
        } elseif ($ord->order_status === 'ready_pickup') {
            $headerTitle = "*KONFIRMASI PENGAMBILAN KITAB*";
            $introLine = "Terkait pesanan kitab saya yang sudah berstatus *Siap Diambil*, saya ingin mengonfirmasi pengambilan kitab di *{$pickupLoc}*:";
        } elseif ($ord->order_status === 'waiting_print') {
            $headerTitle = "*TANYA PROGRES CETAK KITAB (PRE-ORDER)*";
            $introLine = "Saya ingin menanyakan perkembangan proses pencetakan kitab (Pre-Order) untuk pesanan berikut:";
        } else {
            $headerTitle = "*KONFIRMASI PESANAN KITAB*";
            $introLine = "Saya ingin mengonfirmasi pesanan kitab yang telah saya buat di Katalog Online *{$koperasiName}*:";
        }

        $statusLabel = match ($ord->order_status) {
            'pending_confirm' => 'Menunggu Konfirmasi',
            'waiting_print'   => 'Proses Cetak (Pre-Order)',
            'ready_pickup'    => 'Siap Diambil',
            'completed'       => 'Selesai / Sudah Diambil',
            'cancelled'       => 'Dibatalkan',
            default           => $ord->order_status,
        };

        $lines = [
            "Assalamu'alaikum Wr. Wb. *{$adminName}*,",
            "",
            $headerTitle,
            $introLine,
            "",
            "*Data Pesanan:*",
            "• No. Nota: *#{$ord->order_no}*",
            "• Pemesan: *{$ord->buyer_name}*" . ($ord->buyer_unit ? " ({$ord->buyer_unit})" : ""),
            "• Tanggal: " . ($ord->ordered_at ? $ord->ordered_at->format('d/m/Y H:i') : '-'),
            "• Status Barang: *{$statusLabel}*",
            "",
            "*Rincian Kitab (" . $ord->items->count() . " Judul / " . (int) $ord->items->sum('quantity') . " Eks):*",
        ];

        foreach ($ord->items as $idx => $it) {
            $poTag = (int) $it->deficit_qty > 0 ? " _(termasuk {$it->deficit_qty} Eks Pre-Order)_" : "";
            $lines[] = ($idx + 1) . ". {$it->product_name_snapshot} — *{$it->quantity} Eks* (Rp " . number_format((float) $it->subtotal, 0, ',', '.') . ")" . $poTag;
        }

        $lines[] = "";
        $lines[] = "*Ringkasan Tagihan:*";
        $lines[] = "• Total Tagihan: *Rp " . number_format((float) $ord->grand_total, 0, ',', '.') . "*";
        if ((float) $ord->paid_amount > 0) {
            $lines[] = "• Sudah Terverifikasi: *Rp " . number_format((float) $ord->paid_amount, 0, ',', '.') . "*";
        }
        if ($pendingCount > 0) {
            $lines[] = "• Menunggu Verifikasi: *Rp " . number_format($pendingAmount, 0, ',', '.') . "* ({$pendingCount} bukti)";
        }
        $lines[] = "• Sisa Tagihan: *Rp " . number_format((float) $ord->remaining_amount, 0, ',', '.') . "*";
        $lines[] = "";
        $lines[] = "Terima kasih atas bantuannya. Wassalamu'alaikum Wr. Wb.";

        return 'https://wa.me/' . $waNumber . '?text=' . rawurlencode(implode("\n", $lines));
    }

    public function openUploadPaymentModal(string $orderId): void
    {
        if (!auth()->check()) {
            return;
        }

        $order = KoperasiOrder::where('user_id', auth()->id())->findOrFail($orderId);
        if ((float) $order->remaining_amount <= 0) {
            $this->toastInfo('Nota pesanan ini sudah lunas.');
            return;
        }

        $this->resetValidation();
        $this->payingOrderId = $order->id;
        $this->payMethod = 'qris';
        $this->payAmount = (string) ((int) round((float) $order->remaining_amount));
        $this->payNotes = '';
        $this->payProofUpload = null;
        $this->showUploadPaymentModal = true;
    }

    public function submitPaymentProof(): void
    {
        if (!auth()->check() || !$this->payingOrderId) {
            return;
        }

        $order = KoperasiOrder::where('user_id', auth()->id())->findOrFail($this->payingOrderId);

        $this->validate([
            'payMethod'      => 'required|in:qris,transfer',
            'payAmount'      => 'required|numeric|min:1000|max:' . ((float) $order->remaining_amount + 1000000),
            'payProofUpload' => 'required|image|max:5120',
            'payNotes'       => 'nullable|string|max:500',
        ], [
            'payAmount.required'      => 'Nominal pembayaran/cicilan wajib diisi.',
            'payAmount.min'           => 'Nominal pembayaran minimal Rp 1.000.',
            'payProofUpload.required' => 'Foto bukti pembayaran QRIS / Transfer wajib diunggah.',
            'payProofUpload.image'    => 'Bukti pembayaran harus berupa file gambar (JPG/PNG/WebP).',
        ]);

        // Kompres bukti bayar ke WebP
        $comp = KoperasiImageService::compressAndStore(
            $this->payProofUpload,
            'koperasi/payments',
            $order->order_no . '-bukti'
        );

        $paymentNo = 'PAY-KOP-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(3));

        KoperasiPayment::create([
            'order_id'       => $order->id,
            'payment_no'     => $paymentNo,
            'amount'         => (float) $this->payAmount,
            'payment_method' => $this->payMethod,
            'proof_path'     => $comp['path'],
            'status'         => 'pending_verification',
            'payment_date'   => now()->toDateString(),
            'submitted_by'   => auth()->id(),
            'notes'          => trim($this->payNotes) ?: 'Bukti pembayaran diunggah oleh pemesan via Katalog Web.',
        ]);

        $this->showUploadPaymentModal = false;
        $this->payProofUpload = null;
        $this->viewingOrderId = $order->id;
        $this->showOrderDetailModal = true;

        $this->toastSuccess("Bukti pembayaran Rp " . number_format((float) $this->payAmount, 0, ',', '.') . " untuk pesanan #{$order->order_no} berhasil dikirim dan menunggu verifikasi Admin Koperasi.");
    }

    public function confirmCancelMyOrder(string $orderId): void
    {
        if (!auth()->check()) {
            return;
        }

        $order = KoperasiOrder::where('user_id', auth()->id())->findOrFail($orderId);
        if (!in_array($order->order_status, ['pending_confirm', 'waiting_print'], true) || (float) $order->paid_amount > 0) {
            $this->toastError('Pesanan yang sudah disiapkan/diambil atau sudah memiliki pembayaran tidak dapat dibatalkan sendiri. Hubungi Admin Koperasi.');
            return;
        }

        $this->cancellingOrderId = $order->id;
        $this->cancellingOrderNo = $order->order_no;
        $this->showCancelOrderModal = true;
    }

    public function executeCancelMyOrder(): void
    {
        if (!auth()->check() || !$this->cancellingOrderId) {
            return;
        }

        $order = KoperasiOrder::where('user_id', auth()->id())->findOrFail($this->cancellingOrderId);
        if (!in_array($order->order_status, ['pending_confirm', 'waiting_print'], true) || (float) $order->paid_amount > 0) {
            $this->showCancelOrderModal = false;
            return;
        }

        DB::transaction(function () use ($order) {
            $order->items()->update(['deficit_qty' => 0]);
            $order->update([
                'order_status' => 'cancelled',
                'notes'        => trim($order->notes . ' [Dibatalkan oleh pemesan pada ' . now()->format('d/m/Y H:i') . ']'),
            ]);
        });

        $this->showCancelOrderModal = false;
        $this->showOrderDetailModal = false;
        $this->toastInfo("Pesanan #{$order->order_no} telah dibatalkan.");
    }

    public function render()
    {
        $settings = KoperasiSetting::getAllSettings();

        $allActiveProducts = KoperasiProduct::where('is_active', true)->get();
        $masterCategories = KoperasiCategory::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $existingCats = $allActiveProducts->pluck('category')->filter()->unique()->values()->toArray();
        $categories = collect(array_merge($masterCategories->pluck('name')->toArray(), $existingCats))
            ->unique()
            ->values()
            ->toArray();

        // Query produk di etalase publik
        $query = KoperasiProduct::where('is_active', true);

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

        if (!empty($this->selectedCategories)) {
            $query->whereIn('category', $this->selectedCategories);
        }

        if ($this->availabilityFilter === 'ready') {
            $query->where('stock', '>', 0);
        } elseif ($this->availabilityFilter === 'preorder') {
            $query->where('stock', '<=', 0);
        }

        $allowedPerPage = in_array($this->perPage, [8, 12, 24, 48, 100], true) ? $this->perPage : 12;
        $products = $query
            ->orderBy('category')
            ->orderBy('name')
            ->paginate($allowedPerPage);

        // Detail isi keranjang
        $cartProducts = $allActiveProducts->whereIn('id', array_keys($this->cart))->keyBy('id');
        $cartDetails = [];
        $cartTotalTitles = 0;
        $cartTotalEks = 0;
        $cartTotalDeficit = 0;
        $cartTotalPrice = 0.0;

        foreach ($this->cart as $prodId => $qty) {
            /** @var KoperasiProduct|null $cp */
            $cp = $cartProducts->get($prodId);
            if (!$cp || $qty <= 0) {
                continue;
            }
            $qtyInt = (int) $qty;
            $avail = max(0, (int) $cp->stock);
            $readyPart = min($qtyInt, $avail);
            $deficitPart = max(0, $qtyInt - $avail);
            $lineTotal = $qtyInt * (float) $cp->selling_price;

            $cartDetails[] = [
                'product'      => $cp,
                'qty'          => $qtyInt,
                'ready_part'   => $readyPart,
                'deficit_part' => $deficitPart,
                'line_total'   => $lineTotal,
            ];

            $cartTotalTitles++;
            $cartTotalEks += $qtyInt;
            $cartTotalDeficit += $deficitPart;
            $cartTotalPrice += $lineTotal;
        }

        // Bangun URL WhatsApp otomatis untuk pengunjung umum yang tidak punya akun Elvith
        $waNumber = preg_replace('/[^0-9]/', '', (string) ($settings['whatsapp_admin'] ?? '6281234567890'));
        if (str_starts_with($waNumber, '0')) {
            $waNumber = '62' . substr($waNumber, 1);
        } elseif (!str_starts_with($waNumber, '62')) {
            $waNumber = '62' . $waNumber;
        }

        $waLines = [
            "Assalamu'alaikum Wr. Wb. *" . ($settings['admin_contact_name'] ?? 'Admin Koperasi Kitab') . "*,",
            "",
            "*PEMESANAN KITAB BARU (KATALOG ONLINE)*",
            "*" . ($settings['koperasi_name'] ?? 'Koperasi Kitab Pondok Pesantren Al-Fithroh') . "*",
            "",
            "*Data Pemesan:*",
            "• Nama: *" . (trim($this->buyerName) !== '' ? trim($this->buyerName) : 'Pembeli Umum') . "*",
        ];
        if (trim($this->buyerUnit) !== '') {
            $waLines[] = "• Komplek / Instansi: *" . trim($this->buyerUnit) . "*";
        }
        if (trim($this->buyerPhone) !== '') {
            $waLines[] = "• No. WhatsApp: *" . trim($this->buyerPhone) . "*";
        }
        $waLines[] = "• Waktu Pesan: " . now()->format('d/m/Y H:i') . " WIB";
        $waLines[] = "";
        $waLines[] = "*Daftar Kitab yang Dipesan:*";

        foreach ($cartDetails as $idx => $cd) {
            /** @var KoperasiProduct $cp */
            $cp = $cd['product'];
            $statusNote = $cd['deficit_part'] > 0
                ? " _(Ready: {$cd['ready_part']}, Pre-Order Cetak: {$cd['deficit_part']} {$cp->unit})_"
                : " _(Ready Stock)_";
            $waLines[] = ($idx + 1) . ". *[{$cp->sku}] {$cp->name}*";
            $waLines[] = "   {$cd['qty']} {$cp->unit} × Rp " . number_format((float) $cp->selling_price, 0, ',', '.') . " = *Rp " . number_format($cd['line_total'], 0, ',', '.') . "*" . $statusNote;
        }

        $waLines[] = "";
        $waLines[] = "*Ringkasan Pesanan:*";
        $waLines[] = "• Total Kitab: *{$cartTotalTitles} Judul ({$cartTotalEks} Eksemplar)*";
        if ($cartTotalDeficit > 0) {
            $waLines[] = "• Alokasi Stok: *" . max(0, $cartTotalEks - $cartTotalDeficit) . " Eks Ready* + *{$cartTotalDeficit} Eks Pre-Order Cetak*";
        }
        $waLines[] = "• Estimasi Total Tagihan: *Rp " . number_format($cartTotalPrice, 0, ',', '.') . "*";
        if (trim($this->orderNotes) !== '') {
            $waLines[] = "• Catatan: _" . trim($this->orderNotes) . "_";
        }
        $waLines[] = "";
        $waLines[] = "Mohon konfirmasi ketersediaan kitab dan rincian pembayarannya. Terima kasih, Wassalamu'alaikum Wr. Wb.";
        $whatsappCheckoutUrl = 'https://wa.me/' . $waNumber . '?text=' . rawurlencode(implode("\n", $waLines));

        // Daftar saran Komplek Asrama & Kelas Madrasah untuk memudahkan input Koordinator Putri/Kelas
        $unitSuggestions = [];
        if (Schema::hasTable('dormitories')) {
            $dorms = Dormitory::orderBy('name')->pluck('name')->toArray();
            foreach ($dorms as $dName) {
                $unitSuggestions[] = $dName;
            }
        }
        if (Schema::hasTable('madrasah_kelas')) {
            $kelasList = MadrasahKelas::orderBy('name')->pluck('name')->toArray();
            foreach ($kelasList as $kName) {
                $unitSuggestions[] = 'Madrasah ' . $kName;
            }
        }

        // Data Tab 2: Pesanan & Tagihan Saya (Khusus Pengguna Login)
        $myOrders = collect();
        $myTotalOrdersCount = 0;
        $myUnpaidTotal = 0.0;
        $myPaidTotal = 0.0;
        $myActiveOrdersCount = 0;
        $viewingOrder = null;
        $payingOrder = null;
        $myOrderStats = [
            'all'                  => 0,
            'unpaid_active'        => 0,
            'processing'           => 0,
            'ready_pickup'         => 0,
            'completed'            => 0,
            'cancelled'            => 0,
            'pending_verification' => 0,
        ];

        if (auth()->check()) {
            $allMyOrders = KoperasiOrder::with(['items.product', 'payments'])
                ->where('user_id', auth()->id())
                ->orderByDesc('created_at')
                ->get();

            $myTotalOrdersCount = $allMyOrders->count();
            $myActiveOrdersCount = $allMyOrders->whereNotIn('order_status', ['completed', 'cancelled'])->count();
            $myUnpaidTotal = (float) $allMyOrders->where('order_status', '!=', 'cancelled')->sum('remaining_amount');
            $myPaidTotal = (float) $allMyOrders->where('order_status', '!=', 'cancelled')->sum('paid_amount');

            $myOrderStats = [
                'all'                  => $allMyOrders->count(),
                'unpaid_active'        => $allMyOrders->filter(fn($o) => $o->order_status !== 'cancelled' && (float) $o->remaining_amount > 0)->count(),
                'processing'           => $allMyOrders->whereIn('order_status', ['pending_confirm', 'waiting_print'])->count(),
                'ready_pickup'         => $allMyOrders->where('order_status', 'ready_pickup')->count(),
                'completed'            => $allMyOrders->where('order_status', 'completed')->count(),
                'cancelled'            => $allMyOrders->where('order_status', 'cancelled')->count(),
                'pending_verification' => $allMyOrders->filter(fn($o) => $o->payments->contains('status', 'pending_verification'))->count(),
            ];

            if ($this->viewingOrderId) {
                $viewingOrder = $allMyOrders->firstWhere('id', $this->viewingOrderId);
            }
            if ($this->payingOrderId) {
                $payingOrder = $allMyOrders->firstWhere('id', $this->payingOrderId);
            }

            // Terapkan Filter & Pencarian pada Daftar Pesanan Saya
            $filteredOrders = $allMyOrders;

            if (trim($this->myOrderSearch) !== '') {
                $q = mb_strtolower(trim($this->myOrderSearch));
                $filteredOrders = $filteredOrders->filter(function (KoperasiOrder $ord) use ($q) {
                    if (str_contains(mb_strtolower($ord->order_no), $q)) {
                        return true;
                    }
                    if (str_contains(mb_strtolower((string) $ord->buyer_name), $q)) {
                        return true;
                    }
                    if (str_contains(mb_strtolower((string) $ord->buyer_unit), $q)) {
                        return true;
                    }
                    if (str_contains(mb_strtolower((string) $ord->notes), $q)) {
                        return true;
                    }
                    foreach ($ord->items as $it) {
                        if (str_contains(mb_strtolower((string) $it->product_name_snapshot), $q)) {
                            return true;
                        }
                        if ($it->product && str_contains(mb_strtolower((string) $it->product->sku), $q)) {
                            return true;
                        }
                    }
                    return false;
                });
            }

            if ($this->myOrderStatusFilter === 'unpaid_active') {
                $filteredOrders = $filteredOrders->filter(fn(KoperasiOrder $o) => $o->order_status !== 'cancelled' && (float) $o->remaining_amount > 0);
            } elseif ($this->myOrderStatusFilter === 'processing') {
                $filteredOrders = $filteredOrders->whereIn('order_status', ['pending_confirm', 'waiting_print']);
            } elseif (in_array($this->myOrderStatusFilter, ['ready_pickup', 'completed', 'cancelled'], true)) {
                $filteredOrders = $filteredOrders->where('order_status', $this->myOrderStatusFilter);
            }

            if ($this->myOrderPaymentFilter === 'pending_verification') {
                $filteredOrders = $filteredOrders->filter(fn(KoperasiOrder $o) => $o->payments->contains('status', 'pending_verification'));
            } elseif (in_array($this->myOrderPaymentFilter, ['unpaid', 'partial', 'paid'], true)) {
                $filteredOrders = $filteredOrders->filter(fn(KoperasiOrder $o) => $o->order_status !== 'cancelled' && $o->payment_status === $this->myOrderPaymentFilter);
            }

            $myOrders = match ($this->myOrderSort) {
                'oldest'       => $filteredOrders->sortBy('created_at')->values(),
                'highest_bill' => $filteredOrders->sortByDesc(fn($o) => (float) $o->grand_total)->values(),
                'unpaid_first' => $filteredOrders->sortByDesc(fn($o) => $o->order_status === 'cancelled' ? -1 : (float) $o->remaining_amount)->values(),
                default        => $filteredOrders->sortByDesc('created_at')->values(),
            };
        }

        return view('livewire.koperasi.public-koperasi-catalog', [
            'settings'            => $settings,
            'products'            => $products,
            'categories'          => $categories,
            'totalActiveCatalog'  => $allActiveProducts->count(),
            'cartDetails'         => $cartDetails,
            'cartTotalTitles'     => $cartTotalTitles,
            'cartTotalEks'        => $cartTotalEks,
            'cartTotalDeficit'    => $cartTotalDeficit,
            'cartTotalPrice'      => $cartTotalPrice,
            'whatsappCheckoutUrl' => $whatsappCheckoutUrl,
            'unitSuggestions'     => $unitSuggestions,
            'canCheckoutSystem'   => $this->canCheckoutSystem(),
            'myOrders'            => $myOrders,
            'myTotalOrdersCount'  => $myTotalOrdersCount,
            'myOrderStats'        => $myOrderStats,
            'myActiveOrdersCount' => $myActiveOrdersCount,
            'myUnpaidTotal'       => $myUnpaidTotal,
            'myPaidTotal'         => $myPaidTotal,
            'viewingOrder'        => $viewingOrder,
            'payingOrder'         => $payingOrder,
            'waNumberClean'       => $waNumber,
        ])->layout('layouts.guest');
    }
}
