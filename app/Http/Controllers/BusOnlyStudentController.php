<?php

namespace App\Http\Controllers;

use App\Exports\BusOnlyStudentDemoExport;
use App\Imports\BusOnlyStudentsImport;
use App\Models\AcademicYear;
use App\Models\BusOnlyFeePayment;
use App\Models\BusOnlyStudent;
use App\Models\BusOnlyStudentFee;
use App\Models\Route;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class BusOnlyStudentController extends Controller
{
    // ─── Helpers ─────────────────────────────────────────────────

    private function resolveYearId($yearId = null): ?int
    {
        if ($yearId) {
            return (int) $yearId;
        }

        return AcademicYear::getActive()?->id
            ?? AcademicYear::orderByDesc('id')->value('id');
    }

    /**
     * Per-year fee row. Created from the student's base fee when missing so
     * older records keep working after the year-wise upgrade.
     */
    private function feeRow(BusOnlyStudent $student, ?int $yearId, bool $create = true): ?BusOnlyStudentFee
    {
        if (!$yearId) {
            return null;
        }

        $fee = BusOnlyStudentFee::where('bus_only_student_id', $student->id)
            ->where('academic_year_id', $yearId)
            ->first();

        if (!$fee && $create) {
            $fee = BusOnlyStudentFee::create([
                'bus_only_student_id' => $student->id,
                'academic_year_id' => $yearId,
                'fee_sem1' => $student->fee_sem1 ?? 0,
                'fee_sem2' => $student->fee_sem2 ?? 0,
                'carry_forward_amount' => 0,
            ]);
        }

        return $fee;
    }

    private function nextReceiptNumber(): string
    {
        $max = 0;
        $numbers = BusOnlyFeePayment::whereNotNull('receipt_number')->pluck('receipt_number');

        foreach ($numbers as $number) {
            if (preg_match('/^BUS(\d+)$/', (string) $number, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return 'BUS' . str_pad((string) ($max + 1), 5, '0', STR_PAD_LEFT);
    }

    private function componentLabels(): array
    {
        return [
            'sem1' => 'સત્ર 1',
            'sem2' => 'સત્ર 2',
            'carry_forward' => 'કેરી ફોરવર્ડ',
        ];
    }

    private function componentFee(BusOnlyStudentFee $fee, string $component): float
    {
        return match ($component) {
            'sem1' => (float) $fee->fee_sem1,
            'sem2' => (float) $fee->fee_sem2,
            'carry_forward' => (float) $fee->carry_forward_amount,
            default => 0.0,
        };
    }

    private function paymentComponent(BusOnlyFeePayment $payment): string
    {
        return $payment->fee_component ?: ((int) $payment->semester === 2 ? 'sem2' : 'sem1');
    }

    private function semesterFor(string $component): int
    {
        return $component === 'sem2' ? 2 : 1;
    }

    /**
     * Paid amount per component for a year fee row.
     * Legacy rows without fee_component fall back to their semester.
     */
    private function paidMap(?BusOnlyStudentFee $fee): array
    {
        $map = ['sem1' => 0.0, 'sem2' => 0.0, 'carry_forward' => 0.0];

        if (!$fee) {
            return $map;
        }

        foreach ($fee->payments()->get() as $payment) {
            $component = $this->paymentComponent($payment);
            $map[$component] = ($map[$component] ?? 0) + (float) $payment->amount;
        }

        return $map;
    }

    private function createPayment(
        array $data,
        BusOnlyStudent $student,
        int $yearId,
        string $component,
        float $amount
    ): BusOnlyFeePayment {
        $fee = $this->feeRow($student, $yearId);

        return BusOnlyFeePayment::create([
            'bus_only_student_id' => $student->id,
            'bus_only_student_fee_id' => $fee?->id,
            'academic_year_id' => $yearId,
            'semester' => $this->semesterFor($component),
            'fee_component' => $component,
            'receipt_number' => $this->nextReceiptNumber(),
            'amount' => $amount,
            'payment_date' => Carbon::createFromFormat('d/m/Y', $data['payment_date'])->format('Y-m-d'),
            'payment_method' => $data['payment_method'],
            'reference_number' => $data['reference_number'] ?? null,
            'notes' => $data['notes'] ?? null,
            'received_by' => auth()->id(),
        ]);
    }

    /**
     * Normalise + validate the three component amounts.
     *
     * @return array{0: array<string,float>, 1: string|null}
     */
    private function validateComponentAmounts(?BusOnlyStudentFee $fee, array $rawAmounts): array
    {
        $amounts = [];
        foreach (array_keys($this->componentLabels()) as $component) {
            $amounts[$component] = round(max(0, (float) ($rawAmounts[$component] ?? 0)), 2);
        }

        if (array_sum($amounts) <= 0) {
            return [$amounts, 'ઓછામાં ઓછી ₹1 રકમ ભરો.'];
        }

        if (!$fee) {
            return [$amounts, null];
        }

        $paid = $this->paidMap($fee);

        $remaining = [];
        foreach ($amounts as $component => $amount) {
            $remaining[$component] = max(0, $this->componentFee($fee, $component) - ($paid[$component] ?? 0));
        }

        $totalRemaining = max(0, $fee->total_fee - array_sum($paid));

        if (array_sum($amounts) > $totalRemaining + 0.01) {
            return [$amounts, 'બાકી ફી ₹' . number_format($totalRemaining, 2) . ' છે. તેથી વધુ રકમ ભરી શકાય નહીં.'];
        }

        $labels = $this->componentLabels();
        foreach ($amounts as $component => $amount) {
            if ($amount <= 0) {
                continue;
            }
            if ($amount > $remaining[$component] + 0.01) {
                return [
                    $amounts,
                    $labels[$component] . ' માટે બાકી ₹' . number_format($remaining[$component], 2)
                        . ' છે. તેથી વધુ રકમ ભરી શકાય નહીં.',
                ];
            }
        }

        return [$amounts, null];
    }

    // ─── Students ────────────────────────────────────────────────

    public function index()
    {
        $routes = Route::where('is_active', true)->orderBy('route_name')->get();
        $students = BusOnlyStudent::with('route')->active()->orderBy('full_name_gu')->get();

        // Show the active year's fee (incl. carry forward) instead of the legacy base columns.
        $yearId = $this->resolveYearId();
        foreach ($students as $student) {
            $fee = $this->feeRow($student, $yearId);
            $student->fee_sem1 = (float) ($fee->fee_sem1 ?? $student->fee_sem1);
            $student->fee_sem2 = (float) ($fee->fee_sem2 ?? $student->fee_sem2);
            $student->carry_forward_amount = (float) ($fee->carry_forward_amount ?? 0);
        }

        return view('transport.bus-students.index', compact('students', 'routes'));
    }

    public function fetchData(Request $request)
    {
        $yearId = $this->resolveYearId($request->input('academic_year_id'));

        $query = BusOnlyStudent::with('route');
        if ($request->filled('route_id')) {
            $query->where('route_id', $request->route_id);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('full_name_gu', 'LIKE', "%$s%")
                  ->orWhere('mobile', 'LIKE', "%$s%");
            });
        }
        $students = $query->orderBy('full_name_gu')->get();

        foreach ($students as $student) {
            $fee = $this->feeRow($student, $yearId);
            $paidMap = $this->paidMap($fee);

            $student->fee_sem1 = (float) ($fee->fee_sem1 ?? $student->fee_sem1);
            $student->fee_sem2 = (float) ($fee->fee_sem2 ?? $student->fee_sem2);
            $student->carry_forward_amount = (float) ($fee->carry_forward_amount ?? 0);
            $student->paid_sem1 = $paidMap['sem1'];
            $student->paid_sem2 = $paidMap['sem2'];
            $student->paid_cf = $paidMap['carry_forward'];
            $student->due_sem1 = max(0, $student->fee_sem1 - $paidMap['sem1']);
            $student->due_sem2 = max(0, $student->fee_sem2 - $paidMap['sem2']);
            $student->due_cf = max(0, $student->carry_forward_amount - $paidMap['carry_forward']);
            $student->paid_total = array_sum($paidMap);
            $student->due_total = max(0, $student->fee_sem1 + $student->fee_sem2 + $student->carry_forward_amount - $student->paid_total);
        }

        return response()->json([
            'success' => true,
            'academic_year_id' => $yearId,
            'students' => $students,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name_gu' => 'required|string|max:255',
            'standard_label' => 'nullable|string|max:50',
            'gaam' => 'nullable|string|max:100',
            'mobile' => 'nullable|digits:10',
            'route_id' => 'required|exists:routes,id',
            'fee_sem1' => 'nullable|numeric|min:0',
            'fee_sem2' => 'nullable|numeric|min:0',
            'carry_forward_amount' => 'nullable|numeric|min:0',
        ]);

        $carryForward = (float) ($data['carry_forward_amount'] ?? 0);
        unset($data['carry_forward_amount']);

        $data['fee_sem1'] = (float) ($data['fee_sem1'] ?? 0);
        $data['fee_sem2'] = (float) ($data['fee_sem2'] ?? 0);

        $student = BusOnlyStudent::create($data);

        $yearId = $this->resolveYearId($request->input('academic_year_id'));
        if ($yearId) {
            $fee = $this->feeRow($student, $yearId);
            if ($fee && $carryForward > 0) {
                $fee->update(['carry_forward_amount' => $carryForward]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'બસ વિદ્યાર્થી ઉમેરાયો',
            'student' => $student->load('route'),
        ]);
    }

    public function show(BusOnlyStudent $busOnlyStudent)
    {
        $busOnlyStudent->load('route', 'feePayments');

        $yearId = $this->resolveYearId();
        $fee = $yearId ? $this->feeRow($busOnlyStudent, $yearId, false) : null;

        $payload = $busOnlyStudent->toArray();
        $payload['academic_year_id'] = $yearId;
        $payload['carry_forward_amount'] = (float) ($fee->carry_forward_amount ?? 0);
        if ($fee) {
            $payload['fee_sem1'] = (float) $fee->fee_sem1;
            $payload['fee_sem2'] = (float) $fee->fee_sem2;
        }

        return response()->json($payload);
    }

    public function update(Request $request, BusOnlyStudent $busOnlyStudent)
    {
        $data = $request->validate([
            'full_name_gu' => 'required|string|max:255',
            'standard_label' => 'nullable|string|max:50',
            'gaam' => 'nullable|string|max:100',
            'mobile' => 'nullable|digits:10',
            'route_id' => 'required|exists:routes,id',
            'fee_sem1' => 'nullable|numeric|min:0',
            'fee_sem2' => 'nullable|numeric|min:0',
            'carry_forward_amount' => 'nullable|numeric|min:0',
        ]);

        $carryForward = (float) ($data['carry_forward_amount'] ?? 0);
        unset($data['carry_forward_amount']);

        $data['fee_sem1'] = (float) ($data['fee_sem1'] ?? 0);
        $data['fee_sem2'] = (float) ($data['fee_sem2'] ?? 0);

        $busOnlyStudent->update($data);

        // Keep the active year's fee row in sync with the edit form.
        $yearId = $this->resolveYearId($request->input('academic_year_id'));
        $fee = $this->feeRow($busOnlyStudent, $yearId);
        if ($fee) {
            $fee->update([
                'fee_sem1' => $data['fee_sem1'],
                'fee_sem2' => $data['fee_sem2'],
                'carry_forward_amount' => $carryForward,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'બસ વિદ્યાર્થી માહિતી સુધારાઈ',
            'student' => $busOnlyStudent->fresh()->load('route'),
        ]);
    }

    public function destroy(BusOnlyStudent $busOnlyStudent)
    {
        $busOnlyStudent->delete();
        return response()->json([
            'success' => true,
            'message' => 'બસ વિદ્યાર્થી કાઢી નાખ્યો',
        ]);
    }

    // ─── Fee Collection (year-wise) ──────────────────────────────

    public function payFee(Request $request)
    {
        return $this->storeCollection($request);
    }

    /**
     * Collect one or more fee components (સત્ર 1 / સત્ર 2 / કેરી ફોરવર્ડ) in one go.
     * Each component gets its own payment row + receipt number, exactly like the
     * main fee module's multi collection.
     */
    private function storeCollection(Request $request)
    {
        // Backwards compatible with the old single semester + amount payload.
        if (!$request->has('amounts') && $request->filled('amount')) {
            $component = ((int) $request->input('semester')) === 2 ? 'sem2' : 'sem1';
            $request->merge(['amounts' => [$component => $request->input('amount')]]);
        }

        $data = $request->validate([
            'bus_only_student_id' => 'required|exists:bus_only_students,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'payment_date' => 'required|date_format:d/m/Y',
            'payment_method' => 'required|in:cash,bank,cheque,online',
            'reference_number' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:500',
            'amounts' => 'required|array|min:1',
            'amounts.sem1' => 'nullable|numeric|min:0',
            'amounts.sem2' => 'nullable|numeric|min:0',
            'amounts.carry_forward' => 'nullable|numeric|min:0',
        ]);

        $student = BusOnlyStudent::findOrFail($data['bus_only_student_id']);
        $yearId = $this->resolveYearId($data['academic_year_id'] ?? null);
        $fee = $this->feeRow($student, $yearId);

        [$amounts, $error] = $this->validateComponentAmounts($fee, $data['amounts']);
        if ($error) {
            return response()->json(['success' => false, 'message' => $error], 422);
        }

        $created = [];
        \Illuminate\Support\Facades\DB::transaction(function () use ($amounts, $data, $student, $yearId, &$created) {
            foreach ($amounts as $component => $amount) {
                if ($amount <= 0) {
                    continue;
                }
                $created[] = $this->createPayment($data, $student, $yearId, $component, $amount);
            }
        });

        if (!$created) {
            return response()->json(['success' => false, 'message' => 'કોઈ ચુકવણી થઈ નથી.'], 422);
        }

        $receiptNumbers = array_map(fn ($p) => $p->receipt_number, $created);

        return response()->json([
            'success' => true,
            'message' => 'ફી ચુકવણી સફળ (રસીદ ' . implode(', ', $receiptNumbers) . ')',
            'payment_ids' => array_map(fn ($p) => $p->id, $created),
            'receipt_numbers' => $receiptNumbers,
            'payment_id' => $created[0]->id,
            'receipt_number' => $receiptNumbers[0],
            'total' => array_sum($amounts),
        ]);
    }

    public function feeCollection(Request $request)
    {
        $academicYears = AcademicYear::orderByDesc('year')->get();
        $yearId = $this->resolveYearId($request->input('academic_year_id'));
        $routes = Route::where('is_active', true)->orderBy('route_name')->get();

        return view('transport.bus-students.fee-collection.index', compact(
            'routes', 'academicYears', 'yearId'
        ));
    }

    public function getCollectionData(Request $request)
    {
        $request->validate([
            'route_id' => 'nullable|exists:routes,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
        ]);

        $yearId = $this->resolveYearId($request->input('academic_year_id'));

        $query = BusOnlyStudent::with('route')->active();
        if ($request->filled('route_id')) {
            $query->where('route_id', $request->route_id);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('full_name_gu', 'LIKE', "%$s%")
                  ->orWhere('mobile', 'LIKE', "%$s%");
            });
        }

        $students = $query->orderBy('full_name_gu')->get()->map(function ($s) use ($yearId) {
            $fee = $this->feeRow($s, $yearId);
            $paidMap = $this->paidMap($fee);
            $paid = array_sum($paidMap);
            $total = $fee ? $fee->total_fee : 0;
            $feeSem1 = (float) ($fee->fee_sem1 ?? 0);
            $feeSem2 = (float) ($fee->fee_sem2 ?? 0);
            $feeCf = (float) ($fee->carry_forward_amount ?? 0);

            return [
                'id' => $s->id,
                'name' => $s->full_name_gu,
                'standard' => $s->standard_label,
                'gaam' => $s->gaam,
                'mobile' => $s->mobile,
                'route' => $s->route->route_name ?? '',
                'fee_sem1' => $feeSem1,
                'fee_sem2' => $feeSem2,
                'carry_forward' => $feeCf,
                'total' => $total,
                'paid' => $paid,
                'due' => max(0, $total - $paid),
                'paid_sem1' => $paidMap['sem1'],
                'paid_sem2' => $paidMap['sem2'],
                'paid_cf' => $paidMap['carry_forward'],
                'due_sem1' => max(0, $feeSem1 - $paidMap['sem1']),
                'due_sem2' => max(0, $feeSem2 - $paidMap['sem2']),
                'due_cf' => max(0, $feeCf - $paidMap['carry_forward']),
            ];
        });

        $totals = [
            'total' => $students->sum('total'),
            'paid' => $students->sum('paid'),
            'due' => $students->sum('due'),
        ];

        return response()->json([
            'success' => true,
            'academic_year_id' => $yearId,
            'students' => $students,
            'totals' => $totals,
        ]);
    }

    public function collectFee(Request $request)
    {
        return $this->storeCollection($request);
    }

    public function updatePayment(Request $request, $id)
    {
        $payment = BusOnlyFeePayment::find($id);
        if (!$payment) {
            return response()->json(['success' => false, 'message' => 'ચુકવણી મળી નથી.'], 404);
        }

        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date_format:d/m/Y',
            'payment_method' => 'required|in:cash,bank,cheque,online',
            'reference_number' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:500',
        ]);

        $fee = $payment->studentFee;
        if ($fee) {
            $component = $this->paymentComponent($payment);

            $otherPaid = (float) BusOnlyFeePayment::where('bus_only_student_fee_id', $fee->id)
                ->where('id', '!=', $payment->id)
                ->sum('amount');
            $maxAllowed = max(0, $fee->total_fee - $otherPaid);

            $componentOtherPaid = 0.0;
            foreach ($fee->payments()->where('id', '!=', $payment->id)->get() as $other) {
                if ($this->paymentComponent($other) === $component) {
                    $componentOtherPaid += (float) $other->amount;
                }
            }
            $componentMax = max(0, $this->componentFee($fee, $component) - $componentOtherPaid);

            if ((float) $data['amount'] > $maxAllowed + 0.01) {
                return response()->json([
                    'success' => false,
                    'message' => 'આ વર્ષની ફી માટે વધુમાં વધુ ₹' . number_format($maxAllowed, 2) . ' જ વસૂલી શકાય.',
                ], 422);
            }

            if ((float) $data['amount'] > $componentMax + 0.01) {
                $labels = $this->componentLabels();
                return response()->json([
                    'success' => false,
                    'message' => $labels[$component] . ' માટે વધુમાં વધુ ₹' . number_format($componentMax, 2) . ' જ વસૂલી શકાય.',
                ], 422);
            }
        }

        $payment->update([
            'amount' => $data['amount'],
            'payment_date' => Carbon::createFromFormat('d/m/Y', $data['payment_date'])->format('Y-m-d'),
            'payment_method' => $data['payment_method'],
            'reference_number' => $data['reference_number'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'ચુકવણી સુધારી દેવાઈ (રસીદ ' . $payment->receipt_number . ').',
        ]);
    }

    public function deletePayment($id)
    {
        $payment = BusOnlyFeePayment::find($id);
        if (!$payment) {
            return response()->json(['success' => false, 'message' => 'ચુકવણી મળી નથી.'], 404);
        }

        $receipt = $payment->receipt_number;
        $amount = (float) $payment->amount;
        $labels = $this->componentLabels();
        $componentLabel = $labels[$this->paymentComponent($payment)] ?? '';
        $payment->delete();

        return response()->json([
            'success' => true,
            'message' => $componentLabel . ' ની ચુકવણી કાઢી નાખી. રસીદ ' . ($receipt ?: '-') . ' (₹' . number_format($amount, 2) . ') હવે બાકી ફીમાં પરત આવશે.',
        ]);
    }

    public function history(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|exists:bus_only_students,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
        ]);

        $student = BusOnlyStudent::with('route')->find($data['student_id']);
        $yearId = $this->resolveYearId($data['academic_year_id'] ?? null);
        $fee = $this->feeRow($student, $yearId);

        $query = BusOnlyFeePayment::where('bus_only_student_id', $student->id);
        if ($yearId) {
            $query->where(function ($q) use ($yearId, $fee) {
                $q->where('academic_year_id', $yearId);
                if ($fee) {
                    $q->orWhere('bus_only_student_fee_id', $fee->id);
                }
            });
        }

        $payments = $query->orderByDesc('payment_date')->orderByDesc('id')->get()
            ->map(function ($p) {
                $methodLabels = ['cash' => 'રોકડા', 'bank' => 'બેંક', 'cheque' => 'ચેક', 'online' => 'ઓનલાઇન'];
                $component = $this->paymentComponent($p);
                $componentLabels = $this->componentLabels();

                return [
                    'id' => $p->id,
                    'receipt_number' => $p->receipt_number,
                    'semester' => $p->semester,
                    'component' => $component,
                    'component_label' => $componentLabels[$component] ?? '',
                    'amount' => (float) $p->amount,
                    'payment_date' => $p->payment_date ? $p->payment_date->format('d/m/Y') : '',
                    'payment_date_raw' => $p->payment_date ? $p->payment_date->format('Y-m-d') : '',
                    'payment_method' => $methodLabels[$p->payment_method] ?? $p->payment_method,
                    'payment_method_raw' => $p->payment_method,
                    'reference_number' => $p->reference_number,
                    'notes' => $p->notes,
                ];
            });

        $paid = $payments->sum('amount');
        $total = $fee ? $fee->total_fee : 0;
        $paidMap = $this->paidMap($fee);

        return response()->json([
            'success' => true,
            'student' => [
                'id' => $student->id,
                'name' => $student->full_name_gu,
                'standard' => $student->standard_label,
                'route' => $student->route->route_name ?? '',
                'fee_sem1' => (float) ($fee->fee_sem1 ?? 0),
                'fee_sem2' => (float) ($fee->fee_sem2 ?? 0),
                'carry_forward' => (float) ($fee->carry_forward_amount ?? 0),
                'total' => $total,
                'paid' => $paid,
                'due' => max(0, $total - $paid),
                'paid_sem1' => $paidMap['sem1'],
                'paid_sem2' => $paidMap['sem2'],
                'paid_cf' => $paidMap['carry_forward'],
            ],
            'payments' => $payments,
        ]);
    }

    public function receipt(Request $request)
    {
        $studentId = $request->query('student_id');
        $rawIds = $request->query('payment_ids') ?: $request->query('payment_id');

        if (!$studentId || !$rawIds) {
            abort(404);
        }

        $ids = collect(explode(',', (string) $rawIds))
            ->map(fn ($v) => (int) trim($v))
            ->filter()
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            abort(404);
        }

        $student = BusOnlyStudent::with('route')->findOrFail($studentId);

        $payments = BusOnlyFeePayment::with('academicYear')
            ->where('bus_only_student_id', $student->id)
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get();

        if ($payments->isEmpty()) {
            abort(404);
        }

        $yearId = $payments->first()->academic_year_id;
        $fee = $payments->first()->studentFee
            ?: $this->feeRow($student, $yearId, false);

        // One section per fee component (સત્ર 1 / સત્ર 2 / કેરી ફોરવર્ડ).
        $labels = $this->componentLabels();
        $paidMap = $this->paidMap($fee);
        $sections = [];

        foreach ($labels as $component => $label) {
            $componentPayments = $payments
                ->filter(fn ($p) => $this->paymentComponent($p) === $component)
                ->values();

            if ($componentPayments->isEmpty()) {
                continue;
            }

            $paidNow = (float) $componentPayments->sum('amount');
            $componentTotal = $fee ? $this->componentFee($fee, $component) : $paidNow;
            $totalPaid = (float) ($paidMap[$component] ?? 0);

            $sections[] = [
                'component' => $component,
                'label' => $label,
                'payments' => $componentPayments,
                'paid_now' => $paidNow,
                'net_amount' => $componentTotal,
                'prev_paid' => max(0, $totalPaid - $paidNow),
                'due' => max(0, $componentTotal - $totalPaid),
            ];
        }

        $grandPaidNow = (float) $payments->sum('amount');
        $grandTotal = $fee ? $fee->total_fee : $grandPaidNow;
        $grandPaid = array_sum($paidMap);
        $grandDue = max(0, $grandTotal - $grandPaid);

        $school = \App\Models\SchoolSetting::find(1);

        $guDigits = ['શૂન્ય','એક','બે','ત્રણ','ચાર','પાંચ','છ','સાત','આઠ','નવ'];
        $guTeens = ['દસ','અગિયાર','બાર','તેર','ચૌદ','પંદર','સોળ','સત્તર','અઢાર','ઓગણીસ'];
        $guTens = ['','','વીસ','ત્રીસ','ચાલીસ','પચાસ','સાઠ','સિત્તેર','એંસી','નેવું'];
        $inWords = function ($num) use ($guDigits, $guTeens, $guTens) {
            $w = function ($n) use ($guDigits, $guTeens, $guTens) {
                $r = '';
                if ($n >= 100) { $r .= $guDigits[floor($n / 100)] . ' સો '; $n %= 100; }
                if ($n >= 20) { $r .= $guTens[floor($n / 10)] . ' '; $n %= 10; }
                elseif ($n >= 10) { $r .= $guTeens[$n - 10] . ' '; $n = 0; }
                if ($n > 0) $r .= $guDigits[$n] . ' ';
                return $r;
            };
            $whole = floor($num); $frac = round(($num - $whole) * 100);
            $words = '';
            if ($whole >= 10000000) { $words .= $w(floor($whole / 10000000)) . ' કરોડ '; $whole %= 10000000; }
            if ($whole >= 100000) { $words .= $w(floor($whole / 100000)) . ' લાખ '; $whole %= 100000; }
            if ($whole >= 1000) { $words .= $w(floor($whole / 1000)) . ' હજાર '; $whole %= 1000; }
            $words .= $w($whole);
            $words = trim($words) . ' રૂપિયા';
            if ($frac > 0) $words .= ' અને ' . $w($frac) . ' પૈસા';
            return $words . ' માત્ર';
        };

        return view('transport.bus-students.fee-collection.receipt', compact(
            'payments', 'sections', 'student', 'school', 'fee', 'inWords',
            'grandPaidNow', 'grandTotal', 'grandPaid', 'grandDue'
        ));
    }

    // ─── Year Carry Forward ──────────────────────────────────────

    public function carryForwardPage()
    {
        $academicYears = AcademicYear::orderByDesc('year')->get();
        $routes = Route::where('is_active', true)->orderBy('route_name')->get();

        return view('transport.bus-students.carry-forward', compact('academicYears', 'routes'));
    }

    public function carryForwardPreview(Request $request)
    {
        $data = $request->validate([
            'from_year_id' => 'required|exists:academic_years,id',
            'to_year_id' => 'required|exists:academic_years,id|different:from_year_id',
            'route_id' => 'nullable|exists:routes,id',
        ]);

        $query = BusOnlyStudent::with('route')->active();
        if (!empty($data['route_id'])) {
            $query->where('route_id', $data['route_id']);
        }

        $students = $query->orderBy('full_name_gu')->get()->map(function ($s) use ($data) {
            $fromFee = $this->feeRow($s, (int) $data['from_year_id'], false);
            $paid = $fromFee ? (float) $fromFee->payments()->sum('amount') : 0;
            $total = $fromFee ? $fromFee->total_fee : 0;
            $due = max(0, $total - $paid);

            $toFee = BusOnlyStudentFee::where('bus_only_student_id', $s->id)
                ->where('academic_year_id', $data['to_year_id'])
                ->first();

            return [
                'id' => $s->id,
                'name' => $s->full_name_gu,
                'standard' => $s->standard_label,
                'gaam' => $s->gaam,
                'route' => $s->route->route_name ?? '',
                'from_fee_sem1' => (float) ($fromFee->fee_sem1 ?? 0),
                'from_fee_sem2' => (float) ($fromFee->fee_sem2 ?? 0),
                'from_total' => $total,
                'from_paid' => $paid,
                'from_due' => $due,
                'has_from_fee' => (bool) $fromFee,
                'already_added' => (bool) $toFee,
            ];
        });

        return response()->json([
            'success' => true,
            'students' => $students,
        ]);
    }

    public function carryForwardApply(Request $request)
    {
        $data = $request->validate([
            'from_year_id' => 'required|exists:academic_years,id',
            'to_year_id' => 'required|exists:academic_years,id|different:from_year_id',
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'exists:bus_only_students,id',
        ]);

        $created = 0;
        $updated = 0;

        foreach ($data['student_ids'] as $studentId) {
            $student = BusOnlyStudent::find($studentId);
            if (!$student) {
                continue;
            }

            $fromFee = $this->feeRow($student, (int) $data['from_year_id'], false);
            if (!$fromFee) {
                continue;
            }

            $paid = (float) $fromFee->payments()->sum('amount');
            $due = max(0, $fromFee->total_fee - $paid);

            $toFee = BusOnlyStudentFee::where('bus_only_student_id', $student->id)
                ->where('academic_year_id', $data['to_year_id'])
                ->first();

            if ($toFee) {
                $toFee->update([
                    'fee_sem1' => $fromFee->fee_sem1,
                    'fee_sem2' => $fromFee->fee_sem2,
                    'carry_forward_amount' => $due,
                ]);
                $updated++;
            } else {
                BusOnlyStudentFee::create([
                    'bus_only_student_id' => $student->id,
                    'academic_year_id' => $data['to_year_id'],
                    'fee_sem1' => $fromFee->fee_sem1,
                    'fee_sem2' => $fromFee->fee_sem2,
                    'carry_forward_amount' => $due,
                ]);
                $created++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => $created . ' વિદ્યાર્થીની ફી નવા વર્ષમાં ઉમેરાઈ' . ($updated ? ', ' . $updated . ' અપડેટ થઈ' : '') . '.',
            'created' => $created,
            'updated' => $updated,
        ]);
    }

    // ─── Due / Collection Reports ────────────────────────────────

    private function dueStudents(?int $yearId, $routeId = null)
    {
        $query = BusOnlyStudent::with('route')->active();

        if ($routeId) {
            $query->where('route_id', $routeId);
        }

        return $query->orderBy('full_name_gu')->get()->map(function ($s) use ($yearId) {
            $fee = $this->feeRow($s, $yearId);
            $paid = $fee ? (float) $fee->payments()->sum('amount') : 0;
            $total = $fee ? $fee->total_fee : 0;

            $s->current_sem1 = (float) ($fee->fee_sem1 ?? 0);
            $s->current_sem2 = (float) ($fee->fee_sem2 ?? 0);
            $s->total_fee = $total;
            $s->paid_fee = $paid;
            $s->due_fee = max(0, $total - $paid);
            $s->carry_forward = (float) ($fee->carry_forward_amount ?? 0);
            return $s;
        });
    }

    public function dueList(Request $request)
    {
        $routes = Route::where('is_active', true)->orderBy('route_name')->get();
        $academicYears = AcademicYear::orderByDesc('year')->get();
        $yearId = $this->resolveYearId($request->input('academic_year_id'));

        $students = $this->dueStudents($yearId, $request->input('route_id'));

        $grandSem1 = $students->sum('current_sem1');
        $grandSem2 = $students->sum('current_sem2');
        $grandCarry = $students->sum('carry_forward');
        $grandTotal = $students->sum('total_fee');
        $grandPaid = $students->sum('paid_fee');
        $grandDue = $students->sum('due_fee');

        return view('transport.bus-students.due-list', compact(
            'students', 'routes', 'academicYears', 'yearId',
            'grandSem1', 'grandSem2', 'grandCarry', 'grandTotal', 'grandPaid', 'grandDue'
        ));
    }

    public function printDueList(Request $request)
    {
        $yearId = $this->resolveYearId($request->input('academic_year_id'));
        $students = $this->dueStudents($yearId, $request->input('route_id'));

        $school = \App\Models\SchoolSetting::find(1);
        $year = $yearId ? AcademicYear::find($yearId) : null;
        $grandSem1 = $students->sum('current_sem1');
        $grandSem2 = $students->sum('current_sem2');
        $grandCarry = $students->sum('carry_forward');
        $grandTotal = $students->sum('total_fee');
        $grandPaid = $students->sum('paid_fee');
        $grandDue = $students->sum('due_fee');

        return view('transport.bus-students.print-due-list', compact(
            'students', 'school', 'year', 'request',
            'grandSem1', 'grandSem2', 'grandCarry', 'grandTotal', 'grandPaid', 'grandDue'
        ));
    }

    public function collectionReport(Request $request)
    {
        $routes = Route::where('is_active', true)->orderBy('route_name')->get();
        $academicYears = AcademicYear::orderByDesc('year')->get();
        $yearId = $this->resolveYearId($request->input('academic_year_id'));

        [$payments, $totals] = $this->collectionData(
            $yearId,
            $request->input('route_id'),
            $request->input('date_from'),
            $request->input('date_to')
        );

        $year = $yearId ? AcademicYear::find($yearId) : null;

        return view('transport.bus-students.collection-report', compact(
            'payments', 'totals', 'routes', 'academicYears', 'yearId', 'year', 'request'
        ));
    }

    public function printCollectionReport(Request $request)
    {
        $yearId = $this->resolveYearId($request->input('academic_year_id'));
        [$payments, $totals] = $this->collectionData(
            $yearId,
            $request->input('route_id'),
            $request->input('date_from'),
            $request->input('date_to')
        );

        $school = \App\Models\SchoolSetting::find(1);
        $year = $yearId ? AcademicYear::find($yearId) : null;

        return view('transport.bus-students.print-collection-report', compact(
            'payments', 'totals', 'school', 'year', 'request'
        ));
    }

    private function collectionData(?int $yearId, $routeId, $dateFrom, $dateTo): array
    {
        $query = BusOnlyFeePayment::with('student.route')
            ->when($yearId, fn ($q) => $q->where('academic_year_id', $yearId))
            ->when($routeId, fn ($q) => $q->whereHas('student', fn ($q2) => $q2->where('route_id', $routeId)))
            ->when($dateFrom, fn ($q) => $q->whereDate('payment_date', '>=', Carbon::parse($dateFrom)->format('Y-m-d')))
            ->when($dateTo, fn ($q) => $q->whereDate('payment_date', '<=', Carbon::parse($dateTo)->format('Y-m-d')))
            ->orderBy('payment_date')
            ->orderBy('id');

        $payments = $query->get();

        $totals = [
            'grand' => (float) $payments->sum('amount'),
            'cash' => (float) $payments->where('payment_method', 'cash')->sum('amount'),
            'bank' => (float) $payments->where('payment_method', 'bank')->sum('amount'),
            'cheque' => (float) $payments->where('payment_method', 'cheque')->sum('amount'),
            'online' => (float) $payments->where('payment_method', 'online')->sum('amount'),
            'count' => $payments->count(),
        ];

        return [$payments, $totals];
    }

    // ─── Excel Import ────────────────────────────────────────────

    public function importView()
    {
        $routes = Route::where('is_active', true)->orderBy('route_name')->get();
        $academicYears = AcademicYear::orderByDesc('year')->get();
        $yearId = $this->resolveYearId();

        return view('transport.bus-students.import', compact('routes', 'academicYears', 'yearId'));
    }

    public function importDemo()
    {
        return Excel::download(new BusOnlyStudentDemoExport, 'nexschool_bus_students_demo.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
            'academic_year_id' => 'nullable|exists:academic_years,id',
        ]);

        $yearId = $this->resolveYearId($request->input('academic_year_id'));

        $import = new BusOnlyStudentsImport($yearId);
        Excel::import($import, $request->file('file'));

        return response()->json([
            'success' => true,
            'message' => $import->getImportedCount() . ' બસ વિદ્યાર્થી ઉમેરાયા'
                . ($import->getSkippedCount() ? ', ' . $import->getSkippedCount() . ' અવગણાયા' : ''),
            'imported' => $import->getImportedCount(),
            'skipped' => $import->getSkippedCount(),
            'errors' => $import->getErrors(),
        ]);
    }

    public function printRouteList(Request $request)
    {
        $routeId = $request->route_id;
        $query = BusOnlyStudent::with('route')->active();

        if ($routeId) {
            $query->where('route_id', $routeId);
        }

        $busStudents = $query->orderBy('full_name_gu')->get();

        $school = \App\Models\SchoolSetting::find(1);
        $routes = $routeId ? collect([Route::find($routeId)]) : Route::where('is_active', true)->orderBy('route_name')->get();

        return view('transport.bus-students.print-route-list', compact(
            'busStudents', 'school', 'routes', 'routeId'
        ));
    }

    public function getRoutes()
    {
        $routes = Route::where('is_active', true)->orderBy('route_name')->get(['id', 'route_name']);
        return response()->json($routes);
    }
}
