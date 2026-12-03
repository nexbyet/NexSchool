@extends('layouts.app')
@section('title', 'બસ ફી રસીદ')
@php
    $methodLabels = ['cash' => 'રોકડા', 'bank' => 'બેંક ટ્રાન્સફર', 'cheque' => 'ચેક', 'online' => 'ઓનલાઇન'];
@endphp
<style>
    @page { margin: 8mm; size: A4 portrait; }
    @media print {
        html, body { margin: 0; padding: 0; width: 100%; }
        body * { visibility: hidden; }
        #receipt-area, #receipt-area * { visibility: visible; }
        #receipt-area {
            position: absolute; left: 0; top: 0;
            width: 100%; max-width: 100%;
            margin: 0; padding: 0;
            border: none !important;
            box-shadow: none !important;
            box-sizing: border-box;
        }
        .no-print { display: none !important; }
        .rcpt-section { page-break-inside: avoid; break-inside: avoid; }
        .rcpt-header { display: flex; align-items: center; gap: 8px; padding: 8px 12px; border-bottom: 2px solid #9ca3af; margin-bottom: 6px; }
        .rcpt-header img { max-height: 40px; width: auto; }
        .rcpt-header .school-name { font-size: 13px; font-weight: 700; }
        .rcpt-header .school-sub { font-size: 9px; color: #6b7280; }
        .rcpt-body { padding: 0 12px; }
        .rcpt-body .info-table td { padding: 2px 0; font-size: 11px; }
        .rcpt-body .section-box { border: 1.5px solid #d1d5db; border-radius: 4px; padding: 6px 8px; margin-bottom: 6px; font-size: 11px; }
        .rcpt-body .section-box .heading { font-size: 10px; font-weight: 700; color: #4b5563; margin-bottom: 3px; border-bottom: 1px solid #e5e7eb; padding-bottom: 2px; }
        .rcpt-body .section-box .row { display: flex; justify-content: space-between; padding: 1px 0; font-size: 11px; }
        .rcpt-body .section-box .row .label { color: #6b7280; }
        .rcpt-body .section-box .row .value { font-weight: 600; color: #111827; }
        .rcpt-footer { font-size: 9px; color: #9ca3af; text-align: center; border-top: 1.5px solid #e5e7eb; padding: 4px 12px; margin-top: 4px; }
        hr { margin: 3px 0; border: none; border-top: 1px solid #d1d5db; }
    }
</style>
@section('content')
<div class="p-2 md:p-3">
    <div class="no-print mb-2 flex items-center gap-2">
        <a href="{{ route('transport.bus-students.fee-collection') }}" class="text-xs text-gray-500 hover:text-gray-700 flex items-center gap-1"><i class="lni lni-arrow-left text-xs"></i> પાછા જાઓ</a>
        <button onclick="window.print()" class="px-3 py-1.5 bg-emerald-600 text-white text-xs font-medium rounded-lg hover:bg-emerald-700 transition flex items-center gap-1.5 ml-auto"><i class="lni lni-printer text-xs"></i> પ્રિન્ટ</button>
    </div>

    <div id="receipt-area" class="mx-auto bg-white border border-gray-200 shadow-lg max-w-[210mm]">
        @foreach ($sections as $section)
        @php
            $firstPay = $section['payments']->first();
            $showBorder = !$loop->first;
        @endphp
        <div class="rcpt-section p-4 {{ $showBorder ? 'border-t-2 border-gray-300 pt-4 mt-2' : '' }}">
            <div class="flex items-start gap-3 pb-2 mb-2 border-b border-gray-400">
                @if($school && $school->logo)
                <div class="flex-shrink-0">
                    <img src="{{ asset('storage/' . $school->logo) }}" alt="Logo" class="h-14 w-auto">
                </div>
                @endif
                <div class="flex-1 min-w-0">
                    <h1 class="text-base font-bold text-gray-900 uppercase tracking-wide">{{ $school->school_name_gu ?? 'શાળા' }}</h1>
                    @if($school && $school->school_name_en && $school->school_name_en !== ($school->school_name_gu ?? ''))
                    <p class="text-[11px] text-gray-500 uppercase tracking-wider">{{ $school->school_name_en }}</p>
                    @endif
                    <p class="text-[11px] text-gray-600 mt-0.5">{{ $school->address ?? '' }}</p>
                    @if($school && ($school->phone || $school->email))
                    <p class="text-[10px] text-gray-500 mt-0.5">
                        @if($school->phone)ફોન: {{ $school->phone }}@endif
                        @if($school->phone && $school->email) | @endif
                        @if($school->email)ઇમેઇલ: {{ $school->email }}@endif
                    </p>
                    @endif
                </div>
            </div>

            <div class="text-center mb-2 border-b border-gray-900 pb-1">
                <h2 class="text-sm font-bold text-gray-800">બસ ફી — રસીદ <span class="font-bold text-gray-800 ml-1">({{ $section['label'] }})</span></h2>
            </div>

            <div class="flex justify-between text-xs mb-2">
                <div><span class="text-gray-500">રસીદ નં:</span> <span class="font-bold text-gray-900 font-mono">{{ $section['payments']->pluck('receipt_number')->implode(', ') }}</span></div>
                <div><span class="text-gray-500">તા:</span> <span class="font-semibold text-gray-900">{{ $firstPay?->payment_date ? date('d/m/Y', strtotime($firstPay->payment_date)) : '' }}</span></div>
            </div>

            <div class="text-xs mb-2 bg-gray-50 rounded-lg p-2 border border-gray-200">
                <table class="w-full">
                    <tr><td class="text-gray-500 w-16 py-0.5 align-top">નામ</td><td class="font-bold text-gray-900 py-0.5">{{ $student->full_name_gu ?? '' }}</td></tr>
                    <tr>
                        <td class="text-gray-500 w-16 py-0.5">ધોરણ</td>
                        <td class="font-semibold text-gray-900 py-0.5">{{ $student->standard_label ?: '—' }}</td>
                        <td class="text-gray-500 w-16 text-right py-0.5">રૂટ</td>
                        <td class="font-semibold text-gray-900 py-0.5">{{ $student->route->route_name ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td class="text-gray-500 w-16 py-0.5">ગામ</td>
                        <td class="font-semibold text-gray-900 py-0.5">{{ $student->gaam ?: '—' }}</td>
                        <td class="text-gray-500 w-16 text-right py-0.5">વર્ષ</td>
                        <td class="font-semibold text-gray-900 py-0.5">{{ $firstPay?->academicYear?->year ?? '' }}</td>
                    </tr>
                </table>
            </div>

            <div class="border border-gray-300 rounded-lg p-2 mb-2">
                <p class="text-xs font-bold text-gray-600 mb-1 border-b border-gray-200 pb-1">ફી વિગત</p>
                <div class="flex justify-between text-xs py-0.5"><span class="text-gray-700">{{ $section['label'] }} ફી</span><span class="font-medium text-gray-900">₹{{ number_format($section['net_amount'], 2) }}</span></div>
                <hr class="border-t border-gray-300 my-1">
                <div class="flex justify-between text-xs font-bold"><span>કુલ ચુકવવાપાત્ર રકમ</span><span>₹{{ number_format($section['net_amount'], 2) }}</span></div>
            </div>

            <div class="border border-gray-300 rounded-lg p-2 mb-2">
                <div class="flex justify-between text-xs py-0.5"><span class="text-gray-600">આજે ચૂકવેલ રકમ</span><span class="font-bold text-emerald-700 text-sm">₹{{ number_format($section['paid_now'], 2) }}</span></div>
                <div class="flex justify-between text-xs py-0.5"><span class="text-gray-600">આગળ ચૂકવેલ રકમ</span><span class="font-medium text-gray-700">₹{{ number_format($section['prev_paid'], 2) }}</span></div>
                <hr class="border-t border-gray-300 my-1">
                <div class="flex justify-between text-xs font-bold py-0.5"><span class="text-gray-700">હવે બાકી રકમ</span><span class="text-sm {{ $section['due'] > 0 ? 'text-red-700' : 'text-emerald-700' }}">₹{{ number_format($section['due'], 2) }}</span></div>
            </div>

            <div class="flex items-center gap-3 text-[10px] text-gray-500 mb-2">
                <span>ચુકવણી: <span class="font-medium text-gray-700">{{ $firstPay ? ($methodLabels[$firstPay->payment_method] ?? $firstPay->payment_method) : '—' }}</span></span>
                @if($firstPay && $firstPay->reference_number)<span>સંદર્ભ: <span class="font-medium text-gray-700">{{ $firstPay->reference_number }}</span></span>@endif
                @if($firstPay && $firstPay->notes)<span>નોંધ: <span class="font-medium text-gray-700">{{ $firstPay->notes }}</span></span>@endif
            </div>

            <div class="text-center text-[10px] text-gray-500 border-t border-gray-200 pt-1">
                <p>રકમ અક્ષરમાં: <span class="font-bold text-gray-800 text-xs">{{ $inWords($section['paid_now']) }}</span></p>
                <p class="italic text-[9px] text-gray-400 mt-0.5">આ રસીદ કમ્પ્યુટર દ્વારા જનરેટ થયેલ છે. તેના પર સહી જરૂરી નથી.</p>
            </div>
        </div>
        @endforeach

        {{-- Overall summary of the whole year --}}
        <div class="rcpt-section p-4 border-t-2 border-gray-300 pt-4 mt-2">
            <div class="border border-gray-300 rounded-lg p-3 mb-2 bg-gray-50">
                <p class="text-xs font-bold text-gray-600 mb-1 border-b border-gray-200 pb-1">વર્ષની ફી સારાંશ</p>
                <div class="flex justify-between text-xs py-0.5"><span class="text-gray-600">કુલ ફી (સત્ર 1 + સત્ર 2 + કેરી ફોરવર્ડ)</span><span class="font-medium text-gray-900">₹{{ number_format($grandTotal, 2) }}</span></div>
                <div class="flex justify-between text-xs py-0.5"><span class="text-gray-600">આજે ચૂકવેલ (આ રસીદ)</span><span class="font-bold text-emerald-700">₹{{ number_format($grandPaidNow, 2) }}</span></div>
                <div class="flex justify-between text-xs py-0.5"><span class="text-gray-600">અત્યાર સુધી ચૂકવેલ (કુલ)</span><span class="font-medium text-gray-700">₹{{ number_format($grandPaid, 2) }}</span></div>
                <hr class="border-t border-gray-300 my-1">
                <div class="flex justify-between text-xs font-bold py-0.5"><span class="text-gray-700">હવે કુલ બાકી</span><span class="text-sm {{ $grandDue > 0 ? 'text-red-700' : 'text-emerald-700' }}">₹{{ number_format($grandDue, 2) }}</span></div>
            </div>

            <div class="text-center text-[10px] text-gray-500 border-t border-gray-200 pt-1">
                <p>આજે ચૂકવેલ કુલ રકમ અક્ષરમાં: <span class="font-bold text-gray-800 text-xs">{{ $inWords($grandPaidNow) }}</span></p>
                <p class="italic text-[9px] text-gray-400 mt-0.5">આ રસીદ કમ્પ્યુટર દ્વારા જનરેટ થયેલ છે. તેના પર સહી જરૂરી નથી.</p>
            </div>
        </div>
    </div>
</div>
@endsection
