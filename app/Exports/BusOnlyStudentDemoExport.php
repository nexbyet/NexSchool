<?php

namespace App\Exports;

use App\Models\Route;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BusOnlyStudentDemoExport implements FromArray, WithHeadings, WithStyles
{
    public function headings(): array
    {
        return [
            'full_name_gu',
            'standard_label',
            'gaam',
            'mobile',
            'route',
            'fee_sem1',
            'fee_sem2',
            'carry_forward',
        ];
    }

    public function array(): array
    {
        $routeName = Route::where('is_active', true)->orderBy('route_name')->value('route_name') ?? 'રૂટ 1';

        return [
            ['કિરણ પટેલ', 'ધોરણ 5', 'અમદાવાદ', '9876543210', $routeName, 3000, 3000, 0],
            ['મીના શાહ', 'ધોરણ 7', 'ગાંધીનગર', '9876543211', $routeName, 3500, 3500, 1500],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('1')->getFont()->setBold(true);
        $sheet->getStyle('A1:H1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFFFF3CD');

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return [];
    }
}
