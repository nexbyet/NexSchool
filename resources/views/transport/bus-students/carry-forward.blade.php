@extends('layouts.app')
@section('title', 'બસ ફી — વર્ષ કેરી ફોરવર્ડ')
@section('content')
<div class="p-4 md:p-6">
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-500 to-violet-600 p-6 mb-6">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-white">વર્ષ કેરી ફોરવર્ડ</h1>
                <p class="text-indigo-100 mt-1 text-sm">જૂના વર્ષની ફી અને બાકી રકમ નવા વર્ષમાં લઈ જાઓ</p>
            </div>
            <a href="{{ route('transport.bus-students.fee-collection') }}" class="px-3 py-2 bg-white/20 hover:bg-white/30 text-white text-sm font-medium rounded-lg transition flex items-center gap-1">
                <i class="lni lni-arrow-left text-sm"></i> ફી વસૂલાત
            </a>
        </div>
        <div class="absolute top-0 right-0 w-40 h-40 bg-white/5 rounded-full -translate-y-1/2 translate-x-1/4"></div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 p-4 mb-5 shadow-sm">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">જૂનું વર્ષ (ફી લેવાનું)</label>
                <select id="from-year" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm bg-white">
                    @foreach($academicYears as $y)
                    <option value="{{ $y->id }}">{{ $y->year }}{{ $y->is_active ? ' (ચાલુ)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">નવું વર્ષ (ફી ઉમેરવાનું)</label>
                <select id="to-year" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm bg-white">
                    @foreach($academicYears as $y)
                    <option value="{{ $y->id }}">{{ $y->year }}{{ $y->is_active ? ' (ચાલુ)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">રૂટ</label>
                <select id="cf-route" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm bg-white">
                    <option value="">બધા રૂટ</option>
                    @foreach($routes as $r)
                    <option value="{{ $r->id }}">{{ $r->route_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button onclick="preview()" class="w-full px-4 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition flex items-center justify-center gap-2">
                    <i class="lni lni-search-1 text-sm"></i> પ્રિવ્યૂ જુઓ
                </button>
            </div>
        </div>
        <p class="text-xs text-gray-500 mt-3">
            નોંધ: નવા વર્ષમાં જૂની ફી (સત્ર 1 + સત્ર 2) કોપી થશે અને જૂની બાકી રકમ "કેરી ફોરવર્ડ" તરીકે ઉમેરાશે.
        </p>
    </div>

    <div id="preview-section" class="hidden">
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-b border-gray-200 bg-gray-50">
                <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
                    <input type="checkbox" id="check-all" onchange="toggleAll(this.checked)" class="rounded border-gray-300">
                    બધા પસંદ કરો
                </label>
                <div class="flex items-center gap-3">
                    <span id="preview-count" class="text-sm text-gray-500"></span>
                    <button onclick="apply()" id="apply-btn" class="px-4 py-2 bg-emerald-600 text-white text-sm font-medium rounded-lg hover:bg-emerald-700 transition flex items-center gap-1">
                        <i class="lni lni-check-circle-1 text-sm"></i> કેરી ફોરવર્ડ કરો
                    </button>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-3 text-center w-10"></th>
                            <th class="px-3 py-3 text-left font-semibold text-gray-600 text-xs uppercase">નામ</th>
                            <th class="px-3 py-3 text-left font-semibold text-gray-600 text-xs uppercase">ધોરણ</th>
                            <th class="px-3 py-3 text-left font-semibold text-gray-600 text-xs uppercase">રૂટ</th>
                            <th class="px-3 py-3 text-center font-semibold text-gray-600 text-xs uppercase">જૂની ફી</th>
                            <th class="px-3 py-3 text-center font-semibold text-gray-600 text-xs uppercase">ચૂકવેલ</th>
                            <th class="px-3 py-3 text-center font-semibold text-gray-600 text-xs uppercase">કેરી ફોરવર્ડ</th>
                            <th class="px-3 py-3 text-center font-semibold text-gray-600 text-xs uppercase">સ્થિતિ</th>
                        </tr>
                    </thead>
                    <tbody id="preview-tbody" class="divide-y divide-gray-100"></tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="empty-preview" class="hidden text-center py-16 bg-white rounded-xl border border-gray-200">
        <div class="w-16 h-16 mx-auto mb-4 bg-indigo-50 rounded-2xl flex items-center justify-center">
            <i class="lni lni-reload text-3xl text-indigo-400"></i>
        </div>
        <p class="text-gray-500 font-medium" id="empty-preview-text">પ્રિવ્યૂ જોવા માટે વર્ષ પસંદ કરી ઉપરનું બટન દબાવો</p>
    </div>
</div>

@push('scripts')
<script>
let previewStudents = [];

function money(n) {
    return '₹' + Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 });
}

function preview() {
    const from = document.getElementById('from-year').value;
    const to = document.getElementById('to-year').value;
    const route = document.getElementById('cf-route').value;

    if (from === to) {
        NexSchool.alert.warning('જૂનું અને નવું વર્ષ એક જ ન હોવું જોઈએ.');
        return;
    }

    fetch('{{ route("transport.bus-students.fee-collection.carry-forward.preview") }}', {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json' },
        body: JSON.stringify({ from_year_id: from, to_year_id: to, route_id: route || null }),
    })
    .then(res => { if (!res.ok) return res.json().then(e => { throw e; }); return res.json(); })
    .then(res => {
        previewStudents = (res.students || []).filter(s => s.has_from_fee);
        const section = document.getElementById('preview-section');
        const empty = document.getElementById('empty-preview');

        if (!previewStudents.length) {
            section.classList.add('hidden');
            empty.classList.remove('hidden');
            document.getElementById('empty-preview-text').textContent = 'જૂના વર્ષમાં કોઈ વિદ્યાર્થીની ફી મળી નથી. પહેલા જૂના વર્ષની ફી સેવ કરો.';
            return;
        }

        empty.classList.add('hidden');
        section.classList.remove('hidden');
        document.getElementById('check-all').checked = true;
        document.getElementById('preview-count').textContent = previewStudents.length + ' વિદ્યાર્થી';

        document.getElementById('preview-tbody').innerHTML = previewStudents.map((s, i) => `
            <tr class="hover:bg-gray-50 transition">
                <td class="px-3 py-3 text-center">
                    <input type="checkbox" class="cf-check rounded border-gray-300" data-index="${i}" checked>
                </td>
                <td class="px-3 py-3 font-medium text-gray-800">${s.name}</td>
                <td class="px-3 py-3 text-gray-600">${s.standard || '—'}</td>
                <td class="px-3 py-3 text-gray-600">${s.route || '—'}</td>
                <td class="px-3 py-3 text-center font-mono text-gray-700">${money(s.from_total)}</td>
                <td class="px-3 py-3 text-center font-mono text-emerald-700">${money(s.from_paid)}</td>
                <td class="px-3 py-3 text-center font-mono ${s.from_due > 0 ? 'text-amber-700 font-bold' : 'text-gray-400'}">${s.from_due > 0 ? money(s.from_due) : '—'}</td>
                <td class="px-3 py-3 text-center">
                    ${s.already_added
                        ? '<span class="inline-flex px-2 py-0.5 rounded-full text-xs bg-amber-100 text-amber-700">અપડેટ થશે</span>'
                        : '<span class="inline-flex px-2 py-0.5 rounded-full text-xs bg-emerald-100 text-emerald-700">નવું ઉમેરાશે</span>'}
                </td>
            </tr>
        `).join('');
    })
    .catch(err => {
        if (err.errors) NexSchool.alert.danger(Object.values(err.errors).flat().join('<br>'));
        else NexSchool.alert.danger(err.message || 'સર્વર ભૂલ');
    });
}

function toggleAll(checked) {
    document.querySelectorAll('.cf-check').forEach(cb => cb.checked = checked);
}

function apply() {
    const from = document.getElementById('from-year').value;
    const to = document.getElementById('to-year').value;
    const ids = [];

    document.querySelectorAll('.cf-check').forEach(cb => {
        if (cb.checked) {
            ids.push(previewStudents[parseInt(cb.dataset.index)].id);
        }
    });

    if (!ids.length) {
        NexSchool.alert.warning('કૃપા કરી ઓછામાં ઓછો એક વિદ્યાર્થી પસંદ કરો.');
        return;
    }

    const btn = document.getElementById('apply-btn');
    btn.disabled = true;
    btn.innerHTML = 'પ્રોસેસ થાય છે...';

    fetch('{{ route("transport.bus-students.fee-collection.carry-forward.apply") }}', {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json' },
        body: JSON.stringify({ from_year_id: from, to_year_id: to, student_ids: ids }),
    })
    .then(res => { if (!res.ok) return res.json().then(e => { throw e; }); return res.json(); })
    .then(res => {
        if (res.success) {
            NexSchool.alert.success(res.message);
            preview();
        } else {
            NexSchool.alert.danger(res.message || 'ભૂલ');
        }
    })
    .catch(err => {
        if (err.errors) NexSchool.alert.danger(Object.values(err.errors).flat().join('<br>'));
        else NexSchool.alert.danger(err.message || 'સર્વર ભૂલ');
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="lni lni-check-circle-1 text-sm"></i> કેરી ફોરવર્ડ કરો';
    });
}
</script>
@endpush
@endsection
