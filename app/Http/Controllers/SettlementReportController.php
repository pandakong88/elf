<?php

namespace App\Http\Controllers;

use App\Modules\Core\Models\Person;
use App\Modules\Kepengasuhan\Models\Dormitory;
use App\Modules\Keuangan\Models\Bill;
use App\Modules\Keuangan\Models\BillPayment;
use App\Modules\Keuangan\Models\PaymentTransaction;
use App\Modules\Keuangan\Models\ManualTransferSubmission;
use App\Modules\Keuangan\Models\FundDistribution;
use App\Exports\SettlementReportExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SettlementReportController extends Controller
{
    /**
     * Resolve gender scope based on user roles or abort if unauthorized.
     */
    private function resolveGenderScope(): ?string
    {
        $user = auth()->user();
        if (!$user) abort(401);

        if ($user->hasRole(['super-admin', 'admin', 'admin-data', 'manajemen', 'pengasuh', 'bendahara', 'bendahara-pondok', 'bendahara-pusat', 'bendahara-unit'])) {
            return null; // All access
        }

        if ($user->hasRole(['bendahara-putra', 'lurah-putra'])) {
            return 'L';
        }

        if ($user->hasRole(['bendahara-putri', 'lurah-putri'])) {
            return 'P';
        }

        // Check associated person gender profile if applicable
        if ($user->person?->gender) {
            return $user->person->gender;
        }

        // Fallback for users with financial permissions
        if ($user->can('view-laporan-keuangan') || $user->can('view-tagihan') || $user->can('record-pembayaran') || $user->can('manage-billing-config')) {
            return null;
        }

        abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk melihat rekonsiliasi keuangan.');
    }

    /**
     * Prepare environment settings for PDF and high-volume report generation.
     */
    private function preparePdfEnvironment(): void
    {
        @ini_set('memory_limit', '512M');
        @ini_set('max_execution_time', '180');
        $fontDir = storage_path('fonts');
        if (!is_dir($fontDir)) {
            @mkdir($fontDir, 0775, true);
        }
    }

    /**
     * Render PDF view safely with vendor check.
     */
    private function renderPdfView(string $view, array $data, string $orientation = 'portrait', string $paper = 'a4')
    {
        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return \Barryvdh\DomPDF\Facade\Pdf::loadView($view, $data)->setPaper($paper, $orientation);
        }

        if (class_exists(\Barryvdh\DomPDF\Facade::class)) {
            return \Barryvdh\DomPDF\Facade::loadView($view, $data)->setPaper($paper, $orientation);
        }

        if (app()->bound('dompdf.wrapper')) {
            $pdf = app('dompdf.wrapper');
            return $pdf->loadView($view, $data)->setPaper($paper, $orientation);
        }

        throw new \RuntimeException('Package "barryvdh/laravel-dompdf" belum terpasang di vendor server. Mohon jalankan `composer install` pada terminal SSH server Anda.');
    }

    /**
     * Download PDF Rekap Settlement & Distribusi Dana per Pos Anggaran.
     */
    public function downloadSettlementPdf(Request $request): Response
    {
        try {
            $this->preparePdfEnvironment();
            $genderScope = $this->resolveGenderScope();

            $dateFrom = $request->query('date_from', now()->startOfMonth()->toDateString());
            $dateTo   = $request->query('date_to', now()->toDateString());
            $source   = $request->query('source', 'all'); // 'gateway' | 'kasir' | 'all'
            $categoryFilter = $request->query('category', '');
            $bankFilter = $request->query('bank', '');
            $targetGender = $genderScope ?: ($request->filled('gender') ? $request->query('gender') : null);

            $fromCarbon = Carbon::parse($dateFrom)->startOfDay();
            $toCarbon   = Carbon::parse($dateTo)->endOfDay();

            $appName = config('app.name', 'Pondok Pesantren Al-Fithroh');

            // Query Transactions / Payments
            $totalGross = 0.0;
            $totalMdr   = 0.0;
            $totalNet   = 0.0;
            $totalTrx   = 0;

            $canViewPengurus = $this->canViewPengurusBilling();
            $pengurusScope   = auth()->user()?->pengurusGenderScope();

            // Breakdown categories: Syahriah Putra, Syahriah Putri, Madrasah, Kitab, Majek Pagi, Majek Sore, Kas Komplek, Pocket Money, Lainnya
            $categories = [
                'syahriah_putra' => ['label' => 'Syahriah / SPP Pondok Putra', 'desc' => 'Operasional pesantren unit putra', 'amount' => 0.0, 'count' => 0],
                'syahriah_putri' => ['label' => 'Syahriah / SPP Pondok Putri', 'desc' => 'Operasional pesantren unit putri', 'amount' => 0.0, 'count' => 0],
                'madrasah'       => ['label' => 'Syahriah Madrasah', 'desc' => 'Operasional unit pendidikan formal/diniyah', 'amount' => 0.0, 'count' => 0],
                'kitab'          => ['label' => 'Biaya Kitab / Buku', 'desc' => 'Pengadaan sarana belajar santri', 'amount' => 0.0, 'count' => 0],
                'majek_pagi'     => ['label' => 'Katering Majek (Pagi)', 'desc' => 'Logistik konsumsi makan pagi', 'amount' => 0.0, 'count' => 0],
                'majek_sore'     => ['label' => 'Katering Majek (Sore)', 'desc' => 'Logistik konsumsi makan sore', 'amount' => 0.0, 'count' => 0],
                'kas_komplek'    => ['label' => 'Kas Komplek / Asrama', 'desc' => 'Dana titipan kebersihan & kegiatan asrama', 'amount' => 0.0, 'count' => 0],
                'pocket_money'   => ['label' => 'Titipan Uang Saku Santri', 'desc' => 'Dana titipan uang saku / jajan santri', 'amount' => 0.0, 'count' => 0],
                'lainnya'        => ['label' => 'Iuran Lainnya / Insidental', 'desc' => 'Pendaftaran, kebersihan, & event', 'amount' => 0.0, 'count' => 0],
            ];

            if ($canViewPengurus) {
                if ($pengurusScope === null || $pengurusScope === 'L') {
                    $categories['syahriah_pengurus_putra'] = ['label' => 'Syahriah Pengurus Putra', 'desc' => 'Iuran bulanan pengurus unit putra', 'amount' => 0.0, 'count' => 0];
                }
                if ($pengurusScope === null || $pengurusScope === 'P') {
                    $categories['syahriah_pengurus_putri'] = ['label' => 'Syahriah Pengurus Putri', 'desc' => 'Iuran bulanan pengurus unit putri', 'amount' => 0.0, 'count' => 0];
                }
                $categories['event_pengurus'] = ['label' => 'Event / Insidental Pengurus', 'desc' => 'Iuran kegiatan & event khusus pengurus', 'amount' => 0.0, 'count' => 0];
            }

            // Dormitories breakdown
            $dormitories = Dormitory::active()
                ->when($targetGender, fn($q, $g) => $q->where('gender', $g))
                ->orderByRaw("gender ASC, name ASC")->get();
            $dormBreakdown = [];
            foreach ($dormitories as $d) {
                $dormBreakdown[$d->id] = [
                    'dormitory_id'   => $d->id,
                    'dormitory_name' => $d->name,
                    'gender'         => $d->gender,
                    'count_santri'   => 0,
                    'count_bills'    => 0,
                    'total_amount'   => 0.0,
                    'santri_ids'     => [],
                ];
            }

            // 1. Process Gateway Transactions
            if ($source === 'gateway' || $source === 'all') {
                $gatewayQuery = PaymentTransaction::where('status', 'success')
                    ->where(function ($q) use ($fromCarbon, $toCarbon) {
                        $q->whereBetween('callback_received_at', [$fromCarbon, $toCarbon])
                          ->orWhere(function ($oq) use ($fromCarbon, $toCarbon) {
                              $oq->whereNull('callback_received_at')
                                 ->whereBetween('created_at', [$fromCarbon, $toCarbon]);
                          });
                    })
                    ->when($targetGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
                    ->with(['person.roomAssignments' => fn($q) => $q->active()->with('room.dormitory')]);

                $gatewayTrx = $gatewayQuery->get();

                foreach ($gatewayTrx as $trx) {
                    $person = $trx->person;
                    $activeAssignment = $person?->roomAssignments?->first();
                    $dormId = $activeAssignment?->room?->dormitory_id;

                    $trxHasMatchedItems = false;
                    $trxMatchedAmt = 0.0;

                    foreach ($trx->bill_breakdown ?? [] as $item) {
                        $amt = (float) ($item['pay_portion'] ?? $item['net_amount'] ?? 0);
                        $type = $item['bill_type'] ?? '';
                        $targetKey = match ($type) {
                            'pocket_money'      => 'pocket_money',
                            'syahriah_pondok'   => ($person?->gender === 'P' ? 'syahriah_putri' : 'syahriah_putra'),
                            'syahriah_madrasah' => 'madrasah',
                            'kitab'             => 'kitab',
                            'majek_pagi'        => 'majek_pagi',
                            'majek_sore'        => 'majek_sore',
                            'kas_komplek'       => 'kas_komplek',
                            default             => (!empty($item['config_label']) ? \Illuminate\Support\Str::slug($item['config_label'], '_') : (!empty($type) ? $type : 'lainnya')),
                        };

                        if (!$this->matchesCategoryFilter($categoryFilter, $targetKey, $type)) {
                            continue;
                        }

                        $trxHasMatchedItems = true;
                        $trxMatchedAmt += $amt;

                        $this->allocateToCategory($categories, $type, $amt, $person?->gender, $item['config_label'] ?? null);

                        if ($type === 'kas_komplek' && $dormId && isset($dormBreakdown[$dormId])) {
                            $dormBreakdown[$dormId]['total_amount'] += $amt;
                            $dormBreakdown[$dormId]['count_bills']++;
                            if ($person && !in_array($person->id, $dormBreakdown[$dormId]['santri_ids'])) {
                                $dormBreakdown[$dormId]['santri_ids'][] = $person->id;
                                $dormBreakdown[$dormId]['count_santri']++;
                            }
                        }
                    }

                    if ((float)($trx->pocket_money_amount ?? 0) > 0 && $this->matchesCategoryFilter($categoryFilter, 'pocket_money', 'pocket_money')) {
                        $amtPm = (float) $trx->pocket_money_amount;
                        $trxHasMatchedItems = true;
                        $trxMatchedAmt += $amtPm;
                        $this->allocateToCategory($categories, 'pocket_money', $amtPm, $person?->gender, 'Titipan Uang Saku Santri');
                    }

                    if ($trxHasMatchedItems) {
                        $totalTrx++;
                        if (!empty($categoryFilter)) {
                            $totalGross += $trxMatchedAmt;
                            $totalNet   += $trxMatchedAmt;
                        } else {
                            $netTrx = (float) ($trx->net_amount > 0 ? $trx->net_amount : ((float)$trx->bill_amount + (float)($trx->pocket_money_amount ?? 0)));
                            $totalGross += (float) $trx->total_amount;
                            $totalMdr   += (float) $trx->mdr_amount;
                            $totalNet   += $netTrx;
                        }
                    }
                }
            }

            // 2. Process Cashier Payments
            if ($source === 'kasir' || $source === 'all') {
                $kasirQuery = BillPayment::where(function ($q) {
                        $q->where('payment_method', 'not like', 'gateway%')
                          ->orWhereNull('payment_method');
                    })
                    ->where(function ($q) use ($dateFrom, $dateTo, $fromCarbon, $toCarbon) {
                        $q->whereBetween('payment_date', [$dateFrom, $dateTo])
                          ->orWhereBetween('created_at', [$fromCarbon, $toCarbon]);
                    })
                    ->when($targetGender, fn($q, $g) => $q->whereHas('bill.person', fn($pq) => $pq->where('gender', $g)))
                    ->when($bankFilter, function ($q, $bank) {
                        $q->where(function ($subQ) use ($bank) {
                            $subQ->where('payment_method', 'like', "%{$bank}%")
                                 ->orWhere('notes', 'like', "%{$bank}%")
                                 ->orWhereHas('bill.person.manualTransferSubmissions', function ($mq) use ($bank) {
                                     $mq->where('status', 'approved')->where('bank_destination', $bank);
                                 });
                        });
                    })
                    ->with(['bill.person.roomAssignments' => fn($q) => $q->active()->with('room.dormitory'), 'bill.config']);

                $kasirPayments = $kasirQuery->get();

                foreach ($kasirPayments as $pay) {
                    $bill = $pay->bill;
                    $person = $bill?->person;
                    $activeAssignment = $person?->roomAssignments?->first();
                    $dormId = $activeAssignment?->room?->dormitory_id;
                    $type = $bill?->bill_type ?? '';
                    if (in_array($type, \App\Modules\Keuangan\Models\Bill::PENGURUS_BILL_TYPES, true)) {
                        if (!$canViewPengurus || ($pengurusScope !== null && $person?->gender !== $pengurusScope)) {
                            continue;
                        }
                    }

                    $targetKey = match ($type) {
                        'pocket_money'      => 'pocket_money',
                        'syahriah_pondok'   => ($person?->gender === 'P' ? 'syahriah_putri' : 'syahriah_putra'),
                        'syahriah_pengurus' => ($person?->gender === 'P' ? 'syahriah_pengurus_putri' : 'syahriah_pengurus_putra'),
                        'event_pengurus'    => 'event_pengurus',
                        'syahriah_madrasah' => 'madrasah',
                        'kitab'             => 'kitab',
                        'majek_pagi'        => 'majek_pagi',
                        'majek_sore'        => 'majek_sore',
                        'kas_komplek'       => 'kas_komplek',
                        default             => (!empty($bill?->config?->label) ? \Illuminate\Support\Str::slug($bill->config->label, '_') : (!empty($type) ? $type : 'lainnya')),
                    };

                    if (!$this->matchesCategoryFilter($categoryFilter, $targetKey, $type)) {
                        continue;
                    }

                    $amt = (float) $pay->amount_paid;
                    $totalGross += $amt;
                    $totalNet   += $amt;
                    $totalTrx++;

                    $this->allocateToCategory($categories, $type, $amt, $person?->gender, $bill?->config?->label ?? null);

                    if ($type === 'kas_komplek' && $dormId && isset($dormBreakdown[$dormId])) {
                        $dormBreakdown[$dormId]['total_amount'] += $amt;
                        $dormBreakdown[$dormId]['count_bills']++;
                        if ($person && !in_array($person->id, $dormBreakdown[$dormId]['santri_ids'])) {
                            $dormBreakdown[$dormId]['santri_ids'][] = $person->id;
                            $dormBreakdown[$dormId]['count_santri']++;
                        }
                    }
                }

                // Hitung titipan uang saku dari transfer manual yang disetujui kasir
                if ($this->matchesCategoryFilter($categoryFilter, 'pocket_money', 'pocket_money')) {
                    $manualSubsWithPocket = ManualTransferSubmission::where('status', 'approved')
                        ->where('pocket_money_amount', '>', 0)
                        ->where(function ($q) use ($dateFrom, $dateTo, $fromCarbon, $toCarbon) {
                            $q->whereBetween('verified_at', [$fromCarbon, $toCarbon])
                              ->orWhere(function ($oq) use ($fromCarbon, $toCarbon) {
                                  $oq->whereNull('verified_at')
                                     ->whereBetween('created_at', [$fromCarbon, $toCarbon]);
                              });
                        })
                        ->when($targetGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
                        ->when($bankFilter, fn($q, $bank) => $q->where('bank_destination', $bank))
                        ->with('person')
                        ->get();

                    foreach ($manualSubsWithPocket as $mSub) {
                        $amtPm = (float) $mSub->pocket_money_amount;
                        $totalGross += $amtPm;
                        $totalNet   += $amtPm;
                        if ($categoryFilter === 'pocket_money') {
                            $totalTrx++;
                        }
                        $this->allocateToCategory($categories, 'pocket_money', $amtPm, $mSub->person?->gender, 'Titipan Uang Saku Santri');
                    }
                }
            }

            $sourceLabel = match ($source) {
                'gateway' => '⚡ Khusus Gateway Online',
                'kasir'   => '💵 Khusus Kasir Manual (Tunai / Bank)',
                default   => '🌐 Seluruh Pembayaran (Gateway + Kasir)',
            };

            $periodLabel = Carbon::parse($dateFrom)->locale('id')->translatedFormat('d M Y') . ' s/d ' . Carbon::parse($dateTo)->locale('id')->translatedFormat('d M Y');

            $genderLabel = match ($targetGender) {
                'L' => 'Unit Putra',
                'P' => 'Unit Putri',
                default => 'Semua Unit (Konsolidasi)',
            };

            $genderSuffix = match ($targetGender) {
                'L' => '-Putra',
                'P' => '-Putri',
                default => '-Konsolidasi',
            };

            $catSuffix = !empty($categoryFilter) ? '-' . \Illuminate\Support\Str::slug($categoryFilter) : '';

            $activeDormBreakdown = array_values(array_filter($dormBreakdown, fn($d) => $d['total_amount'] > 0));

            $data = [
                'app_name'            => $appName,
                'period_label'        => $periodLabel,
                'source_label'        => $sourceLabel,
                'gender_label'        => $genderLabel,
                'category_filter'     => $categoryFilter,
                'total_gross'         => $totalGross,
                'total_mdr'           => $totalMdr,
                'total_net'           => $totalNet,
                'total_trx'           => $totalTrx,
                'category_breakdown'  => array_values(array_filter($categories, fn($c) => $c['amount'] > 0)),
                'dormitory_breakdown' => $activeDormBreakdown,
                'generated_at'        => now()->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
                'generated_by'        => auth()->user()?->name ?? 'Bendahara Pusat',
            ];

            $pdf = $this->renderPdfView('pdf.rekap-settlement', $data, 'portrait');

            return $pdf->stream('Rekap-Settlement' . $genderSuffix . $catSuffix . '-' . Carbon::parse($dateFrom)->format('Ymd') . '-' . Carbon::parse($dateTo)->format('Ymd') . '.pdf');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Settlement Rekap PDF Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return new Response('<div style="font-family:sans-serif;padding:30px;max-width:800px;margin:30px auto;background:#fff1f2;border:1.5px solid #f43f5e;border-radius:12px;color:#881337;">'
                . '<h2 style="margin-top:0;color:#e11d48;">Terjadi Kesalahan Saat Menghasilkan Rekap PDF</h2>'
                . '<p><strong>Pesan:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>'
                . '<p><strong>Lokasi File:</strong> ' . htmlspecialchars($e->getFile()) . ' (Baris ' . $e->getLine() . ')</p>'
                . '<pre style="background:#ffffff;padding:15px;border-radius:8px;font-size:11px;overflow-x:auto;border:1px solid #fecdd3;color:#475569;">' . htmlspecialchars($e->getTraceAsString()) . '</pre>'
                . '</div>', 500, ['Content-Type' => 'text/html; charset=UTF-8']);
        }
    }

    /**
     * Export Excel (.xlsx) Rekap Settlement Multi-Sheet (Ringkasan & Rincian Santri)
     */
    public function exportExcel(Request $request)
    {
        $this->preparePdfEnvironment();
        $genderScope = $this->resolveGenderScope();
        $targetGender = $genderScope ?: ($request->filled('gender') ? $request->query('gender') : null);

        $dateFrom = $request->query('date_from', now()->startOfMonth()->toDateString());
        $dateTo   = $request->query('date_to', now()->toDateString());
        $source   = $request->query('source', 'all');
        $appName  = config('app.name', 'Pondok Pesantren Al-Fithroh');

        $categoryFilter = $request->query('category', '');

        $categoryKeys = $this->getActiveSettlementCategoryKeys($request, $targetGender);

        if (!empty($categoryFilter)) {
            if ($categoryFilter === 'kas_komplek') {
                $categoryKeys = [];
            } elseif ($categoryFilter === 'syahriah_pondok') {
                $categoryKeys = array_values(array_filter($categoryKeys, fn($k) => in_array($k, ['syahriah_putra', 'syahriah_putri', 'syahriah_pondok'], true)));
            } elseif ($categoryFilter === 'syahriah_pengurus') {
                $categoryKeys = array_values(array_filter($categoryKeys, fn($k) => in_array($k, ['syahriah_pengurus', 'syahriah_pengurus_putra', 'syahriah_pengurus_putri'], true)));
            } elseif ($categoryFilter === 'majek') {
                $categoryKeys = array_values(array_filter($categoryKeys, fn($k) => in_array($k, ['majek_pagi', 'majek_sore'])));
            } else {
                $categoryKeys = array_values(array_filter($categoryKeys, fn($k) => $k === $categoryFilter));
            }
        }

        $categoriesReport = [];
        $allSantriList = [];

        $gatewayNet  = 0.0;
        $gatewayMdr  = 0.0;
        $gatewayTrx  = 0;
        $transferAmt = 0.0;
        $transferTrx = 0;
        $cashAmt     = 0.0;
        $cashTrx     = 0;

        foreach ($categoryKeys as $catKey) {
            $catData = $this->getCategorySlipData($request, $catKey);
            if ($catData['total_amount'] > 0) {
                $categoriesReport[] = [
                    'key'    => $catKey,
                    'label'  => $catData['meta']['title'],
                    'amount' => $catData['total_amount'],
                    'count'  => count($catData['santri_list']),
                ];

                foreach ($catData['santri_list'] as $s) {
                    $s['category_label'] = $catData['meta']['title'];
                    $allSantriList[] = $s;

                    $method = strtolower($s['method'] ?? '');
                    if (str_contains($method, 'online')) {
                        $gatewayNet += (float)$s['amount'];
                        $gatewayTrx++;
                    } elseif (str_contains($method, 'transfer') || str_contains($method, 'tf')) {
                        $transferAmt += (float)$s['amount'];
                        $transferTrx++;
                    } else {
                        $cashAmt += (float)$s['amount'];
                        $cashTrx++;
                    }
                }
            }
        }

        // Dormitories
        $dormReport = [];
        if (empty($categoryFilter) || $categoryFilter === 'kas_komplek') {
            $dormitories = Dormitory::active()
                ->when($targetGender, fn($q, $g) => $q->where('gender', $g))
                ->orderByRaw("gender ASC, name ASC")->get();

            foreach ($dormitories as $dorm) {
                $dormData = $this->getDormitorySlipData($request, $dorm->id);
                if ($dormData['total_amount'] > 0) {
                    $dormReport[] = [
                        'dormitory_id'   => $dorm->id,
                        'dormitory_name' => $dorm->name,
                        'gender'         => $dorm->gender,
                        'count_santri'   => count($dormData['santri_list']),
                        'total_amount'   => $dormData['total_amount'],
                    ];
                    foreach ($dormData['santri_list'] as $s) {
                        $s['category_label'] = 'Kas Komplek ' . $dorm->name;
                        $allSantriList[] = $s;
                    }
                }
            }
        }

        $periodLabel = Carbon::parse($dateFrom)->locale('id')->translatedFormat('d M Y') . ' s/d ' . Carbon::parse($dateTo)->locale('id')->translatedFormat('d M Y');

        $totalNet   = $gatewayNet + $transferAmt + $cashAmt;
        $totalGross = $totalNet + $gatewayMdr;
        $totalTrx   = $gatewayTrx + $transferTrx + $cashTrx;

        $reportData = [
            'period_label'       => $periodLabel,
            'gateway_gross'      => $gatewayNet + $gatewayMdr,
            'gateway_mdr'        => $gatewayMdr,
            'gateway_net'        => $gatewayNet,
            'gateway_trx'        => $gatewayTrx,
            'transfer_amount'    => $transferAmt,
            'transfer_trx'       => $transferTrx,
            'cash_amount'        => $cashAmt,
            'cash_trx'           => $cashTrx,
            'total_gross'        => $totalGross,
            'total_mdr'          => $gatewayMdr,
            'total_net'          => $totalNet,
            'total_trx'          => $totalTrx,
            'category_breakdown' => $categoriesReport,
            'dormitory_breakdown'=> $dormReport,
        ];

        $genderSuffix = match ($targetGender) {
            'L' => '-Putra',
            'P' => '-Putri',
            default => '-Konsolidasi',
        };

        $catSuffix = !empty($categoryFilter) ? '-' . \Illuminate\Support\Str::slug($categoryFilter) : '';

        return Excel::download(
            new SettlementReportExport($reportData, $allSantriList, [], $appName, $targetGender),
            'Rekap-Settlement' . $genderSuffix . $catSuffix . '-' . Carbon::parse($dateFrom)->format('Ymd') . '-' . Carbon::parse($dateTo)->format('Ymd') . '.xlsx'
        );
    }

    /**
     * Download PDF Slip Serah Terima Kas Komplek per Asrama.
     */
    public function downloadSlipKomplekPdf(Request $request, string $dormitoryId): Response
    {
        try {
            $this->preparePdfEnvironment();
            $genderScope = $this->resolveGenderScope();
            $dormitory = Dormitory::findOrFail($dormitoryId);

            if ($genderScope && $dormitory->gender !== $genderScope) {
                abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk mengunduh slip kas komplek unit ini.');
            }

            $dateFrom  = $request->query('date_from', now()->startOfMonth()->toDateString());
            $dateTo    = $request->query('date_to', now()->toDateString());
            $appName   = config('app.name', 'Pondok Pesantren Al-Fithroh');
            $periodLabel = Carbon::parse($dateFrom)->locale('id')->translatedFormat('d M Y') . ' s/d ' . Carbon::parse($dateTo)->locale('id')->translatedFormat('d M Y');

            $dormData = $this->getDormitorySlipData($request, $dormitoryId);

            $data = [
                'app_name'     => $appName,
                'dormitory'    => $dormitory,
                'period_label' => $periodLabel,
                'total_amount' => $dormData['total_amount'],
                'santri_list'  => $dormData['santri_list'],
                'generated_at' => now()->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
                'generated_by' => auth()->user()?->name ?? 'Bendahara Pusat',
            ];

            $pdf = $this->renderPdfView('pdf.slip-kas-komplek', $data, 'portrait');

            return $pdf->stream('Slip-Kas-' . \Illuminate\Support\Str::slug($dormitory->name) . '.pdf');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Settlement Slip Komplek Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return new Response('<div style="font-family:sans-serif;padding:30px;max-width:800px;margin:30px auto;background:#fff1f2;border:1.5px solid #f43f5e;border-radius:12px;color:#881337;">'
                . '<h2 style="margin-top:0;color:#e11d48;">Terjadi Kesalahan Saat Menghasilkan Slip Kas Komplek PDF</h2>'
                . '<p><strong>Pesan:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>'
                . '<p><strong>Lokasi File:</strong> ' . htmlspecialchars($e->getFile()) . ' (Baris ' . $e->getLine() . ')</p>'
                . '<pre style="background:#ffffff;padding:15px;border-radius:8px;font-size:11px;overflow-x:auto;border:1px solid #fecdd3;color:#475569;">' . htmlspecialchars($e->getTraceAsString()) . '</pre>'
                . '</div>', 500, ['Content-Type' => 'text/html; charset=UTF-8']);
        }
    }

    /**
     * Helper data gathering untuk Slip Kas Komplek
     */
    public function getDormitorySlipData(Request $request, string $dormitoryId): array
    {
        $genderScope = $this->resolveGenderScope();
        $targetGender = $genderScope ?: ($request->filled('gender') ? $request->query('gender') : null);

        $dateFrom   = $request->query('date_from', now()->startOfMonth()->toDateString());
        $dateTo     = $request->query('date_to', now()->toDateString());
        $source     = $request->query('source', 'all');
        $bankFilter = $request->query('bank', '');

        $fromCarbon = Carbon::parse($dateFrom)->startOfDay();
        $toCarbon   = Carbon::parse($dateTo)->endOfDay();

        $santriList = [];
        $totalAmount = 0.0;

        // 1. Gateway
        if ($source === 'gateway' || $source === 'all') {
            $gatewayTrx = PaymentTransaction::where('status', 'success')
                ->where(function ($q) use ($fromCarbon, $toCarbon) {
                    $q->whereBetween('callback_received_at', [$fromCarbon, $toCarbon])
                      ->orWhere(function ($oq) use ($fromCarbon, $toCarbon) {
                          $oq->whereNull('callback_received_at')
                             ->whereBetween('created_at', [$fromCarbon, $toCarbon]);
                      });
                })
                ->when($targetGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
                ->whereHas('person.roomAssignments', function ($q) use ($dormitoryId) {
                    $q->active()->whereHas('room', fn($r) => $r->where('dormitory_id', $dormitoryId));
                })
                ->with(['person.roomAssignments' => fn($q) => $q->active()->with('room')])
                ->get();

            $seenBillPaid = [];
            foreach ($gatewayTrx as $trx) {
                $person = $trx->person;
                $activeAssignment = $person?->roomAssignments?->first();

                foreach ($trx->bill_breakdown ?? [] as $item) {
                    if (($item['bill_type'] ?? '') === 'kas_komplek') {
                        $amt = (float) ($item['pay_portion'] ?? $item['net_amount'] ?? 0);
                        $bId = $item['bill_id'] ?? '';
                        if ($bId) {
                            $seenBillPaid[$bId] = ($seenBillPaid[$bId] ?? 0.0) + $amt;
                        }
                        $totalAmount += $amt;
                        $santriList[] = [
                            'nis'          => $person?->nis ?? '-',
                            'name'         => $person?->name ?? '—',
                            'room_name'    => $activeAssignment?->room?->name ?? '-',
                            'period_label' => $item['period_label'] ?? $item['config_label'] ?? 'Kas Asrama',
                            'paid_date'    => $trx->created_at->locale('id')->translatedFormat('d M Y, H:i'),
                            'method'       => ($trx->channel_label ?? $trx->payment_channel ?? 'Online') . ' (Online Gateway)',
                            'amount'       => $amt,
                            'is_duplicate' => false,
                        ];
                    }
                }
            }
        }

        // 2. Kasir
        if ($source === 'kasir' || $source === 'all') {
            $kasirPayments = BillPayment::where(function ($q) {
                    $q->where('payment_method', 'not like', 'gateway%')
                      ->orWhereNull('payment_method');
                })
                ->where(function ($q) use ($dateFrom, $dateTo, $fromCarbon, $toCarbon) {
                    $q->whereBetween('payment_date', [$dateFrom, $dateTo])
                      ->orWhereBetween('created_at', [$fromCarbon, $toCarbon]);
                })
                ->when($bankFilter, function ($q, $bank) {
                    $q->where(function ($subQ) use ($bank) {
                        $subQ->where('payment_method', 'like', "%{$bank}%")
                             ->orWhere('notes', 'like', "%{$bank}%")
                             ->orWhereHas('bill.person.manualTransferSubmissions', function ($mq) use ($bank) {
                                 $mq->where('status', 'approved')->where('bank_destination', $bank);
                             });
                    });
                })
                ->when($targetGender, fn($q, $g) => $q->whereHas('bill.person', fn($pq) => $pq->where('gender', $g)))
                ->whereHas('bill', function ($q) use ($dormitoryId) {
                    $q->where('bill_type', 'kas_komplek')
                        ->whereHas('person.roomAssignments', function ($rq) use ($dormitoryId) {
                            $rq->active()->whereHas('room', fn($r) => $r->where('dormitory_id', $dormitoryId));
                        });
                })
                ->with(['bill.person.roomAssignments' => fn($q) => $q->active()->with('room'), 'bill.config'])
                ->get();

            foreach ($kasirPayments as $pay) {
                $bill = $pay->bill;
                $person = $bill?->person;
                $activeAssignment = $person?->roomAssignments?->first();
                $amt = (float) $pay->amount_paid;

                $bId = $bill?->id ?? '';
                $billAmount = (float) ($bill?->amount ?? 0.0);
                $prevAccum = $bId ? ($seenBillPaid[$bId] ?? 0.0) : 0.0;
                $newAccum = $prevAccum + $amt;
                if ($bId) {
                    $seenBillPaid[$bId] = $newAccum;
                }

                // Anomali/Overpaid HANYA jika akumulasi pembayaran melebihi nominal tagihan asli
                $isOverpaid = $bId && $billAmount > 0 && ($newAccum > $billAmount + 0.01);
                $methodLabel = strtoupper($pay->payment_method ?? 'Kasir');
                if ($isOverpaid) {
                    $methodLabel .= ' [OVERPAID]';
                }

                $totalAmount += $amt;
                $santriList[] = [
                    'nis'          => $person?->nis ?? '-',
                    'name'         => $person?->name ?? '—',
                    'room_name'    => $activeAssignment?->room?->name ?? '-',
                    'period_label' => $bill?->period_formatted ?: ($bill?->config?->label ?: 'Kas Asrama'),
                    'paid_date'    => $pay->payment_date ? Carbon::parse($pay->payment_date)->locale('id')->translatedFormat('d M Y') : '-',
                    'method'       => $methodLabel,
                    'amount'       => $amt,
                    'is_duplicate' => $isOverpaid,
                ];
            }
        }

        return [
            'total_amount' => $totalAmount,
            'santri_list'  => $santriList,
        ];
    }

    /**
     * Download PDF Slip Serah Terima Dana per Pos Kategori (Madrasah, Kitab, Majek, Uang Saku, dll).
     */
    public function downloadSlipKategoriPdf(Request $request, string $categoryKey): Response
    {
        try {
            $this->preparePdfEnvironment();
            $genderScope = $this->resolveGenderScope();
            $targetGender = $genderScope ?: ($request->filled('gender') ? $request->query('gender') : null);

            $catData = $this->getCategorySlipData($request, $categoryKey);
            $meta    = $catData['meta'];

            if ($meta['filter_gender'] && $targetGender && $targetGender !== $meta['filter_gender']) {
                abort(403, 'Akses ditolak untuk unit ini.');
            }

            $dateFrom   = $request->query('date_from', now()->startOfMonth()->toDateString());
            $dateTo     = $request->query('date_to', now()->toDateString());
            $appName    = config('app.name', 'Pondok Pesantren Al-Fithroh');
            $periodLabel = Carbon::parse($dateFrom)->locale('id')->translatedFormat('d M Y') . ' s/d ' . Carbon::parse($dateTo)->locale('id')->translatedFormat('d M Y');

            $data = [
                'app_name'       => $appName,
                'category_key'   => $categoryKey,
                'meta'           => $meta,
                'period_label'   => $periodLabel,
                'total_amount'   => $catData['total_amount'],
                'santri_list'    => $catData['santri_list'],
                'generated_at'   => now()->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
                'generated_by'   => auth()->user()?->name ?? 'Bendahara Pusat',
            ];

            $pdf = $this->renderPdfView('pdf.slip-serah-terima-kategori', $data, 'portrait');

            return $pdf->stream('Slip-Serah-Terima-' . \Illuminate\Support\Str::slug($meta['title']) . '.pdf');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Settlement Slip Kategori Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return new Response('<div style="font-family:sans-serif;padding:30px;max-width:800px;margin:30px auto;background:#fff1f2;border:1.5px solid #f43f5e;border-radius:12px;color:#881337;">'
                . '<h2 style="margin-top:0;color:#e11d48;">Terjadi Kesalahan Saat Menghasilkan Slip Kategori PDF</h2>'
                . '<p><strong>Pesan:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>'
                . '<p><strong>Lokasi File:</strong> ' . htmlspecialchars($e->getFile()) . ' (Baris ' . $e->getLine() . ')</p>'
                . '<pre style="background:#ffffff;padding:15px;border-radius:8px;font-size:11px;overflow-x:auto;border:1px solid #fecdd3;color:#475569;">' . htmlspecialchars($e->getTraceAsString()) . '</pre>'
                . '</div>', 500, ['Content-Type' => 'text/html; charset=UTF-8']);
        }
    }

    /**
     * Helper data gathering untuk Slip Kategori
     */
    public function getCategorySlipData(Request $request, string $categoryKey): array
    {
        $isPengurusCategory = in_array($categoryKey, ['syahriah_pengurus', 'syahriah_pengurus_putra', 'syahriah_pengurus_putri', 'event_pengurus'], true);
        $pengurusScope      = auth()->user()?->pengurusGenderScope();

        if ($isPengurusCategory) {
            if (!$this->canViewPengurusBilling()) {
                abort(403, 'Anda tidak memiliki izin melihat laporan Syahriah / Event Pengurus.');
            }
            if ($categoryKey === 'syahriah_pengurus_putra' && $pengurusScope === 'P') {
                abort(403, 'Slip Syahriah Pengurus Putra berada di luar cakupan unit gender Anda.');
            }
            if ($categoryKey === 'syahriah_pengurus_putri' && $pengurusScope === 'L') {
                abort(403, 'Slip Syahriah Pengurus Putri berada di luar cakupan unit gender Anda.');
            }
        }

        $genderScope = $this->resolveGenderScope();
        $targetGender = $isPengurusCategory && $pengurusScope !== null
            ? $pengurusScope
            : ($genderScope ?: ($request->filled('gender') ? $request->query('gender') : null));

        $dateFrom   = $request->query('date_from', now()->startOfMonth()->toDateString());
        $dateTo     = $request->query('date_to', now()->toDateString());
        $source     = $request->query('source', 'all');
        $bankFilter = $request->query('bank', '');

        $fromCarbon = Carbon::parse($dateFrom)->startOfDay();
        $toCarbon   = Carbon::parse($dateTo)->endOfDay();

        $meta = match ($categoryKey) {
            'syahriah_putra' => [
                'title'          => 'SPP / Syahriah Pondok Putra',
                'recipient_role' => 'Bendahara Pondok Putra',
                'unit_label'     => 'Unit Putra',
                'filter_gender'  => 'L',
                'bill_type'      => 'syahriah_pondok',
            ],
            'syahriah_putri' => [
                'title'          => 'SPP / Syahriah Pondok Putri',
                'recipient_role' => 'Bendahara Pondok Putri',
                'unit_label'     => 'Unit Putri',
                'filter_gender'  => 'P',
                'bill_type'      => 'syahriah_pondok',
            ],
            'syahriah_pengurus_putra' => [
                'title'          => 'Syahriah Pengurus Putra',
                'recipient_role' => 'Bendahara Pengurus Putra',
                'unit_label'     => 'Pengurus Unit Putra',
                'filter_gender'  => 'L',
                'bill_type'      => 'syahriah_pengurus',
            ],
            'syahriah_pengurus_putri' => [
                'title'          => 'Syahriah Pengurus Putri',
                'recipient_role' => 'Bendahara Pengurus Putri',
                'unit_label'     => 'Pengurus Unit Putri',
                'filter_gender'  => 'P',
                'bill_type'      => 'syahriah_pengurus',
            ],
            'event_pengurus' => [
                'title'          => 'Event / Insidental Pengurus',
                'recipient_role' => 'Bendahara Pengurus',
                'unit_label'     => 'Kegiatan / Event Pengurus',
                'filter_gender'  => null,
                'bill_type'      => 'event_pengurus',
            ],
            'madrasah' => [
                'title'          => 'Syahriah / SPP Madrasah',
                'recipient_role' => 'Bendahara Madrasah / Pendidikan',
                'unit_label'     => 'Bagian Pendidikan Madrasah',
                'filter_gender'  => null,
                'bill_type'      => 'syahriah_madrasah',
            ],
            'kitab' => [
                'title'          => 'Biaya Kitab & Sarana Belajar',
                'recipient_role' => 'Pengurus Kitab & Perpustakaan',
                'unit_label'     => 'Bagian Pengadaan Kitab',
                'filter_gender'  => null,
                'bill_type'      => 'kitab',
            ],
            'majek_pagi' => [
                'title'          => 'Katering Majek (Makan Pagi)',
                'recipient_role' => 'Pengurus Dapur & Logistik Santri',
                'unit_label'     => 'Bagian Konsumsi Santri',
                'filter_gender'  => null,
                'bill_type'      => 'majek_pagi',
            ],
            'majek_sore' => [
                'title'          => 'Katering Majek (Makan Sore)',
                'recipient_role' => 'Pengurus Dapur & Logistik Santri',
                'unit_label'     => 'Bagian Konsumsi Santri',
                'filter_gender'  => null,
                'bill_type'      => 'majek_sore',
            ],
            'kas_komplek' => [
                'title'          => 'Kas Komplek / Asrama Santri',
                'recipient_role' => 'Koordinator Pengurus Asrama',
                'unit_label'     => 'Bagian Kepengasuhan & Asrama',
                'filter_gender'  => null,
                'bill_type'      => 'kas_komplek',
            ],
            'pocket_money' => [
                'title'          => 'Titipan Uang Saku Santri',
                'recipient_role' => 'Pengelola Uang Saku / Kantin Santri',
                'unit_label'     => 'Bagian Pengelolaan Uang Saku',
                'filter_gender'  => null,
                'bill_type'      => 'pocket_money',
            ],
            'kebersihan' => [
                'title'          => 'Pos Tagihan Kebersihan',
                'recipient_role' => 'Pengurus Sarana & Kebersihan',
                'unit_label'     => 'Bagian Kebersihan',
                'filter_gender'  => null,
                'bill_type'      => 'kebersihan',
            ],
            'pinjaman' => [
                'title'          => 'Pos Tagihan Pinjaman Santri',
                'recipient_role' => 'Pengelola Pinjaman Santri',
                'unit_label'     => 'Bagian Keuangan (Pinjaman)',
                'filter_gender'  => null,
                'bill_type'      => 'pinjaman',
            ],
            'lainnya' => [
                'title'          => 'Iuran Lainnya / Insidental',
                'recipient_role' => 'Pengurus Pos Terkait',
                'unit_label'     => 'Bagian Keuangan / Umum',
                'filter_gender'  => null,
                'bill_type'      => 'lainnya',
            ],
            default => (function () use ($categoryKey) {
                $cfg = \App\Modules\Keuangan\Models\BillingConfiguration::where('type', $categoryKey)
                    ->orWhereRaw("LOWER(REPLACE(label, ' ', '_')) = ?", [$categoryKey])
                    ->first();
                $title = $cfg?->label ?: ('Pos Tagihan ' . ucwords(str_replace('_', ' ', $categoryKey)));
                $role = $cfg?->manager_role ? ucwords(str_replace(['-', '_'], ' ', $cfg->manager_role)) : 'Pengurus Terkait';
                return [
                    'title'          => $title,
                    'recipient_role' => $role,
                    'unit_label'     => 'Bagian Terkait',
                    'filter_gender'  => null,
                    'bill_type'      => $categoryKey,
                ];
            })(),
        };

        $effectiveGender = $meta['filter_gender'] ?: $targetGender;

        $santriList = [];
        $totalAmount = 0.0;

        // Khusus Titipan Uang Saku
        if ($categoryKey === 'pocket_money') {
            if ($source === 'gateway' || $source === 'all') {
                $gtx = PaymentTransaction::where('status', 'success')
                    ->where('pocket_money_amount', '>', 0)
                    ->where(function ($q) use ($fromCarbon, $toCarbon) {
                        $q->whereBetween('callback_received_at', [$fromCarbon, $toCarbon])
                          ->orWhere(function ($oq) use ($fromCarbon, $toCarbon) {
                              $oq->whereNull('callback_received_at')
                                 ->whereBetween('created_at', [$fromCarbon, $toCarbon]);
                          });
                    })
                    ->when($effectiveGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
                    ->with(['person.roomAssignments' => fn($q) => $q->active()->with('room.dormitory'), 'person.madrasahEnrollments' => fn($q) => $q->where('is_active', true)->with('kelas')])
                    ->get();

                foreach ($gtx as $trx) {
                    $person = $trx->person;
                    $room = $person?->roomAssignments?->first()?->room?->name ?? '-';
                    $amt = (float) $trx->pocket_money_amount;
                    $totalAmount += $amt;

                    $santriList[] = [
                        'nis'          => $person?->nis ?? '-',
                        'name'         => $person?->name ?? '—',
                        'unit_info'    => $room,
                        'period_label' => 'Titipan Uang Saku',
                        'paid_date'    => $trx->created_at->locale('id')->translatedFormat('d M Y, H:i'),
                        'method'       => ($trx->channel_label ?? $trx->payment_channel ?? 'Online') . ' (Online)',
                        'amount'       => $amt,
                    ];
                }
            }

            if ($source === 'kasir' || $source === 'all') {
                $manualSubs = ManualTransferSubmission::where('status', 'approved')
                    ->where('pocket_money_amount', '>', 0)
                    ->where(function ($q) use ($fromCarbon, $toCarbon) {
                        $q->whereBetween('verified_at', [$fromCarbon, $toCarbon])
                          ->orWhere(function ($oq) use ($fromCarbon, $toCarbon) {
                              $oq->whereNull('verified_at')
                                 ->whereBetween('created_at', [$fromCarbon, $toCarbon]);
                          });
                    })
                    ->when($effectiveGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
                    ->when($bankFilter, fn($q, $b) => $q->where('bank_destination', $b))
                    ->with(['person.roomAssignments' => fn($q) => $q->active()->with('room.dormitory')])
                    ->get();

                foreach ($manualSubs as $mSub) {
                    $person = $mSub->person;
                    $room = $person?->roomAssignments?->first()?->room?->name ?? '-';
                    $amt = (float) $mSub->pocket_money_amount;
                    $totalAmount += $amt;

                    $santriList[] = [
                        'nis'          => $person?->nis ?? '-',
                        'name'         => $person?->name ?? '—',
                        'unit_info'    => $room,
                        'period_label' => 'Titipan Uang Saku',
                        'paid_date'    => $mSub->verified_at ? Carbon::parse($mSub->verified_at)->locale('id')->translatedFormat('d M Y, H:i') : '-',
                        'method'       => 'Transfer Bank (Manual)',
                        'amount'       => $amt,
                    ];
                }
            }
        } else {
            // Pos Tagihan Normal
            $billType = $meta['bill_type'];

            $seenCategoryBillPaid = [];

            // 1. Gateway
            if ($source === 'gateway' || $source === 'all') {
                $gtx = PaymentTransaction::where('status', 'success')
                    ->where(function ($q) use ($fromCarbon, $toCarbon) {
                        $q->whereBetween('callback_received_at', [$fromCarbon, $toCarbon])
                          ->orWhere(function ($oq) use ($fromCarbon, $toCarbon) {
                              $oq->whereNull('callback_received_at')
                                 ->whereBetween('created_at', [$fromCarbon, $toCarbon]);
                          });
                    })
                    ->when($effectiveGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
                    ->with(['person.roomAssignments' => fn($q) => $q->active()->with('room.dormitory')])
                    ->get();

                foreach ($gtx as $trx) {
                    $person = $trx->person;
                    $room = $person?->roomAssignments?->first()?->room?->name ?? '-';

                    foreach ($trx->bill_breakdown ?? [] as $item) {
                        $itemType = $item['bill_type'] ?? '';
                        $itemTargetKey = match ($itemType) {
                            'pocket_money'      => 'pocket_money',
                            'syahriah_pondok'   => ($person?->gender === 'P' ? 'syahriah_putri' : 'syahriah_putra'),
                            'syahriah_madrasah' => 'madrasah',
                            'kitab'             => 'kitab',
                            'majek_pagi'        => 'majek_pagi',
                            'majek_sore'        => 'majek_sore',
                            'kas_komplek'       => 'kas_komplek',
                            default             => (!empty($item['config_label']) ? \Illuminate\Support\Str::slug($item['config_label'], '_') : (!empty($itemType) ? $itemType : 'lainnya')),
                        };

                        if ($itemTargetKey !== $categoryKey && $itemType !== $billType) {
                            continue;
                        }

                        if ($categoryKey === 'syahriah_putra' && $person?->gender !== 'L') continue;
                        if ($categoryKey === 'syahriah_putri' && $person?->gender !== 'P') continue;

                        $amt = (float) ($item['pay_portion'] ?? $item['net_amount'] ?? 0);
                        $bId = $item['bill_id'] ?? '';
                        if ($bId) {
                            $seenCategoryBillPaid[$bId] = ($seenCategoryBillPaid[$bId] ?? 0.0) + $amt;
                        }
                        $totalAmount += $amt;

                        $santriList[] = [
                            'nis'          => $person?->nis ?? '-',
                            'name'         => $person?->name ?? '—',
                            'unit_info'    => $room,
                            'period_label' => $item['period_label'] ?? $item['config_label'] ?? $meta['title'],
                            'paid_date'    => $trx->created_at->locale('id')->translatedFormat('d M Y, H:i'),
                            'method'       => ($trx->channel_label ?? $trx->payment_channel ?? 'Online') . ' (Online)',
                            'amount'       => $amt,
                            'is_duplicate' => false,
                        ];
                    }
                }
            }

            // 2. Kasir & Transfer Manual
            if ($source === 'kasir' || $source === 'all') {
                $kasirPayments = BillPayment::where(function ($q) {
                        $q->where('payment_method', 'not like', 'gateway%')
                          ->orWhereNull('payment_method');
                    })
                    ->where(function ($q) use ($dateFrom, $dateTo, $fromCarbon, $toCarbon) {
                        $q->whereBetween('payment_date', [$dateFrom, $dateTo])
                          ->orWhereBetween('created_at', [$fromCarbon, $toCarbon]);
                    })
                    ->when($bankFilter, function ($q, $bank) {
                        $q->where(function ($subQ) use ($bank) {
                            $subQ->where('payment_method', 'like', "%{$bank}%")
                                 ->orWhere('notes', 'like', "%{$bank}%")
                                 ->orWhereHas('bill.person.manualTransferSubmissions', function ($mq) use ($bank) {
                                     $mq->where('status', 'approved')->where('bank_destination', $bank);
                                 });
                        });
                    })
                    ->whereHas('bill', function ($q) use ($billType, $effectiveGender, $categoryKey) {
                        $q->where(function ($bq) use ($billType, $categoryKey) {
                            $bq->where('bill_type', $billType)
                               ->orWhere('bill_type', $categoryKey)
                               ->orWhereHas('config', function ($cq) use ($billType, $categoryKey) {
                                   $cq->where('type', $billType)
                                      ->orWhere('type', $categoryKey)
                                      ->orWhere('label', $categoryKey)
                                      ->orWhereRaw("LOWER(REPLACE(label, ' ', '_')) = ?", [$categoryKey]);
                               });
                        })
                        ->when($effectiveGender, fn($bq, $g) => $bq->whereHas('person', fn($pq) => $pq->where('gender', $g)));
                    })
                    ->with(['bill.person.roomAssignments' => fn($q) => $q->active()->with('room.dormitory'), 'bill.config'])
                    ->get();

                foreach ($kasirPayments as $pay) {
                    $bill = $pay->bill;
                    $person = $bill?->person;
                    $room = $person?->roomAssignments?->first()?->room?->name ?? '-';

                    $type = $bill?->bill_type ?? '';
                    if (in_array($type, \App\Modules\Keuangan\Models\Bill::PENGURUS_BILL_TYPES, true)) {
                        if (!$this->canViewPengurusBilling() || ($pengurusScope !== null && $person?->gender !== $pengurusScope)) {
                            continue;
                        }
                    }

                    $itemTargetKey = match ($type) {
                        'pocket_money'      => 'pocket_money',
                        'syahriah_pondok'   => ($person?->gender === 'P' ? 'syahriah_putri' : 'syahriah_putra'),
                        'syahriah_pengurus' => ($person?->gender === 'P' ? 'syahriah_pengurus_putri' : 'syahriah_pengurus_putra'),
                        'event_pengurus'    => 'event_pengurus',
                        'syahriah_madrasah' => 'madrasah',
                        'kitab'             => 'kitab',
                        'majek_pagi'        => 'majek_pagi',
                        'majek_sore'        => 'majek_sore',
                        'kas_komplek'       => 'kas_komplek',
                        default             => (!empty($bill?->config?->label) ? \Illuminate\Support\Str::slug($bill->config->label, '_') : (!empty($type) ? $type : 'lainnya')),
                    };

                    if ($itemTargetKey !== $categoryKey && $type !== $billType) {
                        continue;
                    }

                    if (in_array($categoryKey, ['syahriah_putra', 'syahriah_pengurus_putra'], true) && $person?->gender !== 'L') continue;
                    if (in_array($categoryKey, ['syahriah_putri', 'syahriah_pengurus_putri'], true) && $person?->gender !== 'P') continue;

                    $amt = (float) $pay->amount_paid;
                    $bId = $bill?->id ?? '';
                    $billAmount = (float) ($bill?->amount ?? 0.0);
                    $prevAccum = $bId ? ($seenCategoryBillPaid[$bId] ?? 0.0) : 0.0;
                    $newAccum = $prevAccum + $amt;
                    if ($bId) {
                        $seenCategoryBillPaid[$bId] = $newAccum;
                    }

                    $isOverpaid = $bId && $billAmount > 0 && ($newAccum > $billAmount + 0.01);
                    $methodLabel = strtoupper($pay->payment_method ?? 'Kasir');
                    if ($isOverpaid) {
                        $methodLabel .= ' [OVERPAID]';
                    }

                    $totalAmount += $amt;

                    $santriList[] = [
                        'nis'          => $person?->nis ?? '-',
                        'name'         => $person?->name ?? '—',
                        'unit_info'    => $room,
                        'period_label' => $bill?->period_formatted ?: ($bill?->config?->label ?: $meta['title']),
                        'paid_date'    => $pay->payment_date ? Carbon::parse($pay->payment_date)->locale('id')->translatedFormat('d M Y') : '-',
                        'method'       => $methodLabel,
                        'amount'       => $amt,
                        'is_duplicate' => $isOverpaid,
                    ];
                }
            }
        }

        return [
            'meta'         => $meta,
            'total_amount' => $totalAmount,
            'santri_list'  => $santriList,
        ];
    }

    /**
     * Helper to discover all active category keys for the period and filters.
     */
    public function getActiveSettlementCategoryKeys(Request $request, ?string $targetGender = null): array
    {
        $baseKeys = match ($targetGender) {
            'L' => ['syahriah_putra', 'madrasah', 'kitab', 'majek_pagi', 'majek_sore', 'pocket_money'],
            'P' => ['syahriah_putri', 'madrasah', 'kitab', 'majek_pagi', 'majek_sore', 'pocket_money'],
            default => ['syahriah_putra', 'syahriah_putri', 'madrasah', 'kitab', 'majek_pagi', 'majek_sore', 'pocket_money'],
        };

        $dateFrom   = $request->query('date_from', now()->startOfMonth()->toDateString());
        $dateTo     = $request->query('date_to', now()->toDateString());
        $source     = $request->query('source', 'all');
        $bankFilter = $request->query('bank', '');

        $fromCarbon = Carbon::parse($dateFrom)->startOfDay();
        $toCarbon   = Carbon::parse($dateTo)->endOfDay();

        $discoveredKeys = [];

        // 1. Kasir Payments in the period
        if ($source === 'kasir' || $source === 'all') {
            $kasirPayments = BillPayment::where(function ($q) {
                    $q->where('payment_method', 'not like', 'gateway%')
                      ->orWhereNull('payment_method');
                })
                ->where(function ($q) use ($dateFrom, $dateTo, $fromCarbon, $toCarbon) {
                    $q->whereBetween('payment_date', [$dateFrom, $dateTo])
                      ->orWhereBetween('created_at', [$fromCarbon, $toCarbon]);
                })
                ->when($targetGender, fn($q, $g) => $q->whereHas('bill.person', fn($pq) => $pq->where('gender', $g)))
                ->when($bankFilter, function ($q, $bank) {
                    $q->where(function ($subQ) use ($bank) {
                        $subQ->where('payment_method', 'like', "%{$bank}%")
                             ->orWhere('notes', 'like', "%{$bank}%")
                             ->orWhereHas('bill.person.manualTransferSubmissions', function ($mq) use ($bank) {
                                 $mq->where('status', 'approved')->where('bank_destination', $bank);
                             });
                    });
                })
                ->with(['bill.person', 'bill.config'])
                ->get();

            $canViewPengurus = $this->canViewPengurusBilling();
            $pengurusScope   = auth()->user()?->pengurusGenderScope();
            foreach ($kasirPayments as $pay) {
                $bill = $pay->bill;
                $person = $bill?->person;
                $type = $bill?->bill_type ?? '';
                if (in_array($type, \App\Modules\Keuangan\Models\Bill::PENGURUS_BILL_TYPES, true)) {
                    if (!$canViewPengurus || ($pengurusScope !== null && $person?->gender !== $pengurusScope)) {
                        continue;
                    }
                }

                $targetKey = match ($type) {
                    'pocket_money'      => 'pocket_money',
                    'syahriah_pondok'   => ($person?->gender === 'P' ? 'syahriah_putri' : 'syahriah_putra'),
                    'syahriah_pengurus' => ($person?->gender === 'P' ? 'syahriah_pengurus_putri' : 'syahriah_pengurus_putra'),
                    'event_pengurus'    => 'event_pengurus',
                    'syahriah_madrasah' => 'madrasah',
                    'kitab'             => 'kitab',
                    'majek_pagi'        => 'majek_pagi',
                    'majek_sore'        => 'majek_sore',
                    'kas_komplek'       => 'kas_komplek',
                    default             => (!empty($bill?->config?->label) ? \Illuminate\Support\Str::slug($bill->config->label, '_') : (!empty($type) ? $type : 'lainnya')),
                };
                if ($targetKey !== 'kas_komplek') {
                    $discoveredKeys[$targetKey] = true;
                }
            }
        }

        // 2. Gateway Transactions in the period
        if ($source === 'gateway' || $source === 'all') {
            $gatewayTrx = PaymentTransaction::where('status', 'success')
                ->where(function ($q) use ($fromCarbon, $toCarbon) {
                    $q->whereBetween('callback_received_at', [$fromCarbon, $toCarbon])
                      ->orWhere(function ($oq) use ($fromCarbon, $toCarbon) {
                          $oq->whereNull('callback_received_at')
                             ->whereBetween('created_at', [$fromCarbon, $toCarbon]);
                      });
                })
                ->when($targetGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
                ->with('person')
                ->get();

            foreach ($gatewayTrx as $trx) {
                $person = $trx->person;
                foreach ($trx->bill_breakdown ?? [] as $item) {
                    $type = $item['bill_type'] ?? '';
                    $targetKey = match ($type) {
                        'pocket_money'      => 'pocket_money',
                        'syahriah_pondok'   => ($person?->gender === 'P' ? 'syahriah_putri' : 'syahriah_putra'),
                        'syahriah_madrasah' => 'madrasah',
                        'kitab'             => 'kitab',
                        'majek_pagi'        => 'majek_pagi',
                        'majek_sore'        => 'majek_sore',
                        'kas_komplek'       => 'kas_komplek',
                        default             => (!empty($item['config_label']) ? \Illuminate\Support\Str::slug($item['config_label'], '_') : (!empty($type) ? $type : 'lainnya')),
                    };
                    if ($targetKey !== 'kas_komplek') {
                        $discoveredKeys[$targetKey] = true;
                    }
                }
            }
        }

        return array_values(array_unique(array_merge($baseKeys, array_keys($discoveredKeys))));
    }

    /**
     * Download Batch Slip Serah Terima (Seluruh Pos & Asrama dalam 1 Dokumen PDF).
     */
    public function downloadBatchSlipsPdf(Request $request): Response
    {
        try {
            $this->preparePdfEnvironment();
            $genderScope = $this->resolveGenderScope();
            $targetGender = $genderScope ?: ($request->filled('gender') ? $request->query('gender') : null);

            $dateFrom   = $request->query('date_from', now()->startOfMonth()->toDateString());
            $dateTo     = $request->query('date_to', now()->toDateString());
            $appName    = config('app.name', 'Pondok Pesantren Al-Fithroh');
            $periodLabel = Carbon::parse($dateFrom)->locale('id')->translatedFormat('d M Y') . ' s/d ' . Carbon::parse($dateTo)->locale('id')->translatedFormat('d M Y');

            $categoryFilter = $request->query('category', '');

            $categoryKeys = $this->getActiveSettlementCategoryKeys($request, $targetGender);

            if (!empty($categoryFilter)) {
                if ($categoryFilter === 'kas_komplek') {
                    $categoryKeys = [];
                } elseif ($categoryFilter === 'syahriah_pondok') {
                    $categoryKeys = array_values(array_filter($categoryKeys, fn($k) => str_contains($k, 'syahriah')));
                } elseif ($categoryFilter === 'majek') {
                    $categoryKeys = array_values(array_filter($categoryKeys, fn($k) => in_array($k, ['majek_pagi', 'majek_sore'])));
                } else {
                    $categoryKeys = array_values(array_filter($categoryKeys, fn($k) => $k === $categoryFilter));
                }
            }

            $slips = [];

            foreach ($categoryKeys as $catKey) {
                $catData = $this->getCategorySlipData($request, $catKey);
                if ($catData['total_amount'] > 0) {
                    $slips[] = [
                        'type'         => 'kategori',
                        'meta'         => $catData['meta'],
                        'total_amount' => $catData['total_amount'],
                        'santri_list'  => $catData['santri_list'],
                    ];
                }
            }

            if (empty($categoryFilter) || $categoryFilter === 'kas_komplek') {
                $dormitories = Dormitory::active()
                    ->when($targetGender, fn($q, $g) => $q->where('gender', $g))
                    ->orderByRaw("gender ASC, name ASC")->get();

                foreach ($dormitories as $dorm) {
                    $dormData = $this->getDormitorySlipData($request, $dorm->id);
                    if ($dormData['total_amount'] > 0) {
                        $slips[] = [
                            'type'         => 'komplek',
                            'meta'         => [
                                'title'          => 'Kas Komplek ' . $dorm->name,
                                'recipient_role' => 'Bendahara ' . $dorm->name,
                                'unit_label'     => 'Asrama ' . ($dorm->gender === 'P' ? 'Putri' : 'Putra'),
                            ],
                            'dormitory'    => $dorm,
                            'total_amount' => $dormData['total_amount'],
                            'santri_list'  => $dormData['santri_list'],
                        ];
                    }
                }
            }

            $data = [
                'app_name'     => $appName,
                'period_label' => $periodLabel,
                'slips'        => $slips,
                'generated_at' => now()->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
                'generated_by' => auth()->user()?->name ?? 'Bendahara Pusat',
            ];

            $pdf = $this->renderPdfView('pdf.slip-batch-all', $data, 'portrait');

            $catSuffix = !empty($categoryFilter) ? '-' . \Illuminate\Support\Str::slug($categoryFilter) : '';

            return $pdf->stream('Batch-Slip-Serah-Terima' . $catSuffix . '-' . Carbon::parse($dateFrom)->format('Ymd') . '.pdf');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Settlement Batch Slips Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return new Response('<div style="font-family:sans-serif;padding:30px;max-width:800px;margin:30px auto;background:#fff1f2;border:1.5px solid #f43f5e;border-radius:12px;color:#881337;">'
                . '<h2 style="margin-top:0;color:#e11d48;">Terjadi Kesalahan Saat Menghasilkan Batch Slip PDF</h2>'
                . '<p><strong>Pesan:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>'
                . '<p><strong>Lokasi File:</strong> ' . htmlspecialchars($e->getFile()) . ' (Baris ' . $e->getLine() . ')</p>'
                . '<pre style="background:#ffffff;padding:15px;border-radius:8px;font-size:11px;overflow-x:auto;border:1px solid #fecdd3;color:#475569;">' . htmlspecialchars($e->getTraceAsString()) . '</pre>'
                . '</div>', 500, ['Content-Type' => 'text/html; charset=UTF-8']);
        }
    }

    /**
     * Download PDF Berita Acara Rekonsiliasi & Tutup Buku Kas dari Snapshot.
     */
    public function downloadSnapshotPdf(Request $request, string $id): Response
    {
        $this->preparePdfEnvironment();
        $genderScope = $this->resolveGenderScope();
        $snapshot = FundDistribution::with('distributor')->findOrFail($id);

        if ($genderScope && $snapshot->gender !== 'A' && $snapshot->gender !== $genderScope) {
            abort(403, 'Akses ditolak untuk arsip rekonsiliasi unit ini.');
        }

        $appName = config('app.name', 'Pondok Pesantren Al-Fithroh');
        $periodLabel = $snapshot->period_from->locale('id')->translatedFormat('d M Y') . ' s/d ' . $snapshot->period_to->locale('id')->translatedFormat('d M Y');

        $data = [
            'app_name'     => $appName,
            'snapshot'     => $snapshot,
            'period_label' => $periodLabel,
            'breakdown'    => $snapshot->breakdown ?? [],
            'generated_at' => now()->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
            'generated_by' => auth()->user()?->name ?? 'Bendahara Pusat',
        ];

        $pdf = $this->renderPdfView('pdf.berita-acara-settlement', $data, 'portrait');

        return $pdf->stream('Berita-Acara-Rekonsiliasi-Kas-' . $snapshot->period_from->format('Ymd') . '.pdf');
    }

    private function canViewPengurusBilling(): bool
    {
        $user = auth()->user();
        if (!$user || $user->isPengurusGenderBlocked()) {
            return false;
        }
        return $user->hasRole('super-admin') || $user->can('view-tagihan-pengurus') || $user->can('manage-tagihan-pengurus');
    }

    private function matchesCategoryFilter(?string $selected, string $targetKey, string $type): bool
    {
        if (empty($selected)) {
            return true;
        }

        if ($selected === $targetKey || $selected === $type) {
            return true;
        }

        if ($selected === 'syahriah_pondok' && in_array($targetKey, ['syahriah_putra', 'syahriah_putri', 'syahriah_pondok'])) {
            return true;
        }

        if ($selected === 'syahriah_pengurus' && in_array($targetKey, ['syahriah_pengurus_putra', 'syahriah_pengurus_putri', 'syahriah_pengurus'])) {
            return true;
        }

        if ($selected === 'madrasah' && in_array($targetKey, ['madrasah', 'syahriah_madrasah'])) {
            return true;
        }

        if ($selected === 'majek' && in_array($targetKey, ['majek_pagi', 'majek_sore'])) {
            return true;
        }

        return false;
    }

    private function allocateToCategory(array &$categories, string $type, float $amt, ?string $gender = null, ?string $customLabel = null): void
    {
        switch ($type) {
            case 'pocket_money':
                $categories['pocket_money']['amount'] += $amt;
                $categories['pocket_money']['count']++;
                break;
            case 'syahriah_pondok':
                if ($gender === 'P') {
                    $categories['syahriah_putri']['amount'] += $amt;
                    $categories['syahriah_putri']['count']++;
                } else {
                    $categories['syahriah_putra']['amount'] += $amt;
                    $categories['syahriah_putra']['count']++;
                }
                break;
            case 'syahriah_pengurus':
                $pengurusKey = $gender === 'P' ? 'syahriah_pengurus_putri' : 'syahriah_pengurus_putra';
                if (isset($categories[$pengurusKey])) {
                    $categories[$pengurusKey]['amount'] += $amt;
                    $categories[$pengurusKey]['count']++;
                }
                break;
            case 'event_pengurus':
                if (isset($categories['event_pengurus'])) {
                    $categories['event_pengurus']['amount'] += $amt;
                    $categories['event_pengurus']['count']++;
                }
                break;
            case 'syahriah_madrasah':
                $categories['madrasah']['amount'] += $amt;
                $categories['madrasah']['count']++;
                break;
            case 'kitab':
                $categories['kitab']['amount'] += $amt;
                $categories['kitab']['count']++;
                break;
            case 'majek_pagi':
                $categories['majek_pagi']['amount'] += $amt;
                $categories['majek_pagi']['count']++;
                break;
            case 'majek_sore':
                $categories['majek_sore']['amount'] += $amt;
                $categories['majek_sore']['count']++;
                break;
            case 'kas_komplek':
                $categories['kas_komplek']['amount'] += $amt;
                $categories['kas_komplek']['count']++;
                break;
            default:
                $key = !empty($customLabel) ? \Illuminate\Support\Str::slug($customLabel, '_') : (!empty($type) ? $type : 'lainnya');
                if (!isset($categories[$key])) {
                    $label = $customLabel ?: ucwords(str_replace('_', ' ', $key));
                    $categories[$key] = [
                        'label'  => $label,
                        'desc'   => 'Pos Tagihan ' . $label,
                        'amount' => 0.0,
                        'count'  => 0,
                    ];
                }
                $categories[$key]['amount'] += $amt;
                $categories[$key]['count']++;
                break;
        }
    }
}
