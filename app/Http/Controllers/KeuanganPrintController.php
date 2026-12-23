<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Modules\Core\Models\Person;
use App\Modules\Keuangan\Models\Bill;
use App\Modules\Kepengasuhan\Models\Dormitory;
use App\Modules\Madrasah\Models\MadrasahKelas;
use App\Modules\Madrasah\Models\MadrasahEnrollment;
use Illuminate\View\View;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

use App\Modules\Keuangan\Models\BillingConfiguration;
use App\Traits\HasGenderScope;

class KeuanganPrintController extends Controller
{
    use HasGenderScope;

    /** Render the existing checklist data/view as a fixed-size PDF on the server. */
    public function checklistPdf(Request $request, string $type, ?string $id = null): Response
    {
        $view = match ($type) {
            'komplek' => $this->checklistKomplek($request),
            'kelas' => $this->checklistKelas($request),
            'config' => $this->checklistConfig($id ?? abort(404), $request),
            'pengurus-bulanan' => $this->checklistPengurusBulanan($request),
            'pengurus-event' => $this->checklistPengurusEvent($request, $id ?? abort(404)),
            default => abort(404),
        };

        $paperSize = $request->query('paper_size') === 'f4' ? 'f4' : 'a4';
        $defaultLandscape = str_contains($view->name(), 'monthly')
            || str_contains($view->name(), 'pengurus-event');
        $orientation = in_array($request->query('orientation'), ['landscape', 'portrait'], true)
            ? $request->query('orientation')
            : ($defaultLandscape ? 'landscape' : 'portrait');
        $landscape = $orientation === 'landscape';
        $dimensions = $paperSize === 'f4'
            ? ($landscape ? [0, 0, 935.43, 609.45] : [0, 0, 609.45, 935.43])
            : 'a4';
        $orientation = $landscape ? 'landscape' : 'portrait';

        $pageSize = $paperSize === 'f4'
            ? ($landscape ? '330mm 215mm' : '215mm 330mm')
            : ($landscape ? 'A4 landscape' : 'A4 portrait');
        $html = str_replace('</head>', '<style>@page { size: ' . $pageSize . '; margin: 10mm 12mm; } .no-print, .toolbar { display: none !important; } table.grid { width: 100%; table-layout: fixed; } table.grid td:nth-child(2) { white-space: normal !important; overflow-wrap: break-word; word-wrap: break-word; } .meta-container { display: block !important; } .meta-item { display: block !important; margin: 2px 0; } .meta-label { display: inline-block; } .signature-container { display: table !important; width: 100%; table-layout: fixed; } .signature-box { display: table-cell !important; width: 33%; }</style></head>', $view->render());

        $tempDir = storage_path('app/dompdf-temp');
        if (!is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $filename = 'Checklist-' . str_replace('-', '-', $type) . '.pdf';

        return Pdf::loadHTML($html)
            ->setPaper($dimensions, $orientation)
            ->setOption('tempDir', $tempDir)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', 'DejaVu Sans')
            ->stream($filename);
    }

    public function checklistKomplek(Request $request): View
    {
        $dormitoryId = $request->query('dormitory_id');
        if (is_array($dormitoryId)) {
            $dormitoryId = head($dormitoryId);
        }
        $dormitoryId = trim($dormitoryId);

        $billType    = $request->query('bill_type', 'syahriah_pondok');
        $month       = (int) $request->query('month', now()->month);
        $year        = (int) $request->query('year', now()->year);

        $dormitory = Dormitory::findOrFail($dormitoryId);

        $query = Person::whereHas('activeRoles', fn($q) =>
            $q->where('role_type', 'santri')->where('enrollment_status', 'aktif')
        )
        ->whereIn('id', function($q) use ($dormitoryId) {
            $q->select('person_id')
              ->from('room_assignments')
              ->join('rooms', 'rooms.id', '=', 'room_assignments.room_id')
              ->where('rooms.dormitory_id', $dormitoryId)
              ->where('room_assignments.is_active', true)
              ->where('room_assignments.valid_from', '<=', now())
              ->where(function ($sub) {
                  $sub->whereNull('room_assignments.valid_until')
                      ->orWhere('room_assignments.valid_until', '>=', now());
              });
        })
        ->when($this->genderScope(), fn($q, $g) => $q->where('gender', $g))
        ->orderBy('name');

        $santriList = $query->get();

        // Get relevant 4 months columns
        $months = [];
        for ($i = 3; $i >= 0; $i--) {
            $date = now()->setDate($year, $month, 1)->subMonths($i);
            $key  = $date->format('n') . '-' . $date->format('Y');
            $months[$key] = $date->locale('id')->translatedFormat('M Y');
        }

        $gridData = $santriList->map(function ($santri) use ($months, $billType, $month, $year) {
            $bills = [];
            foreach ($months as $periodKey => $periodLabel) {
                [$m, $y] = explode('-', $periodKey);
                $bill = Bill::where('person_id', $santri->id)
                    ->where('bill_type', $billType)
                    ->where('period_month', (int)$m)
                    ->where('period_year', (int)$y)
                    ->first();
                $bills[$periodKey] = $bill;
            }

            // Calculate oldest display month boundary
            $firstMonthKey = array_key_first($months);
            [$firstM, $firstY] = explode('-', $firstMonthKey);

            // Query accumulated unpaid bills older than the oldest displayed month
            $tunggakanLama = Bill::where('person_id', $santri->id)
                ->where('bill_type', $billType)
                ->whereIn('status', ['unpaid', 'partial'])
                ->where(function($q) use ($firstM, $firstY) {
                    $q->where('period_year', '<', (int)$firstY)
                      ->orWhere(function($sub) use ($firstM, $firstY) {
                          $sub->where('period_year', (int)$firstY)
                              ->where('period_month', '<', (int)$firstM);
                      })
                      ->orWhere(function($sub) use ($firstY) {
                          $sub->where('period_year', (int)$firstY)
                              ->whereNull('period_month');
                      });
                })
                ->get();

            $tunggakanLamaSum = $tunggakanLama->sum(fn($b) => $b->amount - $b->amount_paid);

            // Query prepaid until label (furthest future paid month)
            $furthestPaidBill = Bill::where('person_id', $santri->id)
                ->where('bill_type', $billType)
                ->where('status', 'paid')
                ->where(function($q) use ($month, $year) {
                    $q->where('period_year', '>', (int)$year)
                      ->orWhere(function($sub) use ($month, $year) {
                          $sub->where('period_year', (int)$year)
                              ->where('period_month', '>', (int)$month);
                      });
                })
                ->orderBy('period_year', 'desc')
                ->orderBy('period_month', 'desc')
                ->first();

            $lunasDiMukaLabel = null;
            if ($furthestPaidBill) {
                $lunasDiMukaLabel = \Carbon\Carbon::create($furthestPaidBill->period_year, $furthestPaidBill->period_month, 1)
                    ->locale('id')
                    ->translatedFormat('M Y');
            }

            return [
                'person' => $santri,
                'bills' => $bills,
                'tunggakanLamaSum' => $tunggakanLamaSum,
                'lunasDiMukaLabel' => $lunasDiMukaLabel,
            ];
        });

        return view('print.checklist-komplek', compact('dormitory', 'billType', 'months', 'gridData', 'month', 'year'));
    }

    public function checklistKelas(Request $request): View
    {
        $kelasIdStr = $request->query('kelas_ids') ?: $request->query('kelas_id');
        $kelasIds = [];
        if ($kelasIdStr) {
            if (is_array($kelasIdStr)) {
                $kelasIds = collect($kelasIdStr)->flatten()->toArray();
            } else {
                $kelasIds = explode(',', $kelasIdStr);
            }
        }
        $kelasIds = array_filter(array_map('trim', $kelasIds));

        $billType = $request->query('bill_type', 'syahriah_madrasah');
        $semester = (int) $request->query('semester', now()->month <= 6 ? 1 : 2);
        $year     = (int) $request->query('year', now()->year);
        $paperSize = $request->query('paper_size', 'a4');
        $pageBreakMode = $request->query('page_break_mode', $request->boolean('page_break_room') ? 'room' : 'none');
        $pageBreakMode = in_array($pageBreakMode, ['none', 'class'], true) ? $pageBreakMode : 'class';
        $pageBreakRoom = $pageBreakMode === 'class';
        $blankRowsPlacement = $request->query('blank_rows_placement', 'group') === 'end' ? 'end' : 'group';

        $kelasList = MadrasahKelas::whereIn('id', $kelasIds)->get();
        $dormitories = collect();

        $configId = $request->query('config_id');
        $config = $configId
            ? BillingConfiguration::forSantri()->find($configId)
            : null;
        if (!$config) {
            $config = BillingConfiguration::forSantri()->where('type', $billType)->first();
        }
        if (!$config) {
            $config = new BillingConfiguration([
                'type' => $billType,
                'label' => ucwords(str_replace('_', ' ', $billType)),
                'amount' => 0,
                'interval' => 'semester',
                'target_type' => 'kelas',
            ]);
        }

        $santriList = Person::select(
            'persons.*',
            'madrasah_kelas.name as kelas_name',
            'madrasah_kelas.academic_year as kelas_academic_year',
            'madrasah_kelas.jenjang as kelas_jenjang',
            'rooms.name as room_name',
            'dormitories.name as dormitory_name'
        )
            ->join('madrasah_enrollments', 'madrasah_enrollments.person_id', '=', 'persons.id')
            ->join('madrasah_kelas', 'madrasah_kelas.id', '=', 'madrasah_enrollments.kelas_id')
            ->leftJoin('room_assignments', function($join) {
                $join->on('room_assignments.person_id', '=', 'persons.id')
                     ->where('room_assignments.is_active', '=', true);
            })
            ->leftJoin('rooms', 'rooms.id', '=', 'room_assignments.room_id')
            ->leftJoin('dormitories', 'dormitories.id', '=', 'rooms.dormitory_id')
            ->whereIn('madrasah_enrollments.kelas_id', $kelasIds)
            ->where('madrasah_enrollments.is_active', true)
            ->when($this->genderScope(), fn($q, $g) => $q->where('persons.gender', $g))
            ->orderBy('madrasah_kelas.name')
            ->orderBy('persons.name')
            ->get();

        $exceptions = $config->id 
            ? \App\Modules\Keuangan\Models\BillingException::where('billing_config_id', $config->id)->get()->keyBy('person_id')
            : collect();

        $getExpectedTariff = function ($santriId) use ($config, $exceptions) {
            $exception = $exceptions->get($santriId);
            if (!$exception) {
                return [
                    'amount' => (float)$config->amount,
                    'note'   => null,
                ];
            }

            if ($exception->exception_type === 'waived') {
                $amount = 0.00;
                $defaultNote = 'Bebas (100%)';
            } elseif ($exception->exception_type === 'discount') {
                $amount = max(0.00, (float)$config->amount - (float)$exception->amount);
                $defaultNote = 'Diskon';
            } elseif ($exception->exception_type === 'custom_rate') {
                $amount = (float)$exception->amount;
                $defaultNote = 'Tarif Khusus';
            } else {
                $amount = (float)$config->amount;
                $defaultNote = null;
            }

            $note = $defaultNote;
            if ($exception->notes) {
                $cleanNotes = trim($exception->notes);
                if (preg_match('/kakak|adek/i', $cleanNotes)) {
                    $note = 'Kakak adek';
                } elseif (mb_strlen($cleanNotes) <= 15) {
                    $note = $cleanNotes;
                }
            }

            return [
                'amount' => $amount,
                'note'   => $note,
            ];
        };

        if ($config->can_be_installment) {
            $maxTerms = Bill::where('billing_config_id', $config->id)
                ->whereNotNull('parent_bill_id')
                ->whereIn('person_id', $santriList->pluck('id'))
                ->get()
                ->groupBy('parent_bill_id')
                ->map(fn($group) => $group->count())
                ->max() ?: 3;

            $terms = range(1, $maxTerms);

            $gridData = $santriList->map(function ($santri) use ($config, $terms, $getExpectedTariff) {
                $parentBill = Bill::with('payments')->where('person_id', $santri->id)
                    ->where(fn($q) => $this->applyStrictConfigScope($q, $config))
                    ->where('status', '!=', 'cancelled')
                    ->whereNull('parent_bill_id')
                    ->first();

                $childBills = $parentBill 
                    ? Bill::where('parent_bill_id', $parentBill->id)->orderBy('due_date')->get()
                    : collect();

                $bills = [];
                if ($childBills->isNotEmpty()) {
                    foreach ($terms as $t) {
                        $bills[$t] = $childBills->get($t - 1);
                    }
                } else {
                    $payments = $parentBill ? $parentBill->payments()->orderBy('created_at')->get() : collect();
                    if ($payments->isNotEmpty()) {
                        foreach ($terms as $t) {
                            $pm = $payments->get($t - 1);
                            if ($pm) {
                                $bills[$t] = (object)[
                                    'amount_paid' => (float)$pm->amount_paid,
                                    'status' => ($parentBill && $parentBill->status === 'paid' && $t === $payments->count()) ? 'paid' : 'partial',
                                ];
                            } else {
                                $bills[$t] = null;
                            }
                        }
                    } else {
                        foreach ($terms as $t) {
                            if ($t === 1 && $parentBill && $parentBill->amount_paid > 0) {
                                $bills[$t] = (object)[
                                    'amount_paid' => (float)$parentBill->amount_paid,
                                    'status' => $parentBill->status,
                                ];
                            } else {
                                $bills[$t] = null;
                            }
                        }
                    }
                }

                $jenjangLabel = match ($santri->kelas_jenjang) {
                    'ula'    => 'Ula (Ibtidaiyah)',
                    'wustho' => 'Wustho (Tsanawiyah)',
                    'ulya'   => 'Ulya (Aliyah)',
                    default  => $santri->kelas_jenjang,
                };

                $tariffInfo = $getExpectedTariff($santri->id);

                return [
                    'person' => $santri,
                    'kelas_name' => $santri->kelas_name,
                    'kelas_academic_year' => $santri->kelas_academic_year,
                    'kelas_jenjang' => $jenjangLabel,
                    'room_name' => $santri->room_name,
                    'dormitory_name' => $santri->dormitory_name,
                    'parentBill' => $parentBill,
                    'bills' => $bills,
                    'expectedAmount' => $tariffInfo['amount'],
                    'exceptionNote' => $tariffInfo['note'],
                    'tunggakanLamaSum' => 0.00,
                ];
            });

            $extraBlankRows = max(0, (int) $request->query('blank_rows', 0));
            $printMode = $request->query('print_mode', 'history');
            return view('print.checklist-config-installment', compact('config', 'dormitories', 'kelasList', 'terms', 'gridData', 'paperSize', 'pageBreakMode', 'pageBreakRoom', 'blankRowsPlacement', 'extraBlankRows', 'printMode'));
        } else {
            $layoutType = $config->interval;

            if (in_array($layoutType, ['semester', '2x_yearly', 'caturwulan', '3x_yearly', 'triwulan', '4x_yearly'])) {
                if (in_array($layoutType, ['caturwulan', '3x_yearly'])) {
                    $periods = [
                        "1-{$year}" => "Caturwulan 1",
                        "2-{$year}" => "Caturwulan 2",
                        "3-{$year}" => "Caturwulan 3",
                    ];
                } elseif (in_array($layoutType, ['triwulan', '4x_yearly'])) {
                    $periods = [
                        "1-{$year}" => "Triwulan 1",
                        "2-{$year}" => "Triwulan 2",
                        "3-{$year}" => "Triwulan 3",
                        "4-{$year}" => "Triwulan 4",
                    ];
                } else {
                    $periods = [];
                    $prevSem  = $semester === 1 ? 2 : 1;
                    $prevYear = $semester === 1 ? $year - 1 : $year;
                    $periods["{$prevSem}-{$prevYear}"] = "Sem {$prevSem} / {$prevYear}";
                    $periods["{$semester}-{$year}"]    = "Sem {$semester} / {$year}";
                }

                $gridData = $santriList->map(function ($santri) use ($periods, $config, $year, $semester, $getExpectedTariff) {
                    $bills = [];
                    foreach ($periods as $periodKey => $periodLabel) {
                        [$sem, $yr] = explode('-', $periodKey);
                        $bill = Bill::where('person_id', $santri->id)
                            ->where(fn($q) => $this->applyStrictConfigScope($q, $config))
                            ->where('status', '!=', 'cancelled')
                            ->where('period_year', (int)$yr)
                            ->where(function($q) use ($sem) {
                                if ((int)$sem === 1) {
                                    $q->where('period_sub', 1)
                                      ->orWhere(function($sub) {
                                          $sub->whereNull('period_sub')
                                              ->where(function($m) {
                                                  $m->where('period_month', 1)
                                                    ->orWhere(function($sm) {
                                                        $sm->where('period_month', '<=', 6)
                                                           ->where('period_month', '!=', 2);
                                                    });
                                              });
                                      });
                                } else {
                                    $q->where('period_sub', 2)
                                      ->orWhere(function($sub) {
                                          $sub->whereNull('period_sub')
                                              ->where(function($m) {
                                                  $m->whereIn('period_month', [2, 7, 8, 9, 10, 11, 12]);
                                              });
                                      });
                                }
                            })
                            ->first();
                        $bills[$periodKey] = $bill;
                    }

                    $firstPeriodKey = array_key_first($periods);
                    [$firstSem, $firstYr] = explode('-', $firstPeriodKey);
                    $tunggakanLama = Bill::where('person_id', $santri->id)
                        ->where(fn($q) => $this->applyStrictConfigScope($q, $config))
                        ->whereIn('status', ['unpaid', 'partial'])
                        ->where(function($q) use ($firstSem, $firstYr) {
                            $q->where('period_year', '<', (int)$firstYr)
                              ->orWhere(function($sub) use ($firstSem, $firstYr) {
                                  $sub->where('period_year', (int)$firstYr)
                                      ->where(function($pNull) use ($firstSem) {
                                          $pNull->where(function($sq) use ($firstSem) {
                                              if ((int)$firstSem === 2) {
                                                  $sq->where('period_sub', 1)->orWhere('period_month', 1);
                                              } else {
                                                  $sq->whereNull('period_month')->whereNull('period_sub');
                                              }
                                          });
                                      });
                              });
                        })
                        ->get();
                    $tunggakanLamaSum = $tunggakanLama->sum(fn($b) => $b->amount - $b->amount_paid);

                    $furthestPaidBill = Bill::where('person_id', $santri->id)
                        ->where('billing_config_id', $config->id)
                        ->where('status', 'paid')
                        ->where(function($q) use ($semester, $year) {
                            $q->where('period_year', '>', (int)$year)
                              ->orWhere(function($sub) use ($semester, $year) {
                                  $sub->where('period_year', (int)$year)
                                      ->where('period_month', '>', (int)$semester);
                              });
                        })
                        ->orderBy('period_year', 'desc')
                        ->orderBy('period_month', 'desc')
                        ->first();

                    $lunasDiMukaLabel = null;
                    if ($furthestPaidBill) {
                        $furthestSem = $furthestPaidBill->period_sub ?: ($furthestPaidBill->period_month > 6 ? 2 : ($furthestPaidBill->period_month ?: 1));
                        $lunasDiMukaLabel = "Sem {$furthestSem} / {$furthestPaidBill->period_year}";
                    }

                    $jenjangLabel = match ($santri->kelas_jenjang) {
                        'ula'    => 'Ula (Ibtidaiyah)',
                        'wustho' => 'Wustho (Tsanawiyah)',
                        'ulya'   => 'Ulya (Aliyah)',
                        default  => $santri->kelas_jenjang,
                    };

                    $tariffInfo = $getExpectedTariff($santri->id);

                    return [
                        'person' => $santri,
                        'kelas_name' => $santri->kelas_name,
                        'kelas_academic_year' => $santri->kelas_academic_year,
                        'kelas_jenjang' => $jenjangLabel,
                        'room_name' => $santri->room_name,
                        'dormitory_name' => $santri->dormitory_name,
                        'bills' => $bills,
                        'expectedAmount' => $tariffInfo['amount'],
                        'exceptionNote' => $tariffInfo['note'],
                        'tunggakanLamaSum' => $tunggakanLamaSum,
                        'lunasDiMukaLabel' => $lunasDiMukaLabel,
                    ];
                });

                $extraBlankRows = max(0, (int) $request->query('blank_rows', 0));
                $printMode = $request->query('print_mode', 'history');
                return view('print.checklist-config-semester', compact('config', 'dormitories', 'kelasList', 'periods', 'gridData', 'year', 'paperSize', 'pageBreakMode', 'pageBreakRoom', 'blankRowsPlacement', 'extraBlankRows', 'printMode'));
            } elseif ($layoutType === 'monthly') {
                $yearRangeMode = $request->query('year_range', '1_year');
                $extraBlankRows = max(0, (int) $request->query('blank_rows', 0));

                $months = [];
                $yearsHeader = [];
                $yearsCount = ($yearRangeMode === '2_years') ? 2 : 1;

                for ($yOffset = 0; $yOffset < $yearsCount; $yOffset++) {
                    $yr = $year + $yOffset;
                    $yearsHeader[$yr] = 12;
                    for ($m = 1; $m <= 12; $m++) {
                        $date = now()->setDate($yr, $m, 1);
                        $key  = $m . '-' . $yr;
                        $months[$key] = $date->locale('id')->translatedFormat('M');
                    }
                }

                $gridData = $santriList->map(function ($santri) use ($months, $config, $year, $getExpectedTariff) {
                    $bills = [];
                    foreach ($months as $periodKey => $periodLabel) {
                        [$m, $y] = explode('-', $periodKey);
                        $bill = Bill::where('person_id', $santri->id)
                            ->where(fn($q) => $this->applyStrictConfigScope($q, $config))
                            ->where('status', '!=', 'cancelled')
                            ->where('period_month', (int)$m)
                            ->where('period_year', (int)$y)
                            ->first();
                        $bills[$periodKey] = $bill;
                    }

                    $tunggakanLama = Bill::where('person_id', $santri->id)
                        ->where(fn($q) => $this->applyStrictConfigScope($q, $config))
                        ->whereIn('status', ['unpaid', 'partial'])
                        ->where(function($q) use ($year) {
                            $q->where('period_year', '<', $year)
                              ->orWhere(function($sub) use ($year) {
                                  $sub->where('period_year', $year)
                                      ->whereNull('period_month');
                              });
                        })
                        ->get();

                    $tunggakanLamaCount = $tunggakanLama->count();
                    $tunggakanLamaSum = $tunggakanLama->sum(fn($b) => $b->amount - $b->amount_paid);

                    $furthestPaidBill = Bill::where('person_id', $santri->id)
                        ->where('billing_config_id', $config->id)
                        ->where('status', 'paid')
                        ->where('period_year', '>', $year + (count($months) > 12 ? 1 : 0))
                        ->orderBy('period_year', 'desc')
                        ->orderBy('period_month', 'desc')
                        ->first();

                    $lunasDiMukaLabel = null;
                    if ($furthestPaidBill) {
                        $lunasDiMukaLabel = "Th " . $furthestPaidBill->period_year;
                    }

                    $jenjangLabel = match ($santri->kelas_jenjang) {
                        'ula'    => 'Ula (Ibtidaiyah)',
                        'wustho' => 'Wustho (Tsanawiyah)',
                        'ulya'   => 'Ulya (Aliyah)',
                        default  => $santri->kelas_jenjang,
                    };

                    $tariffInfo = $getExpectedTariff($santri->id);

                    return [
                        'person' => $santri,
                        'kelas_name' => $santri->kelas_name,
                        'kelas_academic_year' => $santri->kelas_academic_year,
                        'kelas_jenjang' => $jenjangLabel,
                        'room_name' => $santri->room_name,
                        'dormitory_name' => $santri->dormitory_name,
                        'bills' => $bills,
                        'expectedAmount' => $tariffInfo['amount'],
                        'exceptionNote' => $tariffInfo['note'],
                        'tunggakanLamaCount' => $tunggakanLamaCount,
                        'tunggakanLamaSum' => $tunggakanLamaSum,
                        'lunasDiMukaLabel' => $lunasDiMukaLabel,
                    ];
                });

                $extraBlankRows = max(0, (int) $request->query('blank_rows', 0));
                $printMode = $request->query('print_mode', 'history');
                return view('print.checklist-config-monthly', compact('config', 'dormitories', 'kelasList', 'months', 'yearsHeader', 'extraBlankRows', 'printMode', 'gridData', 'year', 'paperSize', 'pageBreakMode', 'pageBreakRoom', 'blankRowsPlacement'));
            } else {
                $gridData = $santriList->map(function ($santri) use ($config, $getExpectedTariff) {
                    $bill = Bill::where('person_id', $santri->id)
                        ->where(fn($q) => $this->applyStrictConfigScope($q, $config))
                        ->where('status', '!=', 'cancelled')
                        ->first();

                    $jenjangLabel = match ($santri->kelas_jenjang) {
                        'ula'    => 'Ula (Ibtidaiyah)',
                        'wustho' => 'Wustho (Tsanawiyah)',
                        'ulya'   => 'Ulya (Aliyah)',
                        default  => $santri->kelas_jenjang,
                    };

                    $tariffInfo = $getExpectedTariff($santri->id);

                    return [
                        'person' => $santri,
                        'kelas_name' => $santri->kelas_name,
                        'kelas_academic_year' => $santri->kelas_academic_year,
                        'kelas_jenjang' => $jenjangLabel,
                        'room_name' => $santri->room_name,
                        'dormitory_name' => $santri->dormitory_name,
                        'bills' => ['single' => $bill],
                        'expectedAmount' => $tariffInfo['amount'],
                        'exceptionNote' => $tariffInfo['note'],
                        'tunggakanLamaSum' => 0.00,
                    ];
                });

                $extraBlankRows = max(0, (int) $request->query('blank_rows', 0));
                $printMode = $request->query('print_mode', 'history');
                return view('print.checklist-config-single', compact('config', 'dormitories', 'kelasList', 'gridData', 'year', 'paperSize', 'pageBreakMode', 'pageBreakRoom', 'blankRowsPlacement', 'extraBlankRows', 'printMode'));
            }
        }
    }

    public function checklistConfig(string $id, Request $request): View
    {
        $config = BillingConfiguration::findOrFail($id);

        // Class based billing must use the class print flow, which supplies the
        // enrollment and class data expected by its semester/monthly templates.
        if ($config->target_type === 'kelas') {
            $kelasIds = $request->query('kelas_ids') ?: $request->query('kelas_id');
            if (!$kelasIds) {
                $kelasIds = collect($config->target_filters ?? [])->flatten()->all();
            }
            $kelasIds = collect(is_array($kelasIds) ? $kelasIds : [$kelasIds])
                ->flatten()
                ->map(fn ($kelasId) => (string) $kelasId)
                ->all();

            $request->merge([
                'kelas_ids' => implode(',', array_filter($kelasIds)),
                'config_id' => $config->id,
                'bill_type' => $config->type,
            ]);

            return $this->checklistKelas($request);
        }

        $kelasList = collect();
        $dormitoryIdStr = $request->query('dormitory_ids') ?: $request->query('dormitory_id');
        $dormitoryIds = [];
        if ($dormitoryIdStr) {
            if (is_array($dormitoryIdStr)) {
                $dormitoryIds = collect($dormitoryIdStr)->flatten()->toArray();
            } else {
                $dormitoryIds = explode(',', $dormitoryIdStr);
            }
        }
        $dormitoryIds = array_filter(array_map('trim', $dormitoryIds));

        $dormitories = Dormitory::whereIn('id', $dormitoryIds)->get();
        
        $paperSize = $request->query('paper_size', 'a4') === 'f4' ? 'f4' : 'a4';
        $pageBreakMode = $request->query('page_break_mode', $request->boolean('page_break_room') ? 'room' : 'none');
        $pageBreakMode = in_array($pageBreakMode, ['none', 'dormitory', 'room'], true) ? $pageBreakMode : 'none';
        $pageBreakRoom = in_array($pageBreakMode, ['dormitory', 'room'], true);
        $blankRowsPlacement = $request->query('blank_rows_placement', 'group') === 'end' ? 'end' : 'group';

        // Fetch active santri with room assignments in selected dormitories, ordered by dormitory, room, and name
        $query = Person::select('persons.*', 'rooms.name as room_name', 'dormitories.name as dormitory_name', 'rooms.dormitory_id')
        ->whereHas('activeRoles', fn($q) =>
            $q->where('role_type', 'santri')->where('enrollment_status', 'aktif')
        )
        ->join('room_assignments', 'room_assignments.person_id', '=', 'persons.id')
        ->join('rooms', 'rooms.id', '=', 'room_assignments.room_id')
        ->join('dormitories', 'dormitories.id', '=', 'rooms.dormitory_id')
        ->whereIn('rooms.dormitory_id', $dormitoryIds)
        ->where('room_assignments.is_active', true)
        ->when($this->genderScope(), fn($q, $g) => $q->where('persons.gender', $g))
        ->orderBy('dormitories.name')
        ->orderBy('rooms.name')
        ->orderBy('persons.name');

        $santriList = $query->get();

        $exceptions = \App\Modules\Keuangan\Models\BillingException::where('billing_config_id', $config->id)->get()->keyBy('person_id');

        $getExpectedTariff = function ($santriId) use ($config, $exceptions) {
            $exception = $exceptions->get($santriId);
            if (!$exception) {
                return [
                    'amount' => (float)$config->amount,
                    'note'   => null,
                ];
            }

            if ($exception->exception_type === 'waived') {
                $amount = 0.00;
                $defaultNote = 'Bebas (100%)';
            } elseif ($exception->exception_type === 'discount') {
                $amount = max(0.00, (float)$config->amount - (float)$exception->amount);
                $defaultNote = 'Diskon';
            } elseif ($exception->exception_type === 'custom_rate') {
                $amount = (float)$exception->amount;
                $defaultNote = 'Tarif Khusus';
            } else {
                $amount = (float)$config->amount;
                $defaultNote = null;
            }

            $note = $defaultNote;
            if ($exception->notes) {
                $cleanNotes = trim($exception->notes);
                if (preg_match('/kakak|adek/i', $cleanNotes)) {
                    $note = 'Kakak adek';
                } elseif (mb_strlen($cleanNotes) <= 15) {
                    $note = $cleanNotes;
                }
            }

            return [
                'amount' => $amount,
                'note'   => $note,
            ];
        };

        if ($config->can_be_installment) {
            // Installment-based layout
            // Determine maximum terms count for this config in database
            $maxTerms = Bill::where('billing_config_id', $config->id)
                ->whereNotNull('parent_bill_id')
                ->whereIn('person_id', $santriList->pluck('id'))
                ->get()
                ->groupBy('parent_bill_id')
                ->map(fn($group) => $group->count())
                ->max() ?: 3;

            $terms = range(1, $maxTerms);

            $gridData = $santriList->map(function ($santri) use ($config, $terms, $getExpectedTariff) {
                $parentBill = Bill::with('payments')->where('person_id', $santri->id)
                    ->where(fn($q) => $this->applyStrictConfigScope($q, $config))
                    ->where('status', '!=', 'cancelled')
                    ->whereNull('parent_bill_id')
                    ->first();

                $childBills = $parentBill 
                    ? Bill::where('parent_bill_id', $parentBill->id)->orderBy('due_date')->get()
                    : collect();

                $bills = [];
                if ($childBills->isNotEmpty()) {
                    foreach ($terms as $t) {
                        $bills[$t] = $childBills->get($t - 1);
                    }
                } else {
                    $payments = $parentBill ? $parentBill->payments()->orderBy('created_at')->get() : collect();
                    if ($payments->isNotEmpty()) {
                        foreach ($terms as $t) {
                            $pm = $payments->get($t - 1);
                            if ($pm) {
                                $bills[$t] = (object)[
                                    'amount_paid' => (float)$pm->amount_paid,
                                    'status' => ($parentBill && $parentBill->status === 'paid' && $t === $payments->count()) ? 'paid' : 'partial',
                                ];
                            } else {
                                $bills[$t] = null;
                            }
                        }
                    } else {
                        foreach ($terms as $t) {
                            if ($t === 1 && $parentBill && $parentBill->amount_paid > 0) {
                                $bills[$t] = (object)[
                                    'amount_paid' => (float)$parentBill->amount_paid,
                                    'status' => $parentBill->status,
                                ];
                            } else {
                                $bills[$t] = null;
                            }
                        }
                    }
                }

                $tariffInfo = $getExpectedTariff($santri->id);

                return [
                    'person' => $santri,
                    'room_name' => $santri->room_name,
                    'dormitory_name' => $santri->dormitory_name,
                    'dormitory_id' => $santri->dormitory_id,
                    'parentBill' => $parentBill,
                    'bills' => $bills,
                    'expectedAmount' => $tariffInfo['amount'],
                    'exceptionNote' => $tariffInfo['note'],
                    'tunggakanLamaSum' => 0.00,
                ];
            });

            $extraBlankRows = max(0, (int) $request->query('blank_rows', 0));
            $printMode = $request->query('print_mode', 'history');
            return view('print.checklist-config-installment', compact('config', 'dormitories', 'terms', 'gridData', 'paperSize', 'pageBreakMode', 'pageBreakRoom', 'blankRowsPlacement', 'extraBlankRows', 'printMode'));
        } else {
            $layoutType = $config->interval;

            if (in_array($layoutType, ['semester', '2x_yearly', 'caturwulan', '3x_yearly', 'triwulan', '4x_yearly'])) {
                $semester = (int) $request->query('semester', now()->month <= 6 ? 1 : 2);
                $year     = (int) $request->query('year', now()->year);

                if (in_array($layoutType, ['caturwulan', '3x_yearly'])) {
                    $periods = [
                        "1-{$year}" => "Caturwulan 1",
                        "2-{$year}" => "Caturwulan 2",
                        "3-{$year}" => "Caturwulan 3",
                    ];
                } elseif (in_array($layoutType, ['triwulan', '4x_yearly'])) {
                    $periods = [
                        "1-{$year}" => "Triwulan 1",
                        "2-{$year}" => "Triwulan 2",
                        "3-{$year}" => "Triwulan 3",
                        "4-{$year}" => "Triwulan 4",
                    ];
                } else {
                    $periods = [];
                    $prevSem  = $semester === 1 ? 2 : 1;
                    $prevYear = $semester === 1 ? $year - 1 : $year;
                    $periods["{$prevSem}-{$prevYear}"] = "Sem {$prevSem} / {$prevYear}";
                    $periods["{$semester}-{$year}"]    = "Sem {$semester} / {$year}";
                }

                $gridData = $santriList->map(function ($santri) use ($periods, $config, $year, $semester, $getExpectedTariff) {
                    $bills = [];
                    foreach ($periods as $periodKey => $periodLabel) {
                        [$sem, $yr] = explode('-', $periodKey);
                        $bill = Bill::where('person_id', $santri->id)
                            ->where(fn($q) => $this->applyStrictConfigScope($q, $config))
                            ->where('status', '!=', 'cancelled')
                            ->where('period_year', (int)$yr)
                            ->where(function($q) use ($sem) {
                                if ((int)$sem === 1) {
                                    $q->where('period_sub', 1)
                                      ->orWhere(function($sub) {
                                          $sub->whereNull('period_sub')
                                              ->where(function($m) {
                                                  $m->where('period_month', 1)
                                                    ->orWhere(function($sm) {
                                                        $sm->where('period_month', '<=', 6)
                                                           ->where('period_month', '!=', 2);
                                                    });
                                              });
                                      });
                                } else {
                                    $q->where('period_sub', 2)
                                      ->orWhere(function($sub) {
                                          $sub->whereNull('period_sub')
                                              ->where(function($m) {
                                                  $m->whereIn('period_month', [2, 7, 8, 9, 10, 11, 12]);
                                              });
                                      });
                                }
                            })
                            ->first();
                        $bills[$periodKey] = $bill;
                    }

                    // Accumulated unpaid bills of this config type before the first period
                    $firstPeriodKey = array_key_first($periods);
                    [$firstSem, $firstYr] = explode('-', $firstPeriodKey);
                    $tunggakanLama = Bill::where('person_id', $santri->id)
                        ->where(fn($q) => $this->applyStrictConfigScope($q, $config))
                        ->whereIn('status', ['unpaid', 'partial'])
                        ->where(function($q) use ($firstSem, $firstYr) {
                            $q->where('period_year', '<', (int)$firstYr)
                              ->orWhere(function($sub) use ($firstSem, $firstYr) {
                                  $sub->where('period_year', (int)$firstYr)
                                      ->where(function($pNull) use ($firstSem) {
                                          $pNull->where(function($sq) use ($firstSem) {
                                              if ((int)$firstSem === 2) {
                                                  $sq->where('period_sub', 1)->orWhere('period_month', 1);
                                              } else {
                                                  $sq->whereNull('period_month')->whereNull('period_sub');
                                              }
                                          });
                                      });
                              });
                        })
                        ->get();
                    $tunggakanLamaSum = $tunggakanLama->sum(fn($b) => $b->amount - $b->amount_paid);

                    // Prepaid indicator (paid bills in future periods)
                    $furthestPaidBill = Bill::where('person_id', $santri->id)
                        ->where('billing_config_id', $config->id)
                        ->where('status', 'paid')
                        ->where(function($q) use ($semester, $year) {
                            $q->where('period_year', '>', (int)$year)
                              ->orWhere(function($sub) use ($semester, $year) {
                                  $sub->where('period_year', (int)$year)
                                      ->where('period_month', '>', (int)$semester);
                              });
                        })
                        ->orderBy('period_year', 'desc')
                        ->orderBy('period_month', 'desc')
                        ->first();

                    $lunasDiMukaLabel = null;
                    if ($furthestPaidBill) {
                        $furthestSem = $furthestPaidBill->period_sub ?: ($furthestPaidBill->period_month > 6 ? 2 : ($furthestPaidBill->period_month ?: 1));
                        $lunasDiMukaLabel = "Sem {$furthestSem} / {$furthestPaidBill->period_year}";
                    }

                    $tariffInfo = $getExpectedTariff($santri->id);

                    return [
                        'person' => $santri,
                        'room_name' => $santri->room_name,
                        'dormitory_name' => $santri->dormitory_name,
                        'dormitory_id' => $santri->dormitory_id,
                        'bills' => $bills,
                        'expectedAmount' => $tariffInfo['amount'],
                        'exceptionNote' => $tariffInfo['note'],
                        'tunggakanLamaSum' => $tunggakanLamaSum,
                        'lunasDiMukaLabel' => $lunasDiMukaLabel,
                    ];
                });

                $extraBlankRows = max(0, (int) $request->query('blank_rows', 0));
                $printMode = $request->query('print_mode', 'history');
                return view('print.checklist-config-semester', compact('config', 'dormitories', 'kelasList', 'periods', 'gridData', 'year', 'paperSize', 'pageBreakMode', 'pageBreakRoom', 'blankRowsPlacement', 'extraBlankRows', 'printMode'));
            } elseif ($layoutType === 'monthly') {
                // Monthly/regular grid layout: 12 or 24 months for the selected calendar year
                $year = (int) $request->query('year', now()->year);
                $yearRangeMode = $request->query('year_range', '1_year');
                $extraBlankRows = max(0, (int) $request->query('blank_rows', 0));

                $months = [];
                $yearsHeader = [];
                $yearsCount = ($yearRangeMode === '2_years') ? 2 : 1;

                for ($yOffset = 0; $yOffset < $yearsCount; $yOffset++) {
                    $yr = $year + $yOffset;
                    $yearsHeader[$yr] = 12;
                    for ($m = 1; $m <= 12; $m++) {
                        $date = now()->setDate($yr, $m, 1);
                        $key  = $m . '-' . $yr;
                        $months[$key] = $date->locale('id')->translatedFormat('M');
                    }
                }

                $gridData = $santriList->map(function ($santri) use ($months, $config, $year, $getExpectedTariff) {
                    $bills = [];
                    foreach ($months as $periodKey => $periodLabel) {
                        [$m, $y] = explode('-', $periodKey);
                        $bill = Bill::where('person_id', $santri->id)
                            ->where(fn($q) => $this->applyStrictConfigScope($q, $config))
                            ->where('status', '!=', 'cancelled')
                            ->where('period_month', (int)$m)
                            ->where('period_year', (int)$y)
                            ->first();
                        $bills[$periodKey] = $bill;
                    }

                    // Accumulated unpaid bills of this config type before January of the selected year
                    $tunggakanLama = Bill::where('person_id', $santri->id)
                        ->where(fn($q) => $this->applyStrictConfigScope($q, $config))
                        ->whereIn('status', ['unpaid', 'partial'])
                        ->where(function($q) use ($year) {
                            $q->where('period_year', '<', $year)
                              ->orWhere(function($sub) use ($year) {
                                  $sub->where('period_year', $year)
                                      ->whereNull('period_month');
                              });
                        })
                        ->get();

                    $tunggakanLamaCount = $tunggakanLama->count();
                    $tunggakanLamaSum = $tunggakanLama->sum(fn($b) => $b->amount - $b->amount_paid);

                    // Prepaid indicator (paid bills in future years)
                    $furthestPaidBill = Bill::where('person_id', $santri->id)
                        ->where('billing_config_id', $config->id)
                        ->where('status', 'paid')
                        ->where('period_year', '>', $year + (count($months) > 12 ? 1 : 0))
                        ->orderBy('period_year', 'desc')
                        ->orderBy('period_month', 'desc')
                        ->first();

                    $lunasDiMukaLabel = null;
                    if ($furthestPaidBill) {
                        $lunasDiMukaLabel = "Th " . $furthestPaidBill->period_year;
                    }

                    $tariffInfo = $getExpectedTariff($santri->id);

                    return [
                        'person' => $santri,
                        'room_name' => $santri->room_name,
                        'dormitory_name' => $santri->dormitory_name,
                        'dormitory_id' => $santri->dormitory_id,
                        'bills' => $bills,
                        'expectedAmount' => $tariffInfo['amount'],
                        'exceptionNote' => $tariffInfo['note'],
                        'tunggakanLamaCount' => $tunggakanLamaCount,
                        'tunggakanLamaSum' => $tunggakanLamaSum,
                        'lunasDiMukaLabel' => $lunasDiMukaLabel,
                    ];
                });

                $extraBlankRows = max(0, (int) $request->query('blank_rows', 0));
                $printMode = $request->query('print_mode', 'history');
                return view('print.checklist-config-monthly', compact('config', 'dormitories', 'months', 'yearsHeader', 'extraBlankRows', 'printMode', 'gridData', 'year', 'paperSize', 'pageBreakMode', 'pageBreakRoom', 'blankRowsPlacement'));
            } else {
                // Yearly / once / insidental (single column checklist)
                $year = (int) $request->query('year', now()->year);
                $gridData = $santriList->map(function ($santri) use ($config, $getExpectedTariff) {
                    $bill = Bill::where('person_id', $santri->id)
                        ->where(fn($q) => $this->applyStrictConfigScope($q, $config))
                        ->where('status', '!=', 'cancelled')
                        ->first();

                    $tariffInfo = $getExpectedTariff($santri->id);

                    return [
                        'person' => $santri,
                        'room_name' => $santri->room_name,
                        'dormitory_name' => $santri->dormitory_name,
                        'dormitory_id' => $santri->dormitory_id,
                        'bills' => ['single' => $bill],
                        'expectedAmount' => $tariffInfo['amount'],
                        'exceptionNote' => $tariffInfo['note'],
                        'tunggakanLamaSum' => 0.00,
                    ];
                });

                $extraBlankRows = max(0, (int) $request->query('blank_rows', 0));
                $printMode = $request->query('print_mode', 'history');
                return view('print.checklist-config-single', compact('config', 'dormitories', 'gridData', 'year', 'paperSize', 'pageBreakMode', 'pageBreakRoom', 'blankRowsPlacement', 'extraBlankRows', 'printMode'));
            }
        }
    }

    /**
     * Scope query tagihan secara ketat ke billing_config_id tertentu.
     * Hanya fallback ke bill_type jika billing_config_id IS NULL (data legacy),
     * agar konfigurasi salinan/sejenis (mis. beberapa event_iuran) tidak pernah tertukar.
     */
    protected function applyStrictConfigScope($query, BillingConfiguration $config)
    {
        if ($config->id) {
            return $query->where('billing_config_id', $config->id)
                ->orWhere(function ($legacy) use ($config) {
                    $legacy->whereNull('billing_config_id')
                           ->where('bill_type', $config->type);
                });
        }

        return $query->where('bill_type', $config->type);
    }

    protected function authorizePengurusPrint(): void
    {
        $user = auth()->user();
        if (!$user || (!$user->hasRole('super-admin') && !$user->can('view-tagihan-pengurus') && !$user->can('manage-tagihan-pengurus'))) {
            abort(403, 'Anda tidak memiliki hak akses mencetak lembar checklist Syahriah Pengurus.');
        }

        if ($this->isPengurusGenderBlocked()) {
            abort(403, 'Akses cetak Syahriah Pengurus dibatasi ketat berdasarkan unit Putra/Putri. Akun Anda belum memiliki cakupan gender.');
        }
    }

    /**
     * Cetak Kertas Checklist Syahriah Bulanan Pengurus (12 Bulan / Sem 1 / Sem 2) untuk pencatatan offline.
     */
    public function checklistPengurusBulanan(Request $request): View
    {
        $this->authorizePengurusPrint();

        $scope           = $this->pengurusGenderScope();
        $requestedGender = strtoupper(trim((string) $request->query('gender', '')));
        $effectiveGender = $scope ?: (in_array($requestedGender, ['L', 'P'], true) ? $requestedGender : '');

        $year           = max(2020, min(2100, (int) $request->query('year', now()->year)));
        $period         = in_array($request->query('period', 'full'), ['full', 'sem1', 'sem2'], true)
            ? $request->query('period', 'full')
            : 'full';
        $paperSize      = $request->query('paper_size', 'a4') === 'f4' ? 'f4' : 'a4';
        $printMode      = $request->query('print_mode', 'history') === 'blank' ? 'blank' : 'history';
        $extraBlankRows = max(0, min(15, (int) $request->query('extra_rows', 3)));

        $allMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $months = match ($period) {
            'sem1'  => array_slice($allMonths, 0, 6, true),
            'sem2'  => array_slice($allMonths, 6, 6, true),
            default => $allMonths,
        };

        $pengurusConfigs = BillingConfiguration::forPengurus()
            ->where('type', 'syahriah_pengurus')
            ->get();
        $pengurusConfigIds = $pengurusConfigs->pluck('id')->all();

        $tariffL = $pengurusConfigs->first(fn($c) => in_array('L', (array) ($c->target_filters['genders'] ?? []), true))?->amount ?? 0;
        $tariffP = $pengurusConfigs->first(fn($c) => in_array('P', (array) ($c->target_filters['genders'] ?? []), true))?->amount ?? 0;

        $waivedPersonIds = !empty($pengurusConfigIds)
            ? \App\Modules\Keuangan\Models\BillingException::whereIn('billing_config_id', $pengurusConfigIds)
                ->where('exception_type', 'waived')
                ->pluck('person_id')
                ->unique()
                ->all()
            : [];

        $persons = Person::activePengurus()
            ->when($effectiveGender !== '', fn($q) => $q->where('gender', $effectiveGender))
            ->orderBy('name')
            ->get();

        $personIds = $persons->pluck('id')->all();

        $billsByPerson = [];
        $priorArrears  = [];
        if (!empty($personIds)) {
            $yearBills = Bill::whereIn('person_id', $personIds)
                ->where('bill_type', 'syahriah_pengurus')
                ->where('period_year', $year)
                ->get();

            foreach ($yearBills as $b) {
                $billsByPerson[$b->person_id][(int) $b->period_month] = $b;
            }

            $priorArrears = Bill::whereIn('person_id', $personIds)
                ->where('bill_type', 'syahriah_pengurus')
                ->whereIn('status', ['unpaid', 'partial'])
                ->where('period_year', '<', $year)
                ->selectRaw('person_id, COALESCE(SUM(amount - amount_paid), 0) as total_rem')
                ->groupBy('person_id')
                ->pluck('total_rem', 'person_id')
                ->all();
        }

        $rows = $persons->map(function ($p) use ($billsByPerson, $priorArrears, $waivedPersonIds) {
            return [
                'person'        => $p,
                'is_waived'     => in_array($p->id, $waivedPersonIds, true),
                'bills'         => $billsByPerson[$p->id] ?? [],
                'prior_arrears' => (float) ($priorArrears[$p->id] ?? 0.0),
            ];
        });

        return view('print.checklist-pengurus-monthly', [
            'rows'            => $rows,
            'months'          => $months,
            'year'            => $year,
            'period'          => $period,
            'effectiveGender' => $effectiveGender,
            'isGenderScoped'  => $scope !== null,
            'paperSize'       => $paperSize,
            'printMode'       => $printMode,
            'extraBlankRows'  => $extraBlankRows,
            'tariffL'         => (float) $tariffL,
            'tariffP'         => (float) $tariffP,
        ]);
    }

    /**
     * Cetak Kertas Checklist Event / Insidental Pengurus (1 Event = 1 Lembar Offline, urut A-Z sama dengan layar).
     */
    public function checklistPengurusEvent(Request $request, string $configId): View
    {
        $this->authorizePengurusPrint();

        $config = BillingConfiguration::forPengurus()
            ->where('type', 'event_pengurus')
            ->findOrFail($configId);

        $scope = $this->pengurusGenderScope();
        $cfgGenders = is_array($config->target_filters) ? (array) ($config->target_filters['genders'] ?? ['L', 'P']) : ['L', 'P'];
        if ($scope !== null && !empty($cfgGenders) && !in_array($scope, $cfgGenders, true)) {
            abort(403, 'Event ini berada di luar cakupan unit gender Anda.');
        }

        $requestedGender = strtoupper(trim((string) $request->query('gender', '')));
        $effectiveGender = $scope ?: (in_array($requestedGender, ['L', 'P'], true) ? $requestedGender : '');

        $paperSize      = $request->query('paper_size', 'a4') === 'f4' ? 'f4' : 'a4';
        $printMode      = $request->query('print_mode', 'history') === 'blank' ? 'blank' : 'history';
        $extraBlankRows = max(0, min(15, (int) $request->query('extra_rows', 3)));

        $bills = Bill::with(['person', 'payments'])
            ->select('bills.*')
            ->join('persons', 'persons.id', '=', 'bills.person_id')
            ->where('bills.bill_type', 'event_pengurus')
            ->where('bills.billing_config_id', $config->id)
            ->when($effectiveGender !== '', fn($q) => $q->where('persons.gender', $effectiveGender))
            ->orderBy('persons.name')
            ->get();

        $eventYear = (int) (($config->target_filters['event_year'] ?? null)
            ?: ($config->due_date_specific ? $config->due_date_specific->year : now()->year));

        return view('print.checklist-pengurus-event', [
            'config'          => $config,
            'bills'           => $bills,
            'eventYear'       => $eventYear,
            'effectiveGender' => $effectiveGender,
            'isGenderScoped'  => $scope !== null,
            'paperSize'       => $paperSize,
            'printMode'       => $printMode,
            'extraBlankRows'  => $extraBlankRows,
        ]);
    }
}
