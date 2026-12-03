<?php

namespace App\Imports;

use App\Models\BusOnlyStudent;
use App\Models\BusOnlyStudentFee;
use App\Models\Route;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class BusOnlyStudentsImport implements ToCollection, WithHeadingRow
{
    protected array $errors = [];
    protected int $imported = 0;
    protected int $skipped = 0;

    public function __construct(private ?int $academicYearId = null)
    {
    }

    public function headingRow(): int
    {
        return 1;
    }

    public function collection(Collection $rows)
    {
        $this->errors = [];
        $this->imported = 0;
        $this->skipped = 0;

        $routes = Route::where('is_active', true)->get();
        $routeByName = [];
        foreach ($routes as $route) {
            $routeByName[mb_strtolower(trim($route->route_name))] = $route;
        }

        foreach ($rows as $index => $row) {
            $rowNum = $index + 2;

            $row = $row->map(function ($value) {
                return $value !== null ? trim((string) $value) : '';
            });

            if ($row->filter(fn ($v) => $v !== '')->isEmpty()) {
                continue;
            }

            $validator = Validator::make($row->toArray(), [
                'full_name_gu' => 'required|string|max:255',
                'standard_label' => 'nullable|string|max:50',
                'gaam' => 'nullable|string|max:100',
                'mobile' => 'nullable|digits:10',
                'route' => 'required|string|max:255',
                'fee_sem1' => 'nullable|numeric|min:0',
                'fee_sem2' => 'nullable|numeric|min:0',
                'carry_forward' => 'nullable|numeric|min:0',
            ]);

            if ($validator->fails()) {
                $this->errors[] = "હરોળ $rowNum: " . $validator->errors()->first() . ' — અવગણ્યો';
                $this->skipped++;
                continue;
            }

            $routeKey = mb_strtolower(trim((string) $row['route']));
            $route = $routeByName[$routeKey] ?? null;

            if (!$route && is_numeric($row['route'])) {
                $route = $routes->firstWhere('id', (int) $row['route']);
            }

            if (!$route) {
                $this->errors[] = "હરોળ $rowNum: રૂટ '{$row['route']}' મળ્યો નહીં — અવગણ્યો (રૂટનું નામ બરાબર લખો)";
                $this->skipped++;
                continue;
            }

            $mobile = $row['mobile'] ?: null;
            $existing = BusOnlyStudent::where('full_name_gu', $row['full_name_gu'])
                ->when($mobile, fn ($q) => $q->where('mobile', $mobile))
                ->when(!$mobile, fn ($q) => $q->whereNull('mobile'))
                ->first();

            if ($existing) {
                $this->errors[] = "હરોળ $rowNum: '{$row['full_name_gu']}' પહેલેથી છે — અવગણ્યો";
                $this->skipped++;
                continue;
            }

            $feeSem1 = (float) ($row['fee_sem1'] !== '' ? $row['fee_sem1'] : 0);
            $feeSem2 = (float) ($row['fee_sem2'] !== '' ? $row['fee_sem2'] : 0);
            $carryForward = (float) ($row['carry_forward'] !== '' ? $row['carry_forward'] : 0);

            try {
                $student = BusOnlyStudent::create([
                    'full_name_gu' => $row['full_name_gu'],
                    'standard_label' => $row['standard_label'] ?: null,
                    'gaam' => $row['gaam'] ?: null,
                    'mobile' => $mobile,
                    'route_id' => $route->id,
                    'fee_sem1' => $feeSem1,
                    'fee_sem2' => $feeSem2,
                    'status' => 'active',
                ]);

                if ($this->academicYearId) {
                    BusOnlyStudentFee::create([
                        'bus_only_student_id' => $student->id,
                        'academic_year_id' => $this->academicYearId,
                        'fee_sem1' => $feeSem1,
                        'fee_sem2' => $feeSem2,
                        'carry_forward_amount' => $carryForward,
                    ]);
                }

                $this->imported++;
            } catch (\Throwable $e) {
                $this->errors[] = "હરોળ $rowNum: સાચવવામાં ભૂલ — " . $e->getMessage();
                $this->skipped++;
            }
        }
    }

    public function getImportedCount(): int
    {
        return $this->imported;
    }

    public function getSkippedCount(): int
    {
        return $this->skipped;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
