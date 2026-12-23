<?php

namespace App\Livewire\Keuangan;

use Livewire\Component;
use App\Modules\Keuangan\Models\Bill;
use App\Modules\Keuangan\Models\BillingConfiguration;
use App\Modules\Keuangan\Models\ManualTransferSubmission;
use App\Modules\Keuangan\Services\BillingService;
use App\Modules\Kepengasuhan\Models\Dormitory;
use App\Modules\Madrasah\Models\MadrasahKelas;
use App\Modules\Madrasah\Models\MadrasahEnrollment;
use App\Modules\Core\Models\Person;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

use App\Traits\HasGenderScope;

class LembarSetoranKolektif extends Component
{
    use HasGenderScope;

    public string  $search = '';
    public string  $studentSearch = '';
    public int     $year;
    public string  $payMethod = 'CASH';

    // Active sheet selection context
    public ?string $activeType = null;      // 'komplek' or 'madrasah'
    public ?string $activeTargetId = null;  // dormitoryId or kelasId
    public ?string $activeBillType = null;  // e.g. 'syahriah_pondok', 'kas_komplek', etc.
    public ?string $activeConfigId = null;  // billing_config_id UUID
    public ?string $activeInterval = null;  // 'monthly', 'semester', 'once'
    public ?string $activeLabel = null;
    public string  $filterConfigId = 'all'; // Filter by specific billing config ID

    // Amount-based payment inputs
    public array   $paymentAmounts = [];     // Keyed by bill_id
    public array   $oldArrearsPayments = []; // Keyed by student_id

    // Computed totals
    public float $totalChecked = 0.0;
    public int   $countChecked = 0;

    // Confirmation Modal States
    public bool  $showConfirmModal = false;
    public bool  $confirmCheck = false;
    public bool  $showMobileNavigator = false;
    public string $mobileViewMode = 'cards'; // 'cards' or 'table'

    // Auto-Jump Year Switcher States
    public ?int $originYear = null;
    public ?string $highlightPersonId = null;

    public function jumpToArrearYear(string $personId, int $targetYear): void
    {
        if ($this->originYear === null) {
            $this->originYear = (int)$this->year;
        }
        $this->year = $targetYear;
        $this->highlightPersonId = $personId;
        $this->dispatch('scroll-to-santri', personId: $personId);
    }

    public function jumpBackToOriginYear(string $personId): void
    {
        $targetYear = $this->originYear ?? (int)now()->format('Y');
        $this->year = $targetYear;
        $this->originYear = null;
        $this->highlightPersonId = $personId;
        $this->dispatch('scroll-to-santri', personId: $personId);
    }

    public function toggleMobileNavigator(): void
    {
        $this->showMobileNavigator = !$this->showMobileNavigator;
    }

    public function setMobileViewMode(string $mode): void
    {
        $this->mobileViewMode = in_array($mode, ['cards', 'table']) ? $mode : 'cards';
    }

    protected $queryString = [
        'activeType'     => ['except' => ''],
        'activeTargetId' => ['except' => ''],
        'activeBillType' => ['except' => ''],
        'activeConfigId' => ['except' => ''],
        'activeInterval' => ['except' => ''],
        'year'           => ['except' => ''],
        'filterConfigId' => ['except' => 'all'],
        'studentSearch'  => ['except' => ''],
    ];

    public function mount(): void
    {
        $user = auth()->user();
        if ($user && ! ($user->hasRole('super-admin') || $user->hasRole('pengasuh') || $user->hasRole('manajemen') || $user->hasRole('bendahara-pondok') || $user->hasPermissionTo('manage-setoran-kolektif'))) {
            abort(403, 'Anda tidak memiliki akses ke Lembar Setoran Kolektif.');
        }

        $this->year = (int) now()->format('Y');
    }

    public function updatedSearch(): void
    {
        // Search updating doesn't reset sheet selection but we could clear filter inputs if needed.
    }

    public function updatedYear(): void
    {
    }

    public function incrementYear(): void
    {
        $this->year++;
    }

    public function decrementYear(): void
    {
        $this->year--;
    }

    public function selectSheet(string $type, string $targetId, string $billType, string $interval, string $label, ?string $configId = null): void
    {
        $this->activeType = $type;
        $this->activeTargetId = $targetId;
        $this->activeBillType = $billType;
        $this->activeInterval = $interval;
        $this->activeLabel = $label;
        $this->activeConfigId = $configId;
        $this->showMobileNavigator = false;
        $this->studentSearch = '';

        $this->resetInputAmounts();
    }

    public function deselectSheet(): void
    {
        $this->activeType = null;
        $this->activeTargetId = null;
        $this->activeBillType = null;
        $this->activeInterval = null;
        $this->activeLabel = null;
        $this->activeConfigId = null;
        $this->showMobileNavigator = true;
        $this->studentSearch = '';

        $this->resetInputAmounts();
    }

    public function resetInputAmounts(): void
    {
        $this->paymentAmounts = [];
        $this->oldArrearsPayments = [];
        $this->confirmCheck = false;
        $this->showConfirmModal = false;
        $this->recalculateTotals();
    }

    public function updatedFilterConfigId(): void
    {
        $this->deselectSheet();
    }
 
