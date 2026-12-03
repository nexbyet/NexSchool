<!DOCTYPE html>
<html lang="gu">
<head>
<meta charset="UTF-8">
<title>બસ ફી વસૂલાત રિપોર્ટ</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Gujarati:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    @page { size: A4 portrait; margin: 10mm; }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Anek Gujarati', 'DejaVu Sans', sans-serif; font-size: 10pt; color: #000; }
    .header { text-align: center; margin-bottom: 8px; }
    .header .school-name { font-size: 14pt; font-weight: 800; }
    .header .title { font-size: 12pt; font-weight: 700; margin-top: 4px; }
    .header .subtitle { font-size: 9pt; color: #555; }
    .summary { display: flex; justify-content: space-between; border: 1px solid #333; padding: 4px 8px; font-size: 9pt; margin-top: 6px; }
    table { width: 100%; border-collapse: collapse; margin-top: 6px; }
    th, td { border: 1px solid #333; padding: 4px 6px; text-align: center; }
    th { background: #e2e8f0; font-size: 8pt; font-weight: 700; }
    td { font-size: 9pt; }
    .text-left { text-align: left; }
    .text-right { text-align: right; }
    .tfoot td { font-weight: 700; background: #f1f5f9; border-top: 2px solid #000; }
    .footer { margin-top: 20px; display: flex; justify-content: space-between; font-size: 8pt; }
    .sign-line { border-top: 1px solid #333; display: inline-block; min-width: 50mm; }
    .no-print { text-align: center; margin-bottom: 8px; }
    .no-print button { padding: 6px 16px; font-size: 11pt; font-weight: 600; border: none; border-radius: 4px; cursor: pointer; background: #0284c7; color: #fff; }
    @media print { body { -webkit-print-color-adjust: exact; print-color-adjust: exact; } .no-print { display: none !important; } }
</style>
</head>
<body>
<div class="no-print">
    <button onclick="window.print()">🖨️ પ્રિન્ટ કરો</button>
</div>

<div class="header">
    <div class="school-name">{{ $school->school_name_gu ?? $school->school_name_en ?? 'શાળા' }}</div>
    <div class="title">બસ ફી વસૂલાત રિપોર્ટ</div>
    <div class="subtitle">
        @if($year) વર્ષ: {{ $year->year }} @endif
        @if(request('route_id'))
            @php $rt = \App\Models\Route::find(request('route_id')); @endphp
            / રૂટ: {{ $rt?->route_name ?? '—' }}
        @endif
        @if(request('date_from') || request('date_to'))
            / {{ request('date_from') ? \Carbon\Carbon::parse(request('date_from'))->format('d/m/Y') : '...' }}
            થી {{ request('date_to') ? \Carbon\Carbon::parse(request('date_to'))->format('d/m/Y') : '...' }}
        @endif
    </div>
</div>

<div class="summary">
    <span>રસીદો: <strong>{{ $totals['count'] }}</strong></span>
    <span>રોકડા: <strong>₹{{ number_format($totals['cash'], 0) }}</strong></span>
    <span>બેંક: <strong>₹{{ number_format($totals['bank'], 0) }}</strong></span>
    <span>ચેક: <strong>₹{{ number_format($totals['cheque'], 0) }}</strong></span>
    <span>ઓનલાઇન: <strong>₹{{ number_format($totals['online'], 0) }}</strong></span>
    <span>કુલ: <strong>₹{{ number_format($totals['grand'], 0) }}</strong></span>
</div>

<table>
    <thead>
        <tr>
            <th style="width:8mm">ક્રમ</th>
            <th style="width:22mm">રસીદ નં</th>
            <th style="width:18mm">તારીખ</th>
            <th class="text-left">વિદ્યાર્થી</th>
            <th style="width:16mm">ધોરણ</th>
            <th style="width:22mm">રૂટ</th>
            <th style="width:18mm">ફી વિભાગ</th>
            <th style="width:20mm">પદ્ધતિ</th>
            <th style="width:20mm">રકમ</th>
        </tr>
    </thead>
    <tbody>
        @forelse($payments as $i => $p)
        @php $methodLabels = ['cash' => 'રોકડા', 'bank' => 'બેંક', 'cheque' => 'ચેક', 'online' => 'ઓનલાઇન']; @endphp
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $p->receipt_number ?: '—' }}</td>
            <td>{{ $p->payment_date ? $p->payment_date->format('d/m/Y') : '' }}</td>
            <td class="text-left">{{ $p->student->full_name_gu ?? '—' }}</td>
            <td>{{ $p->student->standard_label ?? '—' }}</td>
            <td>{{ $p->student->route->route_name ?? '—' }}</td>
            <td>{{ $p->component_label }}</td>
            <td>{{ $methodLabels[$p->payment_method] ?? $p->payment_method }}</td>
            <td class="text-right">₹{{ number_format($p->amount, 0) }}</td>
        </tr>
        @empty
        <tr><td colspan="9">કોઈ વસૂલાત મળી નથી</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="tfoot">
            <td colspan="8" class="text-right">કુલ વસૂલાત:</td>
            <td class="text-right">₹{{ number_format($totals['grand'], 0) }}</td>
        </tr>
    </tfoot>
</table>

<div class="footer">
    <span>તારીખ: ___________</span>
    <span>સહી: <span class="sign-line">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span></span>
</div>
</body>
</html>
