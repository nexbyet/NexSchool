@extends('layouts.app')
@section('title', 'પરિણામ પ્રિન્ટ')
@section('content')
@php
    $r = ($report && !empty($report['rows'])) ? $report['rows'][0] : null;
    $semText = $semester === 'both' ? 'બંને (વાર્ષિક)' : ('સત્ર ' . $semester);
    $semTextEn = $semester === 'both' ? 'Annual (Both)' : ('Semester ' . $semester);
    $lang = request('lang', 'gu');
@endphp
<div class="p-4 md:p-6">
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-teal-500 to-cyan-600 p-6 mb-6 no-print">
        <div class="relative z-10">
            <h1 class="text-2xl font-bold text-white">પરિણામ પ્રિન્ટ (Admin)</h1>
            <p class="text-teal-100 mt-1 text-sm">Departed/transferred students na result print karva mate. Year, dhoran, varg, student select karo.</p>
        </div>
        <div class="absolute top-0 right-0 w-40 h-40 bg-white/5 rounded-full -translate-y-1/2 translate-x-1/4"></div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 mb-6 no-print">
        <form method="GET" action="{{ route('exams.result-print.index') }}" class="grid grid-cols-1 md:grid-cols-6 gap-4">
            <input type="hidden" name="lang" value="{{ $lang }}">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">શૈક્ષણિક વર્ષ</label>
                <select name="academic_year_id" required class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm">
                    @foreach ($academicYears as $y)
                        <option value="{{ $y->id }}" {{ request('academic_year_id') == $y->id ? 'selected' : '' }}>{{ $y->year }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ધોરણ</label>
                <select name="standard_id" required class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm" onchange="this.form.submit()">
                    <option value="">ધોરણ પસંદ કરો</option>
                    @foreach ($standards as $std)
                        <option value="{{ $std->id }}" {{ request('standard_id') == $std->id ? 'selected' : '' }}>{{ $std->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">વર્ગ</label>
                <select name="school_class_id" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm" onchange="this.form.submit()">
                    <option value="">—</option>
                    @if(request('standard_id'))
                        @foreach (\App\Models\SchoolClass::where('standard_id', request('standard_id'))->orderBy('name')->get() as $cls)
                            <option value="{{ $cls->id }}" {{ request('school_class_id') == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                        @endforeach
                    @endif
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">વિદ્યાર્થી</label>
                <select name="student_id" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm">
                    <option value="">વિદ્યાર્થી પસંદ કરો</option>
                    @foreach ($students as $st)
                        <option value="{{ $st->id }}" {{ request('student_id') == $st->id ? 'selected' : '' }}>{{ $st->full_name_gu ?: $st->full_name_en }} (GR: {{ $st->gr_number }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">સત્ર</label>
                <select name="semester" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm">
                    <option value="both" {{ $semester === 'both' ? 'selected' : '' }}>બંને (વાર્ષિક)</option>
                    <option value="1" {{ $semester === '1' ? 'selected' : '' }}>સત્ર 1</option>
                    <option value="2" {{ $semester === '2' ? 'selected' : '' }}>સત્ર 2</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="w-full px-4 py-2.5 bg-teal-600 text-white text-sm font-medium rounded-lg hover:bg-teal-700 transition">જુઓ</button>
            </div>
        </form>
        <div class="mt-3 flex items-center gap-3">
            <label class="text-sm font-medium text-gray-700">ભાષા / Language:</label>
            <a href="{{ request()->fullUrlWithQuery(['lang' => 'gu']) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $lang === 'gu' ? 'bg-teal-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }} transition">ગુજરાતી</a>
            <a href="{{ request()->fullUrlWithQuery(['lang' => 'en']) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $lang === 'en' ? 'bg-teal-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }} transition">English</a>
        </div
    </div>

    @if ($report && $student)
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <div class="flex justify-end mb-4 no-print">
                <button onclick="window.print()" class="px-5 py-2 text-sm font-medium text-white bg-violet-600 hover:bg-violet-700 rounded-lg transition flex items-center gap-2">
                    <i class="lni lni-printer text-sm"></i> પ્રિન્ટ
                </button>
            </div>

            {{-- School header --}}
            <div class="text-center mb-4 border-b border-gray-200 pb-4">
                @if($school && $school->logo)
                    <img src="{{ asset('storage/' . $school->logo) }}" alt="Logo" class="h-16 mx-auto mb-2">
                @endif
                <h1 class="text-xl font-bold text-gray-900">{{ $school->school_name_gu ?? 'શાળા' }}</h1>
                <p class="text-xs text-gray-500">{{ $school->address ?? '' }}</p>
                <h2 class="text-base font-bold mt-2 text-teal-700">
                    @if($lang === 'en') Result (Mark Sheet) — {{ $academicYears->firstWhere('id', request('academic_year_id'))->year ?? '' }}
                    @else પરિણામ — {{ $academicYears->firstWhere('id', request('academic_year_id'))->year ?? '' }}
                    @endif
                </h2>
            </div>

            {{-- Student details --}}
            <div class="grid grid-cols-2 gap-3 mb-4 text-sm">
                <div><span class="font-semibold text-gray-600">{{ $lang === 'en' ? 'Name' : 'નામ' }}:</span> <strong>{{ $lang === 'en' ? ($student->full_name_en ?: $student->full_name_gu) : ($student->full_name_gu ?: $student->full_name_en) }}</strong></div>
                <div><span class="font-semibold text-gray-600">GR:</span> <strong>{{ $student->gr_number }}</strong></div>
                <div><span class="font-semibold text-gray-600">{{ $lang === 'en' ? 'DOB' : 'જન્મ તારીખ' }}:</span> <strong>{{ $student->date_of_birth ? \Carbon\Carbon::parse($student->date_of_birth)->format('d/m/Y') : '—' }}</strong></div>
                <div><span class="font-semibold text-gray-600">{{ $lang === 'en' ? 'Std-Class' : 'ધોરણ-વર્ગ' }}:</span> <strong>{{ $stdName }}-{{ $clsName }}</strong></div>
                <div><span class="font-semibold text-gray-600">{{ $lang === 'en' ? 'Semester' : 'સત્ર' }}:</span> <strong>{{ $semText }}</strong></div>
            </div>

            {{-- Subject-wise table with heads --}}
            <div class="overflow-x-auto">
                <table class="w-full text-sm border border-gray-200 rounded-lg">
                    <thead class="bg-teal-50">
                        <tr>
                            <th class="px-3 py-2 text-left border-b border-gray-200">#</th>
                            <th class="px-3 py-2 text-left border-b border-gray-200">{{ $lang === 'en' ? 'Subject' : 'વિષય' }}</th>
                            @foreach ($report['head_cols'] as $hc)
                                @php
                                    // Only show heads for subjects that exist
                                @endphp
                            @endforeach
                            @php
                                // Group heads by subject for header
                                $subjectHeads = [];
                                foreach ($report['head_cols'] as $hci => $hc) {
                                    $subjectHeads[$hc['subject_id']][] = ['idx' => $hci, 'name' => $hc['head_name'], 'sem' => $hc['semester'], 'converted' => $hc['converted']];
                                }
                            @endphp
                            {{-- Show unique heads across all subjects --}}
                            @php
                                $allHeads = [];
                                $headKeys = [];
                                foreach ($report['head_cols'] as $hc) {
                                    $key = $hc['head_name'] . '_S' . $hc['semester'];
                                    if (!isset($headKeys[$key])) {
                                        $headKeys[$key] = true;
                                        $allHeads[] = $hc;
                                    }
                                }
                            @endphp
                            @foreach ($allHeads as $hc)
                                <th class="px-3 py-2 text-center border-b border-gray-200">{{ $hc['head_name'] }} (S{{ $hc['semester'] }})</th>
                            @endforeach
                            <th class="px-3 py-2 text-center border-b border-gray-200">{{ $lang === 'en' ? 'Total' : 'કુલ' }}</th>
                            <th class="px-3 py-2 text-center border-b border-gray-200">{{ $lang === 'en' ? 'Grade' : 'ગ્રેડ' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['subjects'] as $i => $sub)
                            @php
                                $s = (isset($r['subs'][$i]) && $r['subs'][$i]) ? $r['subs'][$i] : null;
                                // find head indices for this subject
                                $subHeadIndices = [];
                                foreach ($report['head_cols'] as $hci => $hc) {
                                    if ($hc['subject_id'] == $sub['id']) $subHeadIndices[] = $hci;
                                }
                                // map head key to index
                                $headByKey = [];
                                foreach ($subHeadIndices as $hci) {
                                    $hc = $report['head_cols'][$hci];
                                    $key = $hc['head_name'] . '_S' . $hc['semester'];
                                    $headByKey[$key] = $hci;
                                }
                            @endphp
                            <tr class="border-b border-gray-100">
                                <td class="px-3 py-2">{{ $i + 1 }}</td>
                                <td class="px-3 py-2 font-medium">{{ $lang === 'en' ? ($sub['name'] ?? $sub['name']) : $sub['name'] }}</td>
                                @foreach ($allHeads as $hc)
                                    @php
                                        $key = $hc['head_name'] . '_S' . $hc['semester'];
                                        $hci = $headByKey[$key] ?? null;
                                        $v = ($hci !== null) ? ($r['cells'][$hci] ?? null) : null;
                                    @endphp
                                    <td class="px-3 py-2 text-center">{{ $v === null ? '—' : number_format($v, 0) }}</td>
                                @endforeach
                                <td class="px-3 py-2 text-center font-bold">{{ $s ? number_format($s['obtained'], 0) : '—' }}</td>
                                <td class="px-3 py-2 text-center font-bold">{{ $s['grade'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                        <tr class="bg-teal-50 font-bold">
                            <td colspan="2" class="px-3 py-2 text-right">{{ $lang === 'en' ? 'Total' : 'કુલ' }}</td>
                            @foreach ($allHeads as $hc)
                                <td class="px-3 py-2 text-center">—</td>
                            @endforeach
                            <td class="px-3 py-2 text-center">{{ $r['has_any'] ? number_format($r['obtained'], 0) : '—' }}</td>
                            <td class="px-3 py-2 text-center">{{ $r['grade'] ?? '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-4 grid grid-cols-3 gap-3 text-sm">
                <div class="bg-gray-50 rounded-lg p-3 text-center">
                    <div class="text-xs text-gray-500">{{ $lang === 'en' ? 'Percentage' : 'ટકા' }}</div>
                    <div class="font-bold text-lg">{{ $r['percent'] === null ? '—' : number_format($r['percent'], 2) . '%' }}</div>
                </div>
                <div class="bg-gray-50 rounded-lg p-3 text-center">
                    <div class="text-xs text-gray-500">{{ $lang === 'en' ? 'Grade' : 'ગ્રેડ' }}</div>
                    <div class="font-bold text-lg">{{ $r['grade'] ?? '—' }}</div>
                </div>
                <div class="bg-gray-50 rounded-lg p-3 text-center">
                    <div class="text-xs text-gray-500">{{ $lang === 'en' ? 'Result' : 'પરિણામ' }}</div>
                    <div class="font-bold text-lg {{ $r['pass'] ? 'text-emerald-700' : ($r['has_all'] ? 'text-red-600' : 'text-gray-400') }}">
                        @if (!$r['has_all']) {{ $lang === 'en' ? 'Pending' : 'બાકી' }} @elseif ($r['pass']) {{ $lang === 'en' ? 'Pass' : 'પાસ' }} @else {{ $lang === 'en' ? 'Fail' : 'નાપાસ' }} @endif
                    </div>
                </div>
            </div>

            <p class="text-[10px] text-gray-400 mt-4 text-center">{{ \App\Models\Setting::getValue('result_footer_note', 'આ પરિણામ કમ્પ્યુટર દ્વારા જનરેટ થયેલ છે.') }}</p>
        @endif
    </div>
</div>
@endsection