    /**
     * Enforce sequential payments and recalculate totals when inputs change.
     */
    public function updatedPaymentAmounts($value, $key): void
    {
        $billId = $key;
        $amountPaid = (float)$value;
 
        $bill = Bill::find($billId);
        if ($bill) {
            if ($bill->status === 'exempt' || $bill->status === 'paid') {
                unset($this->paymentAmounts[$billId]);
                $this->recalculateTotals();
                return;
            }

            $remaining = (float)$bill->amount - (float)$bill->amount_paid;
            if ($amountPaid > $remaining) {
                $amountPaid = $remaining;
                $this->paymentAmounts[$billId] = $remaining;
            }

            $interval = $this->activeInterval;
            $periods = $this->getRelevantPeriods();
            $firstPeriodKey = array_key_first($periods);
            [$firstM, $firstY] = explode('-', $firstPeriodKey);
            $configId = $this->activeConfigId ?: $this->config?->id;
 
            if ($amountPaid <= 0) {
                // Deselecting / clearing: auto-deselect all newer unpaid bills of the same santri and billing config
                $subsequentBills = Bill::where('person_id', $bill->person_id)
                    ->when($configId, fn($q) => $q->where('billing_config_id', $configId), fn($q) => $q->where('bill_type', $bill->bill_type))
                    ->whereIn('status', ['unpaid', 'partial'])
                    ->get();
                
                foreach ($subsequentBills as $sb) {
                    $date1 = $sb->due_date ? $sb->due_date->toDateString() : sprintf('%04d-%02d-01', $sb->period_year, $sb->period_month);
                    $date2 = $bill->due_date ? $bill->due_date->toDateString() : sprintf('%04d-%02d-01', $bill->period_year, $bill->period_month);
                    
                    $isNewer = false;
                    if ($date1 !== $date2) {
                        $isNewer = $date1 > $date2;
                    } else {
                        $isNewer = $sb->created_at >= $bill->created_at;
                    }
                    
                    if ($isNewer && isset($this->paymentAmounts[$sb->id])) {
                        $this->paymentAmounts[$sb->id] = 0;
                    }
                }
            } else {
                // Selecting / filling: auto-select/fill all prior unpaid bills of the same santri and billing config
                $oldArrearsQuery = Bill::where('person_id', $bill->person_id)
                    ->whereIn('status', ['unpaid', 'partial']);
                $oldArrearsQuery = $this->applyConfigOrTypeScope($oldArrearsQuery, $configId);
 
                if (in_array($interval, ['once', 'insidental', 'event', 'sekali'])) {
                    $oldArrearsQuery->where('period_year', '<', (int)$firstY);
                } else {
                    $oldArrearsQuery->where(function($q) use ($firstM, $firstY) {
                        $q->where('period_year', '<', (int)$firstY)
                          ->orWhere(function($sub) use ($firstM, $firstY) {
                              $sub->where('period_year', (int)$firstY)
                                  ->where('period_month', '<', (int)$firstM);
                          })
                          ->orWhere(function($sub) use ($firstY) {
                              $sub->where('period_year', (int)$firstY)
                                  ->whereNull('period_month');
                          });
                    });
                }
                
                $oldArrearsSum = $oldArrearsQuery->get()->sum(fn($b) => $b->amount - $b->amount_paid);
                
                if ($oldArrearsSum > 0 && (!isset($this->oldArrearsPayments[$bill->person_id]) || (float)$this->oldArrearsPayments[$bill->person_id] < $oldArrearsSum)) {
                    $this->oldArrearsPayments[$bill->person_id] = $oldArrearsSum;
                }
                
                // Auto-fill prior grid bills
                $priorBills = Bill::where('person_id', $bill->person_id)
                    ->whereIn('status', ['unpaid', 'partial']);
                $priorBills = $this->applyConfigOrTypeScope($priorBills, $configId)->get();
                
                foreach ($priorBills as $pb) {
                    if ($pb->id === $bill->id) continue;
                    
                    $date1 = $pb->due_date ? $pb->due_date->toDateString() : sprintf('%04d-%02d-01', $pb->period_year, $pb->period_month);
                    $date2 = $bill->due_date ? $bill->due_date->toDateString() : sprintf('%04d-%02d-01', $bill->period_year, $bill->period_month);
                    
                    $isOlder = false;
                    if ($date1 !== $date2) {
                        $isOlder = $date1 < $date2;
                    } else {
                        $isOlder = $pb->created_at < $bill->created_at;
                    }
                    
                    if ($isOlder) {
                        $rem = (float)$pb->amount - (float)$pb->amount_paid;
                        $this->paymentAmounts[$pb->id] = $rem;
                    }
                }
            }
        }
 
        $this->recalculateTotals();
    }
 
    public function updatedOldArrearsPayments($value, $key): void
    {
        $studentId = $key;
        $amountPaid = (float)$value;
        $configId = $this->activeConfigId ?: $this->config?->id;

        // Calculate max arrears sum
        $oldArrearsQuery = Bill::where('person_id', $studentId)
            ->whereIn('status', ['unpaid', 'partial']);
        $oldArrearsQuery = $this->applyConfigOrTypeScope($oldArrearsQuery, $configId);

        $periods = $this->getRelevantPeriods();
        $firstPeriodKey = array_key_first($periods);
        [$firstM, $firstY] = explode('-', $firstPeriodKey);
        $interval = $this->activeInterval;

        if (in_array($interval, ['once', 'insidental', 'event', 'sekali'])) {
            $oldArrearsQuery->where('period_year', '<', (int)$firstY);
        } else {
            $oldArrearsQuery->where(function($q) use ($firstM, $firstY) {
                $q->where('period_year', '<', (int)$firstY)
                  ->orWhere(function($sub) use ($firstM, $firstY) {
                      $sub->where('period_year', (int)$firstY)
                          ->where('period_month', '<', (int)$firstM);
                  })
                  ->orWhere(function($sub) use ($firstY) {
                      $sub->where('period_year', (int)$firstY)
                          ->whereNull('period_month');
                  });
            });
        }

        $oldArrearsSum = $oldArrearsQuery->get()->sum(fn($b) => $b->amount - $b->amount_paid);

        if ($amountPaid > $oldArrearsSum) {
            $amountPaid = $oldArrearsSum;
            $this->oldArrearsPayments[$studentId] = $oldArrearsSum;
        }
        
        if ($amountPaid <= 0) {
            // Clearing old arrears: clear all grid payments for this student too
            $studentBills = Bill::where('person_id', $studentId)
                ->when($configId, fn($q) => $q->where('billing_config_id', $configId), fn($q) => $q->where('bill_type', $this->activeBillType))
                ->pluck('id')
                ->toArray();
            
            foreach ($studentBills as $bId) {
                if (isset($this->paymentAmounts[$bId])) {
                    $this->paymentAmounts[$bId] = 0;
                }
            }
        }
        $this->recalculateTotals();
    }

