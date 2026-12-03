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

    private function createPayment(array $data, BusOnlyStudent $student, int $yearId): BusOnlyFeePayment
    {
        $fee = $this->feeRow($student, $yearId);

        return BusOnlyFeePayment::create([
            'bus_only_student_id' => $student->id,
            'bus_only_student_fee_id' => $fee?->id,
            'academic_year_id' => $yearId,
            'semester' => $data['semester'],
            'receipt_number' => $this->nextReceiptNumber(),
            'amount' => $data['amount'],
            'payment_date' => Carbon::createFromFormat('d/m/Y', $data['payment_date'])->format('Y-m-d'),
            'payment_method' => $data['payment_method'],
            'reference_number' => $data['reference_number'] ?? null,
            'notes' => $data['notes'] ?? null,
            'received_by' => auth()->id(),
        ]);
    }

    private function paymentValidationRules(): array
    {
        return [
            'semester' => 'required|in:1,2',
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date_format:d/m/Y',
            'payment_method' => 'required|in:cash,bank,cheque,online',
            'reference_number' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:500',
        ];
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
            $student->fee_sem1 = (float) ($fee->fee_sem1 ?? $student->fee_sem1);
            $student->fee_sem2 = (float) ($fee->fee_sem2 ?? $student->fee_sem2);
            $student->carry_forward_amount = (float) ($fee->carry_forward_amount ?? 0);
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
        $data = $request->validate(array_merge([
            'bus_only_student_id' => 'required|exists:bus_only_students,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
        ], $this->paymentValidationRules()));

        $student = BusOnlyStudent::findOrFail($data['bus_only_student_id']);
        $yearId = $this->resolveYearId($data['academic_year_id'] ?? null);
        $fee = $this->feeRow($student, $yearId);

        if ($fee && (float) $data['amount'] > $fee->due_amount + 0.01) {
            return response()->json([
                'success' => false,
                'message' => 'બાકી ફી ₹' . number_format($fee->due_amount, 2) . ' છે. તેથી વધુ રકમ ભરી શકાય નહીં.',
            ], 422);
        }

        $payment = $this->createPayment($data, $student, $yearId);

        return response()->json([
            'success' => true,
            'message' => 'ફી ચુકવણી સફળ (રસીદ ' . $payment->receipt_number . ')',
            'payment_id' => $payment->id,
            'receipt_number' => $payment->receipt_number,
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
            $paid = $fee ? (float) $fee->payments()->sum('amount') : 0;
            $total = $fee ? $fee->total_fee : 0;

            return [
                'id' => $s->id,
                'name' => $s->full_name_gu,
                'standard' => $s->standard_label,
                'gaam' => $s->gaam,
                'mobile' => $s->mobile,
                'route' => $s->route->route_name ?? '',
                'fee_sem1' => (float) ($fee->fee_sem1 ?? 0),
                'fee_sem2' => (float) ($fee->fee_sem2 ?? 0),
                'carry_forward' => (float) ($fee->carry_forward_amount ?? 0),
                'total' => $total,
                'paid' => $paid,
                'due' => max(0, $total - $paid),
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
        $data = $request->validate(array_merge([
            'bus_only_student_id' => 'required|exists:bus_only_students,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
        ], $this->paymentValidationRules()));

        $student = BusOnlyStudent::findOrFail($data['bus_only_student_id']);
        $yearId = $this->resolveYearId($data['academic_year_id'] ?? null);
        $fee = $this->feeRow($student, $yearId);

        if ($fee && (float) $data['amount'] > $fee->due_amount + 0.01) {
            return response()->json([
                'success' => false,
                'message' => 'બાકી ફી ₹' . number_format($fee->due_amount, 2) . ' છે. તેથી વધુ રકમ ભરી શકાય નહીં.',
            ], 422);
        }

        $payment = $this->createPayment($data, $student, $yearId);

        return response()->json([
            'success' => true,
            'message' => 'ફી ચુકવણી સફળ (રસીદ ' . $payment->receipt_number . ')',
            'payment_id' => $payment->id,
            'receipt_number' => $payment->receipt_number,
        ]);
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
            $otherPaid = (float) BusOnlyFeePayment::where('bus_only_student_fee_id', $fee->id)
                ->where('id', '!=', $payment->id)
                ->sum('amount');
            $maxAllowed = max(0, $fee->total_fee - $otherPaid);

            if ((float) $data['amount'] > $maxAllowed + 0.01) {
                return response()->json([
                    'success' => false,
                    'message' => 'આ વર્ષની ફી માટે વધુમાં વધુ ₹' . number_format($maxAllowed, 2) . ' જ વસૂલી શકાય.',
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
        $payment->delete();

        return response()->json([
            'success' => true,
            'message' => 'ચુકવણી કાઢી નાખી. રસીદ ' . ($receipt ?: '-') . ' (₹' . number_format($amount, 2) . ') હવે બાકી ફીમાં પરત આવશે.',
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
                return [
                    'id' => $p->id,
                    'receipt_number' => $p->receipt_number,
                    'semester' => $p->semester,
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
            ],
            'payments' => $payments,
        ]);
    }

    public function receipt(Request $request)
    {
        $paymentId = $request->query('payment_id');
        $studentId = $request->query('student_id');

        if (!$paymentId || !$studentId) {
            abort(404);
        }

        $payment = BusOnlyFeePayment::with('student.route', 'academicYear')->findOrFail($paymentId);
        $student = BusOnlyStudent::with('route')->findOrFail($studentId);
        $fee = $payment->studentFee;

        if (!$fee) {
            $fee = $this->feeRow($student, $payment->academic_year_id, false);
        }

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
            'payment', 'student', 'school', 'inWords', 'fee'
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
