@extends('layouts.app')
@section('title', 'બસ ફી વસૂલાત રિપોર્ટ')
@section('content')
<div class="p-4 md:p-6">
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-sky-500 to-blue-600 p-6 mb-6">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-white">બસ ફી વસૂલાત રિપોર્ટ</h1>
                <p class="text-sky-100 mt-1 text-sm">વર્ષ / રૂટ / તારીખ મુજબ વસૂલાતની વિગત</p>
            </div>
            <a href="{{ route('transport.bus-students.fee-collection.report.print', request()->all()) }}" target="_blank" class="px-3 py-2 bg-white/20 hover:bg-white/30 text-white text-sm font-medium rounded-lg transition flex items-center gap-1">
                <i class="lni lni-printer text-sm"></i> પ્રિન્ટ
            </a>
        </div>
        <div class="absolute top-0 right-0 w-40 h-40 bg-white/5 rounded-full -translate-y-1/2 translate-x-1/4"></div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 p-4 mb-5 shadow-sm">
        <form method="GET" action="{{ route('transport.bus-students.fee-collection.report') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">શૈક્ષણિક વર્ષ</label>
                <select name="academic_year_id" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm bg-white">
                    @foreach($academicYears as $y)
                    <option value="{{ $y->id }}" {{ (int) $yearId === (int) $y->id ? 'selected' : '' }}>{{ $y->year }}{{ $y->is_active ? ' (ચાલુ)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">રૂટ</label>
                <select name="route_id" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm bg-white">
                    <option value="">બધા રૂટ</option>
                    @foreach($routes as $r)
                    <option value="{{ $r->id }}" {{ request('route_id') == $r->id ? 'selected' : '' }}>{{ $r->route_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">તારીખ થી</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">તારીખ સુધી</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2.5 bg-sky-600 text-white text-sm font-medium rounded-lg hover:bg-sky-700 transition flex items-center justify-center gap-2">
                    <i class="lni lni-search-1 text-sm"></i> રિપોર્ટ જુઓ
                </button>
            </div>
        </form>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 mb-5">
        <div class="bg-white rounded-xl border border-gray-200 p-3 text-center shadow-sm">
            <div class="text-xs text-gray-500">કુલ વસૂલાત</div>
            <div class="font-bold text-lg text-gray-800">₹{{ number_format($totals['grand'], 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-3 text-center shadow-sm">
            <div class="text-xs text-gray-500">રસીદો</div>
            <div class="font-bold text-lg text-gray-800">{{ $totals['count'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-3 text-center shadow-sm">
            <div class="text-xs text-gray-500">રોકડા</div>
            <div class="font-bold text-base text-emerald-700">₹{{ number_format($totals['cash'], 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-3 text-center shadow-sm">
            <div class="text-xs text-gray-500">બેંક</div>
            <div class="font-bold text-base text-blue-700">₹{{ number_format($totals['bank'], 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-3 text-center shadow-sm">
            <div class="text-xs text-gray-500">ચેક</div>
            <div class="font-bold text-base text-violet-700">₹{{ number_format($totals['cheque'], 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-3 text-center shadow-sm">
            <div class="text-xs text-gray-500">ઓનલાઇન</div>
            <div class="font-bold text-base text-amber-700">₹{{ number_format($totals['online'], 2) }}</div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600 text-xs uppercase">ક્રમ</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600 text-xs uppercase">રસીદ નં</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600 text-xs uppercase">તારીખ</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600 text-xs uppercase">વિદ્યાર્થી</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600 text-xs uppercase">ધોરણ</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600 text-xs uppercase">રૂટ</th>
                        <th class="px-4 py-3 text-center font-semibold text-gray-600 text-xs uppercase">ફી વિભાગ</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600 text-xs uppercase">પદ્ધતિ</th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-600 text-xs uppercase">રકમ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($payments as $i => $p)
                    @php
                        $methodLabels = ['cash' => 'રોકડા', 'bank' => 'બેંક', 'cheque' => 'ચેક', 'online' => 'ઓનલાઇન'];
                    @endphp
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-4 py-3 text-gray-500">{{ $i + 1 }}</td>
                        <td class="px-4 py-3 font-mono text-gray-700">{{ $p->receipt_number ?: '—' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $p->payment_date ? $p->payment_date->format('d/m/Y') : '' }}</td>
                        <td class="px-4 py-3 font-medium text-gray-800">{{ $p->student->full_name_gu ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $p->student->standard_label ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $p->student->route->route_name ?? '—' }}</td>
                        <td class="px-4 py-3 text-center">{{ $p->component_label }}</td>
                        <td class="px-4 py-3">{{ $methodLabels[$p->payment_method] ?? $p->payment_method }}</td>
                        <td class="px-4 py-3 text-right font-mono font-semibold text-emerald-700">₹{{ number_format($p->amount, 2) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="px-4 py-12 text-center text-gray-400">કોઈ વસૂલાત મળી નથી</td></tr>
                    @endforelse
                </tbody>
                @if($payments->count())
                <tfoot class="bg-gray-50 border-t-2 border-gray-200">
                    <tr>
                        <td colspan="8" class="px-4 py-3 text-right font-bold text-gray-700">કુલ વસૂલાત:</td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-emerald-700">₹{{ number_format($totals['grand'], 2) }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