    public function recalculateTotals(): void
    {
        $this->totalChecked = 0.0;
        $this->countChecked = 0;

        foreach ($this->paymentAmounts as $billId => $amount) {
            $val = (float)$amount;
            if ($val > 0) {
                $this->totalChecked += $val;
                $this->countChecked++;
            }
        }

        foreach ($this->oldArrearsPayments as $studentId => $amount) {
            $val = (float)$amount;
            if ($val > 0) {
                $this->totalChecked += $val;
                $this->countChecked++;
            }
        }
    }

    public function toggleBillFullPayment(string $billId, float $remainingAmount): void
    {
        $bill = Bill::find($billId);
        if (!$bill || $bill->status === 'exempt' || $bill->status === 'paid') {
            return;
        }

        $currentVal = isset($this->paymentAmounts[$billId]) ? (float)$this->paymentAmounts[$billId] : 0.0;
        $configId = $this->activeConfigId ?: $this->config?->id;
        
        if ($currentVal > 0) {
            $this->paymentAmounts[$billId] = 0;
            
            if ($bill) {
                $subsequentBills = Bill::where('person_id', $bill->person_id)
                    ->when($configId, fn($q) => $q->where('billing_config_id', $configId), fn($q) => $q->where('bill_type', $bill->bill_type))
                    ->whereIn('status', ['unpaid', 'partial'])
                    ->get();
                
                foreach ($subsequentBills as $sb) {
                    $date1 = $sb->due_date ? $sb->due_date->toDateString() : sprintf('%04d-%02d-01', $sb->period_year, $sb->period_month);
                    $date2 = $bill->due_date ? $bill->due_date->toDateString() : sprintf('%04d-%02d-01', $bill->period_year, $bill->period_month);
                    
                    $isNewer = false;
                    if ($date1 !== $date2) {
                        $isNewer = $date1 > $date2;
                    } else {
                        $isNewer = $sb->created_at >= $bill->created_at;
                    }
                    
                    if ($isNewer && isset($this->paymentAmounts[$sb->id])) {
                        $this->paymentAmounts[$sb->id] = 0;
                    }
                }
            }
        } else {
            $this->paymentAmounts[$billId] = $remainingAmount;
            
            $bill = Bill::find($billId);
            if ($bill) {
                $interval = $this->activeInterval;
                $periods = $this->getRelevantPeriods();
                $firstPeriodKey = array_key_first($periods);
                [$firstM, $firstY] = explode('-', $firstPeriodKey);
                
                // Auto-fill Old Arrears (Tunggakan Lama) if any
                $oldArrearsQuery = Bill::where('person_id', $bill->person_id)
                    ->when($configId, fn($q) => $q->where('billing_config_id', $configId), fn($q) => $q->where('bill_type', $bill->bill_type))
                    ->whereIn('status', ['unpaid', 'partial']);
 
                if (in_array($interval, ['once', 'insidental', 'event', 'sekali'])) {
                    $oldArrearsQuery->where('period_year', '<', (int)$firstY);
                } else {
                    $oldArrearsQuery->where(function($q) use ($firstM, $firstY) {
                        $q->where('period_year', '<', (int)$firstY)
                          ->orWhere(function($sub) use ($firstM, $firstY) {
                              $sub->where('period_year', (int)$firstY)
                                  ->where('period_month', '<', (int)$firstM);
                          });
                    });
                }
                
                $oldArrearsSum = $oldArrearsQuery->get()->sum(fn($b) => $b->amount - $b->amount_paid);
                
                if ($oldArrearsSum > 0 && (!isset($this->oldArrearsPayments[$bill->person_id]) || (float)$this->oldArrearsPayments[$bill->person_id] < $oldArrearsSum)) {
                    $this->oldArrearsPayments[$bill->person_id] = $oldArrearsSum;
                }
                
                // Auto-fill prior grid bills (ONLY for bills within the current period grid)
                $priorBills = Bill::where('person_id', $bill->person_id)
                    ->when($configId, fn($q) => $q->where('billing_config_id', $configId), fn($q) => $q->where('bill_type', $bill->bill_type))
                    ->whereIn('status', ['unpaid', 'partial'])
                    ->get();
                
                foreach ($priorBills as $pb) {
                    if ($pb->id === $bill->id) continue;

                    // Only auto-fill prior bills that are WITHIN the current view's period grid.
                    // Old arrears prior to firstPeriodKey are already handled by $oldArrearsPayments!
                    $isWithinCurrentGrid = false;
                    if (in_array($interval, ['once', 'insidental', 'event', 'sekali'])) {
                        $isWithinCurrentGrid = $pb->period_year >= (int)$firstY;
                    } else {
                        $isWithinCurrentGrid = ($pb->period_year > (int)$firstY) 
                            || ($pb->period_year == (int)$firstY && $pb->period_month >= (int)$firstM);
                    }

                    if (!$isWithinCurrentGrid) {
                        continue;
                    }
                    
                    $date1 = $pb->due_date ? $pb->due_date->toDateString() : sprintf('%04d-%02d-01', $pb->period_year, $pb->period_month);
                    $date2 = $bill->due_date ? $bill->due_date->toDateString() : sprintf('%04d-%02d-01', $bill->period_year, $bill->period_month);
                    
                    $isOlder = false;
                    if ($date1 !== $date2) {
                        $isOlder = $date1 < $date2;
                    } else {
                        $isOlder = $pb->created_at < $bill->created_at;
                    }
                    
                    if ($isOlder) {
                        $rem = (float)$pb->amount - (float)$pb->amount_paid;
                        $this->paymentAmounts[$pb->id] = $rem;
                    }
                }
            }
        }
        $this->recalculateTotals();
    }

    public function toggleOldArrearsFullPayment(string $studentId, float $totalArrears): void
    {
        $currentVal = isset($this->oldArrearsPayments[$studentId]) ? (float)$this->oldArrearsPayments[$studentId] : 0.0;
        $configId = $this->activeConfigId ?: $this->config?->id;
 
        if ($currentVal > 0) {
            $this->oldArrearsPayments[$studentId] = 0;
            
            $studentBills = Bill::where('person_id', $studentId)
                ->when($configId, fn($q) => $q->where('billing_config_id', $configId), fn($q) => $q->where('bill_type', $this->activeBillType))
                ->pluck('id')
                ->toArray();
            
            foreach ($studentBills as $bId) {
                if (isset($this->paymentAmounts[$bId])) {
                    $this->paymentAmounts[$bId] = 0;
                }
            }
        } else {
            $this->oldArrearsPayments[$studentId] = $totalArrears;

            // Clear any old bill IDs (before current view's first period) for this student in paymentAmounts
            $periods = $this->getRelevantPeriods();
            $firstPeriodKey = array_key_first($periods);
            if ($firstPeriodKey) {
                [$firstM, $firstY] = explode('-', $firstPeriodKey);
                $oldBills = Bill::where('person_id', $studentId)
                    ->when($configId, fn($q) => $q->where('billing_config_id', $configId), fn($q) => $q->where('bill_type', $this->activeBillType))
                    ->where(function($q) use ($firstM, $firstY) {
                        $q->where('period_year', '<', (int)$firstY)
                          ->orWhere(function($sub) use ($firstM, $firstY) {
                              $sub->where('period_year', (int)$firstY)
                                  ->where('period_month', '<', (int)$firstM);
                          });
                    })
                    ->pluck('id')
                    ->toArray();
                
                foreach ($oldBills as $obId) {
                    if (isset($this->paymentAmounts[$obId])) {
                        $this->paymentAmounts[$obId] = 0;
                    }
                }
            }
        }
        $this->recalculateTotals();
    }

    public function getConfigProperty()
    {
        if ($this->activeConfigId) {
            $config = BillingConfiguration::forSantri()
                ->where('id', $this->activeConfigId)
                ->first();
            if ($config) {
                return $config;
            }
        }

        if (!$this->activeBillType) return null;
        return BillingConfiguration::forSantri()
            ->where('type', $this->activeBillType)
            ->where('is_active', true)
            ->first();
    }

    public function getPrintUrlProperty(): ?string
    {
        if (!$this->activeBillType || !$this->activeTargetId) {
            return null;
        }

        if ($this->activeType === 'komplek') {
            $config = $this->config;
            if (!$config) return null;
            return route('print.checklist-config', [
                'id' => $config->id,
                'dormitory_id' => $this->activeTargetId,
                'year' => $this->year
            ]);
        } else {
            return route('print.checklist-kelas', [
                'kelas_id' => $this->activeTargetId,
                'bill_type' => $this->activeBillType,
                'config_id' => $this->activeConfigId ?: $this->config?->id,
                'year' => $this->year
            ]);
        }
    }

    public function getPreviewDataProperty(): Collection
    {
        $preview = collect();
        $studentData = [];

        // 1. Process Old Arrears Payments
        foreach ($this->oldArrearsPayments as $studentId => $amount) {
            $oldArrears = (float)$amount;
            if ($oldArrears <= 0) continue;

            if (!isset($studentData[$studentId])) {
                $person = Person::find($studentId);
                if (!$person) continue;

                $roomName = DB::table('room_assignments')
                    ->join('rooms', 'rooms.id', '=', 'room_assignments.room_id')
                    ->where('room_assignments.person_id', $studentId)
                    ->where('room_assignments.is_active', true)
                    ->value('rooms.name');

                $studentData[$studentId] = [
                    'person_name' => $person->name,
                    'room_name'   => $roomName,
                    'items'       => [],
                    'total'       => 0.0,
                ];
            }

            $studentData[$studentId]['items'][] = "Tunggakan Lama (Rp " . number_format($oldArrears, 0, ',', '.') . ")";
            $studentData[$studentId]['total'] += $oldArrears;
        }

        // 2. Process Grid Bills across all selected bill IDs
        $activeBillIds = array_keys(array_filter($this->paymentAmounts, fn($v) => (float)$v > 0));
        if (!empty($activeBillIds)) {
            $bills = Bill::with('person')->whereIn('id', $activeBillIds)->get();
            foreach ($bills as $bill) {
                $payAmt = (float)($this->paymentAmounts[$bill->id] ?? 0.0);
                if ($payAmt <= 0) continue;

                $studentId = $bill->person_id;
                if (!isset($studentData[$studentId])) {
                    $santri = $bill->person;
                    if (!$santri) continue;

                    $roomName = DB::table('room_assignments')
                        ->join('rooms', 'rooms.id', '=', 'room_assignments.room_id')
                        ->where('room_assignments.person_id', $studentId)
                        ->where('room_assignments.is_active', true)
                        ->value('rooms.name');

                    $studentData[$studentId] = [
                        'person_name' => $santri->name,
                        'room_name'   => $roomName,
                        'items'       => [],
                        'total'       => 0.0,
                    ];
                }

                $periodLabel = '';
                if (in_array($this->activeInterval, ['semester', '2x_yearly'])) {
                    $semNum = ($bill->period_month >= 7) ? 2 : 1;
                    $periodLabel = "Sem " . $semNum;
                } elseif (in_array($this->activeInterval, ['caturwulan', '3x_yearly'])) {
                    $cwNum = (int)ceil($bill->period_month / 4);
                    $periodLabel = "Caturwulan " . $cwNum;
                } elseif (in_array($this->activeInterval, ['triwulan', '4x_yearly'])) {
                    $twNum = (int)ceil($bill->period_month / 3);
                    $periodLabel = "Triwulan " . $twNum;
                } elseif (in_array($this->activeInterval, ['bimulanan', '6x_yearly'])) {
                    $bmNum = (int)ceil($bill->period_month / 2);
                    $periodLabel = "Bimulanan " . $bmNum;
                } elseif (in_array($this->activeInterval, ['once', 'insidental', 'event', 'sekali'])) {
                    $periodLabel = "Event";
                } else {
                    $date = \Carbon\Carbon::create($bill->period_year, $bill->period_month, 1);
                    $periodLabel = $date->locale('id')->translatedFormat('M');
                }

                $periodLabel .= " " . $bill->period_year;
                $studentData[$studentId]['items'][] = $periodLabel . " (Rp " . number_format($payAmt, 0, ',', '.') . ")";
                $studentData[$studentId]['total'] += $payAmt;
            }
        }

        foreach ($studentData as $data) {
            if ($data['total'] > 0) {
                $preview->push([
                    'person_name' => $data['person_name'],
                    'room_name'   => $data['room_name'] ?? null,
                    'details'     => implode('; ', $data['items']),
                    'total'       => $data['total'],
                ]);
            }
        }

        return $preview;
    }

    public function getRelevantPeriods(): array
    {
        if (!$this->activeBillType) return [];
        $interval = $this->activeInterval;
        $periods = [];

        if (in_array($interval, ['semester', '2x_yearly'])) {
            $periods["1-{$this->year}"] = "Semester 1";
            $periods["7-{$this->year}"] = "Semester 2";
        } elseif (in_array($interval, ['caturwulan', '3x_yearly'])) {
            $periods["1-{$this->year}"] = "Caturwulan 1";
            $periods["5-{$this->year}"] = "Caturwulan 2";
            $periods["9-{$this->year}"] = "Caturwulan 3";
        } elseif (in_array($interval, ['triwulan', '4x_yearly'])) {
            $periods["1-{$this->year}"] = "Triwulan 1";
            $periods["4-{$this->year}"] = "Triwulan 2";
            $periods["7-{$this->year}"] = "Triwulan 3";
            $periods["10-{$this->year}"] = "Triwulan 4";
        } elseif (in_array($interval, ['bimulanan', '6x_yearly'])) {
            $periods["1-{$this->year}"] = "Bimulanan 1";
            $periods["3-{$this->year}"] = "Bimulanan 2";
            $periods["5-{$this->year}"] = "Bimulanan 3";
            $periods["7-{$this->year}"] = "Bimulanan 4";
            $periods["9-{$this->year}"] = "Bimulanan 5";
            $periods["11-{$this->year}"] = "Bimulanan 6";
        } elseif (in_array($interval, ['once', 'insidental', 'event', 'sekali', 'yearly'])) {
            $periods["1-{$this->year}"] = $this->config?->label ?? str_replace('_', ' ', $this->activeBillType);
        } else {
            // monthly
            for ($m = 1; $m <= 12; $m++) {
                $key  = $m . '-' . $this->year;
                $periods[$key] = \Carbon\Carbon::create($this->year, $m, 1)
                    ->locale('id')
                    ->translatedFormat('M');
            }
        }

        return $periods;
    }

    protected function applyManagerRoleScope($query)
    {
        $user = auth()->user();
        if (!$user) return $query;

        // Central roles bypass unit scoping
        if ($user->hasRole('super-admin') || $user->hasRole('pengasuh') || $user->hasRole('manajemen') || $user->hasRole('bendahara-pondok')) {
            return $query;
        }

        $userRoles = $user->roles->pluck('name')->toArray();
        $userId = $user->id;

        return $query->where(function($sub) use ($userRoles, $userId) {
            $sub->whereNull('manager_role')->whereNull('manager_ids');
            $sub->orWhereJsonContains('manager_ids', $userId);
            foreach ($userRoles as $role) {
                $sub->orWhere('manager_role', 'like', '%' . $role . '%');
            }
        });
    }

    protected function isTargetMatched(BillingConfiguration $config, string $targetId, string $targetType): bool
    {
        if ($config->target_type === 'all') {
            return true;
        }

        if ($config->target_type !== $targetType) {
            return false;
        }

        $filters = $config->target_filters;
        if (empty($filters)) {
            return true;
        }

        if (is_array($filters) && isset($filters['ids'])) {
            $ids = (array)$filters['ids'];
            return empty($ids) || in_array($targetId, $ids);
        }

        if (is_array($filters) && !array_is_list($filters)) {
            return true;
        }

        return in_array($targetId, (array)$filters);
    }

    public function getSheetsList(): Collection
    {
        $sheets = collect();
 
        // Fetch filtered active SANTRI billing configurations directly from DB with Manager Role Scoping
        // (Eksklusi konfigurasi syahriah/event pengurus agar tidak bocor ke lembar komplek santri)
        $query = BillingConfiguration::forSantri()
            ->where('is_active', true)
            ->when($this->filterConfigId !== 'all', fn($q) => $q->where('id', $this->filterConfigId));

        $query = $this->applyManagerRoleScope($query);
        $configs = $query->get();
 
        // 1. Komplek Sheets (for configs that target dormitory or all or santri)
        $dormitories = Dormitory::when($this->genderScope(), fn($q, $g) => $q->where('gender', $g))
            ->orderBy('name')
            ->get();
        $komplekConfigs = $configs->filter(fn($c) => $c->target_type !== 'kelas');
 
        foreach ($dormitories as $d) {
            foreach ($komplekConfigs as $config) {
                if (!$this->isTargetMatched($config, $d->id, 'dormitory')) {
                    continue;
                }

                $sheets->push([
                    'type' => 'komplek',
                    'target_id' => $d->id,
                    'target_name' => $d->name,
                    'bill_type' => $config->type,
                    'config_id' => $config->id,
                    'label' => "{$config->label} — {$d->name}",
                    'interval' => $config->interval ?? 'monthly',
                    'config_label' => $config->label,
                ]);
            }
        }
 
        // 2. Madrasah Sheets (for configs that target kelas)
        $kelasListQuery = MadrasahKelas::where('is_active', true);
        if ($gScope = $this->genderScope()) {
            $keyword = $gScope === 'L' ? 'Putra' : 'Putri';
            $kelasListQuery->where(function($q) use ($gScope, $keyword) {
                $q->where('name', 'like', '%' . $keyword . '%')
                  ->orWhereHas('activeEnrollments.person', fn($pq) => $pq->where('gender', $gScope));
            });
        }
        $kelasList = $kelasListQuery->orderBy('jenjang')->orderBy('name')->get();
        $madrasahConfigs = $configs->filter(fn($c) => $c->target_type === 'kelas');
 
        foreach ($kelasList as $k) {
            foreach ($madrasahConfigs as $config) {
                if (!$this->isTargetMatched($config, $k->id, 'kelas')) {
                    continue;
                }

                $sheets->push([
                    'type' => 'madrasah',
                    'target_id' => $k->id,
                    'target_name' => "Kelas {$k->jenjang} - {$k->name}",
                    'bill_type' => $config->type,
                    'config_id' => $config->id,
                    'label' => "{$config->label} — Kelas {$k->jenjang} - {$k->name}",
                    'interval' => $config->interval ?? 'semester',
                    'config_label' => $config->label,
                ]);
            }
        }
 
        if (!empty($this->search)) {
            $searchLower = strtolower($this->search);
            $sheets = $sheets->filter(function ($s) use ($searchLower) {
                return str_contains(strtolower($s['label']), $searchLower) ||
                       str_contains(strtolower($s['target_name']), $searchLower) ||
                       str_contains(strtolower($s['config_label']), $searchLower);
            });
        }
 
        return $sheets->values();
    }

    public function getGridData(): Collection
    {
        if (!$this->activeType || !$this->activeTargetId || !$this->activeBillType) {
            return collect();
        }

        // Query students based on type
        if ($this->activeType === 'komplek') {
            $query = Person::select('persons.*', 'rooms.name as room_name')
                ->whereHas('activeRoles', fn($q) =>
                    $q->where('role_type', 'santri')->where('enrollment_status', 'aktif')
                )
                ->join('room_assignments', 'room_assignments.person_id', '=', 'persons.id')
                ->join('rooms', 'rooms.id', '=', 'room_assignments.room_id')
                ->where('rooms.dormitory_id', $this->activeTargetId)
                ->where('room_assignments.is_active', true)
                ->where('room_assignments.valid_from', '<=', now())
                ->where(function ($sub) {
                    $sub->whereNull('room_assignments.valid_until')
                        ->orWhere('room_assignments.valid_until', '>=', now());
                })
                ->when($this->genderScope(), fn($q, $g) => $q->where('persons.gender', $g))
                ->orderBy('rooms.name')
                ->orderBy('persons.name');
            $santriList = $query->get();
        } else {
            $santriIds = MadrasahEnrollment::where('kelas_id', $this->activeTargetId)
                ->where('is_active', true)
                ->pluck('person_id');

            if ($santriIds->isEmpty()) return collect();

            $query = Person::whereIn('id', $santriIds)
                ->when($this->genderScope(), fn($q, $g) => $q->where('gender', $g))
                ->orderBy('name');
            $santriList = $query->get();
        }

        if (!empty($this->studentSearch)) {
            $term = strtolower(trim($this->studentSearch));
            $santriList = $santriList->filter(function ($santri) use ($term) {
                $nameMatch = str_contains(strtolower($santri->name), $term);
                $roomMatch = isset($santri->room_name) && str_contains(strtolower($santri->room_name), $term);
                $nisMatch  = isset($santri->nis) && str_contains(strtolower($santri->nis), $term);
                $nikMatch  = isset($santri->nik) && str_contains(strtolower($santri->nik), $term);
                return $nameMatch || $roomMatch || $nisMatch || $nikMatch;
            });
        }

        $periods = $this->getRelevantPeriods();
        $interval = $this->activeInterval;
        $configId = $this->activeConfigId ?: $this->config?->id;

        // Muat pengajuan bukti transfer portal yang masih berstatus pending untuk santri di lembar ini
        $santriIds = $santriList->pluck('id')->toArray();
        $pendingSubmissions = ManualTransferSubmission::whereIn('person_id', $santriIds)
            ->where('status', 'pending')
            ->get(['id', 'submission_code', 'person_id', 'bill_ids', 'bill_breakdown']);

        $pendingBillMap = [];
        foreach ($pendingSubmissions as $sub) {
            foreach ($sub->bill_ids ?? [] as $bId) {
                $pendingBillMap[$bId] = $sub->submission_code;
            }
            foreach ($sub->bill_breakdown ?? [] as $bItem) {
                if (!empty($bItem['bill_id'])) {
                    $pendingBillMap[$bItem['bill_id']] = $sub->submission_code;
                }
            }
        }
 
        return $santriList->map(function ($santri) use ($periods, $interval, $configId, $pendingBillMap) {
            $bills = [];
            foreach ($periods as $periodKey => $periodLabel) {
                [$m, $y] = explode('-', $periodKey);
                
                $billQuery = Bill::where('person_id', $santri->id)
                    ->where('period_year', (int)$y)
                    ->where('status', '!=', 'cancelled');
                $billQuery = $this->applyConfigOrTypeScope($billQuery, $configId);
                
                if (in_array($interval, ['semester', '2x_yearly'])) {
                    $semTarget = (int)$m === 1 ? 1 : 2;
                    if ($semTarget === 1) {
                        $billQuery->where(function($q) {
                            $q->where('period_sub', 1)
                              ->orWhere(function($sub) {
                                  $sub->whereNull('period_sub')
                                      ->where(function($sm) {
                                          $sm->where('period_month', 1)
                                            ->orWhere(function($ssm) {
                                                $ssm->where('period_month', '<=', 6)
                                                   ->where('period_month', '!=', 2);
                                            });
                                      });
                              });
                        });
                    } else {
                        $billQuery->where(function($q) {
                            $q->where('period_sub', 2)
                              ->orWhere(function($sub) {
                                  $sub->whereNull('period_sub')
                                      ->where(function($sm) {
                                          $sm->whereIn('period_month', [2, 7, 8, 9, 10, 11, 12]);
                                      });
                              });
                        });
                    }
                } elseif (!in_array($interval, ['once', 'insidental', 'event', 'sekali'])) {
                    $billQuery->where('period_month', (int)$m);
                }
                
                $bill = $billQuery->first();
                $isPendingTransfer = $bill && isset($pendingBillMap[$bill->id]);
                $pendingSubCode = $isPendingTransfer ? $pendingBillMap[$bill->id] : null;
                
                $bills[$periodKey] = [
                    'label'               => $periodLabel,
                    'bill'                => $bill,
                    'is_pending_transfer' => $isPendingTransfer,
                    'pending_sub_code'    => $pendingSubCode,
                ];
            }

            // Calculate oldest display boundary
            $firstPeriodKey = array_key_first($periods);
            [$firstM, $firstY] = explode('-', $firstPeriodKey);

            $tunggakanLamaQuery = Bill::where('person_id', $santri->id)
                ->whereIn('status', ['unpaid', 'partial']);
            $tunggakanLamaQuery = $this->applyConfigOrTypeScope($tunggakanLamaQuery, $configId);

            if (in_array($interval, ['once', 'insidental', 'event', 'sekali'])) {
                $tunggakanLamaQuery->where('period_year', '<', (int)$firstY);
            } else {
                $tunggakanLamaQuery->where(function($q) use ($firstM, $firstY) {
                    $q->where('period_year', '<', (int)$firstY)
                      ->orWhere(function($sub) use ($firstM, $firstY) {
                          $sub->where('period_year', (int)$firstY)
                              ->where('period_month', '<', (int)$firstM);
                      })
                      ->orWhere(function($sub) use ($firstY) {
                          $sub->where('period_year', (int)$firstY)
                              ->whereNull('period_month');
                      });
                });
            }

            $tunggakanLamaBills = $tunggakanLamaQuery->get();
            $tunggakanLamaSum = $tunggakanLamaBills->sum(fn($b) => $b->amount - $b->amount_paid);
            $tunggakanLamaYears = $tunggakanLamaBills->pluck('period_year')->map(fn($y) => (int)$y)->unique()->sortDesc()->values()->toArray();

            // Query prepaid until label (furthest future paid month)
            $furthestPaidQuery = Bill::where('person_id', $santri->id)
                ->where('status', 'paid')
                ->where('period_year', '>', (int)$this->year);
            $furthestPaidQuery = $this->applyConfigOrTypeScope($furthestPaidQuery, $configId);

            $furthestPaidBill = $furthestPaidQuery->orderBy('period_year', 'desc')
                ->orderBy('period_month', 'desc')
                ->first();

            $lunasDiMukaLabel = null;
            if ($furthestPaidBill) {
                if (in_array($interval, ['semester', '2x_yearly'])) {
                    $semNum = ($furthestPaidBill->period_month >= 7) ? 2 : 1;
                    $lunasDiMukaLabel = "Sem {$semNum} / {$furthestPaidBill->period_year}";
                } elseif (in_array($interval, ['caturwulan', '3x_yearly'])) {
                    $cwNum = (int)ceil($furthestPaidBill->period_month / 4);
                    $lunasDiMukaLabel = "Caturwulan {$cwNum} / {$furthestPaidBill->period_year}";
                } elseif (in_array($interval, ['triwulan', '4x_yearly'])) {
                    $twNum = (int)ceil($furthestPaidBill->period_month / 3);
                    $lunasDiMukaLabel = "Triwulan {$twNum} / {$furthestPaidBill->period_year}";
                } elseif (in_array($interval, ['bimulanan', '6x_yearly'])) {
                    $bmNum = (int)ceil($furthestPaidBill->period_month / 2);
                    $lunasDiMukaLabel = "Bimulanan {$bmNum} / {$furthestPaidBill->period_year}";
                } elseif (in_array($interval, ['once', 'insidental', 'event', 'sekali'])) {
                    $lunasDiMukaLabel = "Tahun {$furthestPaidBill->period_year}";
                } else {
                    $lunasDiMukaLabel = \Carbon\Carbon::create($furthestPaidBill->period_year, $furthestPaidBill->period_month, 1)
                        ->locale('id')
                        ->translatedFormat('M Y');
                }
            }

            return [
                'person' => $santri,
                'bills' => $bills,
                'tunggakanLamaSum' => $tunggakanLamaSum,
                'tunggakanLamaYears' => $tunggakanLamaYears,
                'lunasDiMukaLabel' => $lunasDiMukaLabel,
            ];
        });
    }

    public function confirmProsesSetoran(): void
    {
        $this->recalculateTotals();

        if ($this->countChecked === 0) {
            session()->flash('error', 'Tidak ada nominal setoran yang diinput.');
            return;
        }

        $this->showConfirmModal = true;
    }

    public function cancelConfirm(): void
    {
        $this->showConfirmModal = false;
        $this->confirmCheck = false;
    }

    public function prosesSetoran(): void
    {
        $this->recalculateTotals();

        if ($this->countChecked === 0) {
            session()->flash('error', 'Tidak ada nominal setoran yang diinput.');
            $this->showConfirmModal = false;
            return;
        }

        if (!$this->confirmCheck) {
            session()->flash('error', 'Anda harus menyetujui pernyataan konfirmasi terlebih dahulu.');
            return;
        }

        if ($this->activeType === 'komplek') {
            $dormitory = Dormitory::find($this->activeTargetId);
            $notes = 'Setoran Komplek ' . ($dormitory?->name ?? '') . ' — ' . $this->activeLabel;
        } else {
            $kelas = MadrasahKelas::find($this->activeTargetId);
            $notes = 'Setoran Madrasah ' . ($kelas?->name ?? '') . ' — ' . $this->activeLabel;
        }

        $service = new BillingService();
        $totalAmountProcessed = 0.0;
        $billsProcessedCount = 0;
        $configId = $this->activeConfigId ?: $this->config?->id;

        DB::transaction(function () use ($service, $notes, $configId, &$totalAmountProcessed, &$billsProcessedCount) {
            // 1. Process active month/semester payment cells
            foreach ($this->paymentAmounts as $billId => $amount) {
                $amountPaid = (float)$amount;
                if ($amountPaid <= 0) continue;

                $bill = Bill::lockForUpdate()->find($billId);
                if (!$bill) continue;

                $remaining = max(0, (float)$bill->amount - (float)$bill->amount_paid);
                if ($bill->status === 'paid' || $remaining <= 0) {
                    continue; // Lewati tagihan yang sudah lunas (misal baru dibayar via transfer portal)
                }

                $actualPaid = min($amountPaid, $remaining);
                $service->recordPayment($billId, $actualPaid, $this->payMethod, $notes, auth()->id());
                $totalAmountProcessed += $actualPaid;
                $billsProcessedCount++;
            }

            // 2. Process old arrears payments using FIFO
            $periods = $this->getRelevantPeriods();
            $firstPeriodKey = array_key_first($periods);
            [$firstM, $firstY] = explode('-', $firstPeriodKey);
            $interval = $this->activeInterval;

            foreach ($this->oldArrearsPayments as $studentId => $amount) {
                $amountToDistribute = (float)$amount;
                if ($amountToDistribute <= 0) continue;

                $oldBillsQuery = Bill::where('person_id', $studentId)
                    ->whereIn('status', ['unpaid', 'partial']);
                $oldBillsQuery = $this->applyConfigOrTypeScope($oldBillsQuery, $configId);

                if (in_array($interval, ['once', 'insidental', 'event', 'sekali'])) {
                    $oldBillsQuery->where('period_year', '<', (int)$firstY);
                } else {
                    $oldBillsQuery->where(function($q) use ($firstM, $firstY) {
                        $q->where('period_year', '<', (int)$firstY)
                          ->orWhere(function($sub) use ($firstM, $firstY) {
                              $sub->where('period_year', (int)$firstY)
                                  ->where('period_month', '<', (int)$firstM);
                          })
                          ->orWhere(function($sub) use ($firstY) {
                              $sub->where('period_year', (int)$firstY)
                                  ->whereNull('period_month');
                          });
                    });
                }

                $oldBills = $oldBillsQuery->orderBy('period_year', 'asc')
                    ->orderBy('period_month', 'asc')
                    ->get();

                foreach ($oldBills as $oldBill) {
                    if ($amountToDistribute <= 0) break;
                    $remaining = (float)$oldBill->amount - (float)$oldBill->amount_paid;
                    $payVal = min($amountToDistribute, $remaining);

                    $service->recordPayment($oldBill->id, $payVal, $this->payMethod, $notes, auth()->id());
                    $amountToDistribute -= $payVal;
                    $totalAmountProcessed += $payVal;
                    $billsProcessedCount++;
                }
            }
        });

        // Reset inputs & close modal
        $this->resetInputAmounts();
        $this->showConfirmModal = false;
        $this->confirmCheck = false;

        session()->flash('message',
            "Berhasil mencatat setoran Rp " . number_format($totalAmountProcessed, 0, ',', '.') .
            " untuk {$billsProcessedCount} tagihan."
        );
    }

    private function applyConfigOrTypeScope($query, ?string $configId)
    {
        return $query->where(function($q) use ($configId) {
            if ($configId) {
                $q->where('billing_config_id', $configId)
                  ->orWhere(function($sub) {
                      $sub->whereNull('billing_config_id')
                          ->where('bill_type', $this->activeBillType);
                  });
            } else {
                $q->where('bill_type', $this->activeBillType);
            }
        });
    }

    public function render()
    {
        $sheetsList = $this->getSheetsList();
        $gridData   = $this->getGridData();
        $periods    = $this->getRelevantPeriods();
        
        $configsQuery = BillingConfiguration::forSantri()->where('is_active', true);
        $configsQuery = $this->applyManagerRoleScope($configsQuery);
        $activeConfigs = $configsQuery->orderBy('label')->get();

        return view('livewire.keuangan.lembar-setoran-kolektif', [
            'sheetsList' => $sheetsList,
            'gridData'   => $gridData,
            'months'     => $periods,
            'activeConfigs' => $activeConfigs,
        ])->layout('layouts.app');
    }
}
