@extends('layouts.app')
@section('title', 'બસ ફી વસૂલાત')
@section('content')
<div class="p-4 md:p-6">
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-600 p-6 mb-6">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-white">બસ ફી વસૂલાત</h1>
                <p class="text-emerald-100 mt-1 text-sm">બીજી શાળાના બસ વિદ્યાર્થીઓની વર્ષ મુજબ ફી વસૂલાત</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('transport.bus-students.fee-collection.report', ['academic_year_id' => $yearId]) }}" class="px-3 py-2 bg-white/20 hover:bg-white/30 text-white text-sm font-medium rounded-lg transition flex items-center gap-1">
                    <i class="lni lni-bar-chart-4 text-sm"></i> વસૂલાત રિપોર્ટ
                </a>
                <a href="{{ route('transport.bus-students.due-list', ['academic_year_id' => $yearId]) }}" class="px-3 py-2 bg-white/20 hover:bg-white/30 text-white text-sm font-medium rounded-lg transition flex items-center gap-1">
                    <i class="lni lni-clipboard text-sm"></i> બાકી યાદી
                </a>
                <a href="{{ route('transport.bus-students.fee-collection.carry-forward') }}" class="px-3 py-2 bg-white/20 hover:bg-white/30 text-white text-sm font-medium rounded-lg transition flex items-center gap-1">
                    <i class="lni lni-reload text-sm"></i> વર્ષ કેરી ફોરવર્ડ
                </a>
            </div>
        </div>
        <div class="absolute top-0 right-0 w-40 h-40 bg-white/5 rounded-full -translate-y-1/2 translate-x-1/4"></div>
        <div class="absolute bottom-0 left-1/4 w-24 h-24 bg-white/5 rounded-full translate-y-1/2"></div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 p-4 mb-5 shadow-sm">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">શૈક્ષણિક વર્ષ</label>
                <select id="year-select" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none bg-white" onchange="loadStudents()">
                    @foreach($academicYears as $y)
                        <option value="{{ $y->id }}" {{ (int) $yearId === (int) $y->id ? 'selected' : '' }}>{{ $y->year }}{{ $y->is_active ? ' (ચાલુ)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">રૂટ</label>
                <select id="route-select" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none bg-white" onchange="loadStudents()">
                    <option value="">બધા રૂટ</option>
                    @foreach($routes as $r)
                    <option value="{{ $r->id }}">{{ $r->route_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">શોધો</label>
                <input type="text" id="search-input" placeholder="નામ અથવા મોબાઇલ" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
            <div class="flex items-end">
                <button onclick="loadStudents()" class="w-full px-4 py-2.5 bg-emerald-600 text-white text-sm font-medium rounded-lg hover:bg-emerald-700 transition flex items-center justify-center gap-2">
                    <i class="lni lni-search-1 text-sm"></i> વિદ્યાર્થીઓ શોધો
                </button>
            </div>
        </div>
    </div>

    <div id="totals-section" class="hidden grid grid-cols-3 gap-3 mb-4">
        <div class="bg-white rounded-xl border border-gray-200 p-3 text-center shadow-sm">
            <div class="text-xs text-gray-500">કુલ ફી</div>
            <div class="font-bold text-lg text-gray-800" id="tot-total">₹0</div>
        </div>
        <div class="bg-emerald-50 rounded-xl border border-emerald-200 p-3 text-center shadow-sm">
            <div class="text-xs text-emerald-600">ચૂકવેલ</div>
            <div class="font-bold text-lg text-emerald-700" id="tot-paid">₹0</div>
        </div>
        <div class="bg-red-50 rounded-xl border border-red-200 p-3 text-center shadow-sm">
            <div class="text-xs text-red-600">બાકી</div>
            <div class="font-bold text-lg text-red-700" id="tot-due">₹0</div>
        </div>
    </div>

    <div id="results-section" class="space-y-4"></div>

    <div id="empty-section" class="text-center py-16 bg-white rounded-xl border border-gray-200">
        <div class="w-16 h-16 mx-auto mb-4 bg-gradient-to-br from-emerald-50 to-teal-50 rounded-2xl flex items-center justify-center shadow-sm">
            <i class="lni lni-wallet-1 text-3xl text-emerald-400"></i>
        </div>
        <p class="text-gray-500 font-medium">વિદ્યાર્થીઓ લોડ થઈ રહ્યા છે...</p>
    </div>
</div>

{{-- Payment Modal --}}
<div id="payment-modal" class="fixed inset-0 z-[9998] flex items-center justify-center bg-black/40 backdrop-blur-sm p-4 hidden" style="opacity:0;transition:opacity 0.2s">
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-gray-200 pb-3 mb-4">
            <div>
                <h3 class="text-lg font-semibold text-gray-900" id="pay-student-name"></h3>
                <p class="text-xs text-gray-500" id="pay-student-info"></p>
            </div>
            <button type="button" onclick="closePayModal()" class="p-1.5 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded-lg transition"><i class="lni lni-xmark text-xl"></i></button>
        </div>
        <div class="grid grid-cols-4 gap-2 mb-4 p-3 bg-gray-50 rounded-xl text-center text-xs">
            <div><span class="block text-gray-500">સત્ર 1</span><span class="block font-bold text-gray-800 text-sm" id="pay-sem1">₹0</span></div>
            <div><span class="block text-gray-500">સત્ર 2</span><span class="block font-bold text-gray-800 text-sm" id="pay-sem2">₹0</span></div>
            <div><span class="block text-gray-500">કેરી ફોરવર્ડ</span><span class="block font-bold text-amber-700 text-sm" id="pay-cf">₹0</span></div>
            <div><span class="block text-gray-500">કુલ બાકી</span><span class="block font-bold text-red-700 text-sm" id="pay-due">₹0</span></div>
        </div>
        <form id="payment-form">
            <input type="hidden" id="pay-student-id" name="bus_only_student_id">
            <input type="hidden" id="pay-year-id" name="academic_year_id">
            <div class="space-y-4">
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-sm font-medium text-gray-700">ફી વિભાગ પ્રમાણે રકમ (₹)</label>
                        <button type="button" onclick="fillAllDue()" class="text-xs font-medium text-emerald-600 hover:text-emerald-700 flex items-center gap-1"><i class="lni lni-check-double text-xs"></i> બધું ભરો</button>
                    </div>
                    <div class="rounded-xl border border-gray-200 divide-y divide-gray-100 bg-white">
                        <div class="flex items-center gap-3 px-3 py-2.5">
                            <div class="flex-1 min-w-0">
                                <div class="text-sm font-medium text-gray-800">સત્ર 1</div>
                                <div class="text-[11px] text-gray-500">બાકી <span id="due-sem1" class="font-medium text-gray-600">₹0</span></div>
                            </div>
                            <input type="number" id="pay-amount-sem1" name="amounts[sem1]" step="0.01" min="0" value="" placeholder="0" oninput="updatePayTotal()" class="w-32 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none text-right font-mono">
                        </div>
                        <div class="flex items-center gap-3 px-3 py-2.5">
                            <div class="flex-1 min-w-0">
                                <div class="text-sm font-medium text-gray-800">સત્ર 2</div>
                                <div class="text-[11px] text-gray-500">બાકી <span id="due-sem2" class="font-medium text-gray-600">₹0</span></div>
                            </div>
                            <input type="number" id="pay-amount-sem2" name="amounts[sem2]" step="0.01" min="0" value="" placeholder="0" oninput="updatePayTotal()" class="w-32 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none text-right font-mono">
                        </div>
                        <div class="flex items-center gap-3 px-3 py-2.5">
                            <div class="flex-1 min-w-0">
                                <div class="text-sm font-medium text-gray-800">કેરી ફોરવર્ડ</div>
                                <div class="text-[11px] text-gray-500">બાકી <span id="due-cf" class="font-medium text-gray-600">₹0</span></div>
                            </div>
                            <input type="number" id="pay-amount-cf" name="amounts[carry_forward]" step="0.01" min="0" value="" placeholder="0" oninput="updatePayTotal()" class="w-32 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none text-right font-mono">
                        </div>
                    </div>
                    <div class="flex items-center justify-between mt-2 rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-2">
                        <span class="text-sm font-medium text-emerald-800">કુલ ભરવાની રકમ</span>
                        <span class="text-base font-bold text-emerald-700 font-mono" id="pay-total">₹0</span>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">તારીખ</label>
                    <input type="text" id="pay-date" name="payment_date" required placeholder="dd/mm/yyyy" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none font-mono">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ચુકવણી પદ્ધતિ <span class="text-red-500">*</span></label>
                    <select id="pay-method" name="payment_method" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none bg-white">
                        <option value="cash">રોકડા</option>
                        <option value="bank">બેંક ટ્રાન્સફર</option>
                        <option value="cheque">ચેક</option>
                        <option value="online">ઓનલાઇન</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">સંદર્ભ નંબર</label>
                    <input type="text" id="pay-ref" name="reference_number" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">નોંધ</label>
                    <textarea id="pay-notes" name="notes" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none"></textarea>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" onclick="closePayModal()" class="px-4 py-2 text-sm font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition">રદ કરો</button>
                <button type="submit" id="pay-submit-btn" class="px-4 py-2 text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition flex items-center gap-1"><i class="lni lni-wallet-1 text-sm"></i> ફી ભરો</button>
            </div>
        </form>
    </div>
</div>

{{-- History Modal --}}
<div id="history-modal" class="fixed inset-0 z-[9998] flex items-start justify-center bg-black/40 backdrop-blur-sm p-4 hidden" style="opacity:0;transition:opacity 0.2s;overflow-y:auto">
    <div class="bg-white rounded-2xl shadow-2xl max-w-3xl w-full my-8">
        <div class="flex items-center justify-between px-6 py-4 bg-gradient-to-r from-emerald-500 to-teal-600 rounded-t-2xl">
            <h3 class="text-lg font-semibold text-white">ફી હિસ્ટ્રી — <span id="hist-name" class="font-bold"></span></h3>
            <button type="button" onclick="closeHistoryModal()" class="p-1.5 text-white/80 hover:text-white hover:bg-white/10 rounded-lg transition"><i class="lni lni-xmark text-xl"></i></button>
        </div>
        <div class="p-6">
            <div id="hist-summary" class="grid grid-cols-4 gap-3 mb-4 text-center text-sm"></div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-left">રસીદ નં</th>
                            <th class="px-3 py-2 text-left">તારીખ</th>
                            <th class="px-3 py-2 text-left">ફી વિભાગ</th>
                            <th class="px-3 py-2 text-right">રકમ</th>
                            <th class="px-3 py-2 text-left">પદ્ધતિ</th>
                            <th class="px-3 py-2 text-left">સંદર્ભ</th>
                            <th class="px-3 py-2 text-center">ક્રિયા</th>
                        </tr>
                    </thead>
                    <tbody id="hist-tbody" class="divide-y divide-gray-100"></tbody>
                </table>
            </div>
            <div class="mt-4 text-center">
                <button onclick="closeHistoryModal()" class="px-4 py-2 text-sm font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition">બંધ કરો</button>
            </div>
        </div>
    </div>
</div>

{{-- Edit Payment Modal --}}
<div id="edit-modal" class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/40 backdrop-blur-sm p-4 hidden" style="opacity:0;transition:opacity 0.2s">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-gray-200 pb-3 mb-4">
            <h3 class="text-lg font-semibold text-gray-900">ચુકવણી સુધારો</h3>
            <button type="button" onclick="closeEditModal()" class="p-1.5 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded-lg transition"><i class="lni lni-xmark text-xl"></i></button>
        </div>
        <form id="edit-form">
            <input type="hidden" id="edit-id">
            <div class="space-y-3">
                <div class="rounded-lg bg-gray-50 border border-gray-200 px-3 py-2 text-xs">
                    ફી વિભાગ: <span id="edit-component" class="font-semibold text-gray-800">—</span>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">રકમ (₹) <span class="text-red-500">*</span></label>
                    <input type="number" id="edit-amount" step="0.01" min="0.01" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">તારીખ <span class="text-red-500">*</span></label>
                    <input type="text" id="edit-date" required placeholder="dd/mm/yyyy" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none font-mono">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">પદ્ધતિ <span class="text-red-500">*</span></label>
                    <select id="edit-method" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none bg-white">
                        <option value="cash">રોકડા</option>
                        <option value="bank">બેંક ટ્રાન્સફર</option>
                        <option value="cheque">ચેક</option>
                        <option value="online">ઓનલાઇન</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">સંદર્ભ નંબર</label>
                    <input type="text" id="edit-ref" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">નોંધ</label>
                    <textarea id="edit-notes" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none"></textarea>
                </div>
            </div>
            <div class="mt-5 flex justify-end gap-3">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 text-sm font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition">રદ કરો</button>
                <button type="submit" id="edit-submit-btn" class="px-4 py-2 text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition">સુધારો</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
let currentStudents = [];
let currentPayments = [];
let historyStudentId = null;

function autoFormatDate(input) {
    let v = input.value.replace(/\D/g, '');
    if (v.length > 2) v = v.slice(0,2) + '/' + v.slice(2);
    if (v.length > 5) v = v.slice(0,5) + '/' + v.slice(5);
    if (v.length > 10) v = v.slice(0,10);
    input.value = v;
}
document.getElementById('pay-date').addEventListener('input', function() { autoFormatDate(this); });
document.getElementById('edit-date').addEventListener('input', function() { autoFormatDate(this); });

function money(n) {
    return '₹' + Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 });
}

function loadStudents() {
    const routeId = document.getElementById('route-select').value;
    const search = document.getElementById('search-input').value.trim();
    const yearId = document.getElementById('year-select').value;
    let url = '{{ route("transport.bus-students.fee-collection.data") }}?academic_year_id=' + encodeURIComponent(yearId);
    if (routeId) url += '&route_id=' + routeId;
    if (search) url += '&search=' + encodeURIComponent(search);

    fetch(url, { headers: { 'Accept': 'application/json' } })
    .then(res => res.json())
    .then(res => {
        const section = document.getElementById('results-section');
        const empty = document.getElementById('empty-section');
        const totals = document.getElementById('totals-section');

        currentStudents = res.students || [];

        if (!res.success || !currentStudents.length) {
            section.innerHTML = '';
            empty.classList.remove('hidden');
            empty.querySelector('p').textContent = 'કોઈ બસ વિદ્યાર્થી મળ્યા નથી';
            totals.classList.add('hidden');
            return;
        }

        empty.classList.add('hidden');
        totals.classList.remove('hidden');
        totals.classList.add('grid');
        document.getElementById('tot-total').textContent = money(res.totals.total);
        document.getElementById('tot-paid').textContent = money(res.totals.paid);
        document.getElementById('tot-due').textContent = money(res.totals.due);

        section.innerHTML = renderStudentCards(currentStudents);
    });
}

function renderStudentCards(students) {
    return `<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-3 text-left font-semibold text-gray-600 text-xs uppercase">ક્રમ</th>
                        <th class="px-3 py-3 text-left font-semibold text-gray-600 text-xs uppercase">નામ</th>
                        <th class="px-3 py-3 text-left font-semibold text-gray-600 text-xs uppercase">ધોરણ</th>
                        <th class="px-3 py-3 text-left font-semibold text-gray-600 text-xs uppercase">ગામ</th>
                        <th class="px-3 py-3 text-left font-semibold text-gray-600 text-xs uppercase">મોબાઇલ</th>
                        <th class="px-3 py-3 text-left font-semibold text-gray-600 text-xs uppercase">રૂટ</th>
                        <th class="px-3 py-3 text-center font-semibold text-gray-600 text-xs uppercase">સત્ર 1</th>
                        <th class="px-3 py-3 text-center font-semibold text-gray-600 text-xs uppercase">સત્ર 2</th>
                        <th class="px-3 py-3 text-center font-semibold text-gray-600 text-xs uppercase">કેરી ફોરવર્ડ</th>
                        <th class="px-3 py-3 text-center font-semibold text-gray-600 text-xs uppercase">કુલ ફી</th>
                        <th class="px-3 py-3 text-center font-semibold text-gray-600 text-xs uppercase">ચૂકવેલ</th>
                        <th class="px-3 py-3 text-center font-semibold text-gray-600 text-xs uppercase">બાકી</th>
                        <th class="px-3 py-3 text-center font-semibold text-gray-600 text-xs uppercase">ક્રિયા</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                ${students.map((s, i) => `
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-3 py-3 text-gray-500">${i+1}</td>
                        <td class="px-3 py-3 font-medium text-gray-800">${s.name}</td>
                        <td class="px-3 py-3 text-gray-600">${s.standard || '—'}</td>
                        <td class="px-3 py-3 text-gray-600">${s.gaam || '—'}</td>
                        <td class="px-3 py-3 font-mono text-gray-600">${s.mobile || '—'}</td>
                        <td class="px-3 py-3 text-gray-600">${s.route || '—'}</td>
                        <td class="px-3 py-3 text-center font-mono text-gray-700">${money(s.fee_sem1)}</td>
                        <td class="px-3 py-3 text-center font-mono text-gray-700">${money(s.fee_sem2)}</td>
                        <td class="px-3 py-3 text-center font-mono ${s.carry_forward > 0 ? 'text-amber-700 font-semibold' : 'text-gray-400'}">${s.carry_forward > 0 ? money(s.carry_forward) : '—'}</td>
                        <td class="px-3 py-3 text-center font-mono text-gray-700 font-semibold">${money(s.total)}</td>
                        <td class="px-3 py-3 text-center font-mono ${s.paid > 0 ? 'text-emerald-700 font-semibold' : 'text-gray-400'}">${money(s.paid)}</td>
                        <td class="px-3 py-3 text-center font-mono ${s.due > 0 ? 'text-red-700 font-bold' : 'text-emerald-600 font-semibold'}">${s.due > 0 ? money(s.due) : '—'}</td>
                        <td class="px-3 py-3 text-center">
                            <div class="flex items-center justify-center gap-1">
                                <button onclick="openPay(${i})" class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-lg transition" title="ફી ભરો"><i class="lni lni-wallet-1"></i></button>
                                <button onclick="showHistory(${i})" class="p-2 text-indigo-600 hover:bg-indigo-50 rounded-lg transition" title="હિસ્ટ્રી / સુધારો"><i class="lni lni-hourglass"></i></button>
                            </div>
                        </td>
                    </tr>
                `).join('')}
                </tbody>
            </table>
        </div>
    </div>`;
}

function openPay(index) {
    const s = currentStudents[index];
    document.getElementById('pay-student-id').value = s.id;
    document.getElementById('pay-year-id').value = document.getElementById('year-select').value;
    document.getElementById('pay-student-name').textContent = s.name;
    document.getElementById('pay-student-info').textContent = (s.standard ? s.standard + ' | ' : '') + (s.route || '') + (s.gaam ? ' | ' + s.gaam : '');
    document.getElementById('pay-sem1').textContent = money(s.fee_sem1);
    document.getElementById('pay-sem2').textContent = money(s.fee_sem2);
    document.getElementById('pay-cf').textContent = money(s.carry_forward);
    document.getElementById('pay-due').textContent = money(s.due);

    document.getElementById('due-sem1').textContent = money(s.due_sem1);
    document.getElementById('due-sem2').textContent = money(s.due_sem2);
    document.getElementById('due-cf').textContent = money(s.due_cf);

    document.getElementById('payment-form').reset();
    document.getElementById('pay-amount-sem1').value = s.due_sem1 > 0 ? s.due_sem1 : '';
    document.getElementById('pay-amount-sem2').value = s.due_sem2 > 0 ? s.due_sem2 : '';
    document.getElementById('pay-amount-cf').value = s.due_cf > 0 ? s.due_cf : '';
    document.getElementById('pay-date').value = '{{ now()->format("d/m/Y") }}';
    updatePayTotal();

    const m = document.getElementById('payment-modal');
    m.classList.remove('hidden');
    requestAnimationFrame(() => m.style.opacity = '1');
}

function fillAllDue() {
    document.getElementById('pay-amount-sem1').value = Number(document.getElementById('due-sem1').textContent.replace(/[^\d.]/g, '')) || '';
    document.getElementById('pay-amount-sem2').value = Number(document.getElementById('due-sem2').textContent.replace(/[^\d.]/g, '')) || '';
    document.getElementById('pay-amount-cf').value = Number(document.getElementById('due-cf').textContent.replace(/[^\d.]/g, '')) || '';
    updatePayTotal();
}

function updatePayTotal() {
    const sem1 = Number(document.getElementById('pay-amount-sem1').value || 0);
    const sem2 = Number(document.getElementById('pay-amount-sem2').value || 0);
    const cf = Number(document.getElementById('pay-amount-cf').value || 0);
    document.getElementById('pay-total').textContent = money(sem1 + sem2 + cf);
}

function closePayModal() {
    const m = document.getElementById('payment-modal');
    m.style.opacity = '0';
    setTimeout(() => m.classList.add('hidden'), 200);
}

document.getElementById('payment-form').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('pay-submit-btn');
    const total = Number(document.getElementById('pay-amount-sem1').value || 0)
        + Number(document.getElementById('pay-amount-sem2').value || 0)
        + Number(document.getElementById('pay-amount-cf').value || 0);
    if (total <= 0) {
        NexSchool.alert.danger('ઓછામાં ઓછી ₹1 રકમ ભરો.');
        return;
    }

    btn.disabled = true;
    btn.innerHTML = 'સેવ થાય છે...';
    const data = new FormData(this);
    const studentId = document.getElementById('pay-student-id').value;

    fetch('{{ route("transport.bus-students.fee-collection.pay") }}', {
        method: 'POST', body: data,
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
    })
    .then(res => { if (!res.ok) return res.json().then(e => { throw e; }); return res.json(); })
    .then(res => {
        if (res.success) {
            NexSchool.alert.success(res.message);
            const ids = (res.payment_ids && res.payment_ids.length ? res.payment_ids : [res.payment_id]).join(',');
            window.open('{{ route("transport.bus-students.fee-collection.receipt") }}?payment_ids=' + ids + '&student_id=' + studentId, '_blank');
            closePayModal();
            setTimeout(() => loadStudents(), 400);
        } else {
            NexSchool.alert.danger(res.message || 'ભૂલ');
        }
    })
    .catch(err => {
        if (err.errors) NexSchool.alert.danger(Object.values(err.errors).flat().join('<br>'));
        else NexSchool.alert.danger(err.message || 'સર્વર ભૂલ');
    })
    .finally(() => { btn.disabled = false; btn.innerHTML = '<i class="lni lni-wallet-1 text-sm"></i> ફી ભરો'; });
});

function showHistory(index) {
    const s = currentStudents[index];
    historyStudentId = s.id;
    document.getElementById('hist-name').textContent = s.name;
    document.getElementById('hist-tbody').innerHTML = '<tr><td colspan="7" class="px-3 py-8 text-center text-gray-400">લોડ થાય છે...</td></tr>';

    const m = document.getElementById('history-modal');
    m.classList.remove('hidden');
    requestAnimationFrame(() => m.style.opacity = '1');

    fetch('{{ route("transport.bus-students.fee-collection.history") }}', {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json' },
        body: JSON.stringify({ student_id: s.id, academic_year_id: document.getElementById('year-select').value }),
    })
    .then(res => res.json())
    .then(res => {
        if (!res.success) return;
        currentPayments = res.payments || [];
        const st = res.student;
        document.getElementById('hist-summary').innerHTML = `
            <div class="bg-gray-50 rounded-lg p-2"><span class="block text-gray-500 text-xs">કુલ ફી</span><span class="block font-bold text-gray-800">${money(st.total)}</span></div>
            <div class="bg-amber-50 rounded-lg p-2"><span class="block text-gray-500 text-xs">કેરી ફોરવર્ડ</span><span class="block font-bold text-amber-700">${money(st.carry_forward)}</span></div>
            <div class="bg-emerald-50 rounded-lg p-2"><span class="block text-gray-500 text-xs">ચૂકવેલ</span><span class="block font-bold text-emerald-700">${money(st.paid)}</span></div>
            <div class="bg-red-50 rounded-lg p-2"><span class="block text-gray-500 text-xs">બાકી</span><span class="block font-bold text-red-700">${money(st.due)}</span></div>
        `;
        document.getElementById('hist-tbody').innerHTML = currentPayments.length
            ? currentPayments.map((p, i) => `<tr>
                <td class="px-3 py-2.5 font-mono">${p.receipt_number || '—'}</td>
                <td class="px-3 py-2.5 whitespace-nowrap">${p.payment_date}</td>
                <td class="px-3 py-2.5">${p.component_label || ('સત્ર ' + p.semester)}</td>
                <td class="px-3 py-2.5 text-right font-mono font-semibold text-emerald-700">${money(p.amount)}</td>
                <td class="px-3 py-2.5">${p.payment_method}</td>
                <td class="px-3 py-2.5 text-gray-500">${p.reference_number || '—'}</td>
                <td class="px-3 py-2.5 text-center whitespace-nowrap">
                    <button onclick="openEdit(${i})" class="p-1.5 text-indigo-600 hover:bg-indigo-50 rounded-lg" title="સુધારો"><i class="lni lni-pencil-1"></i></button>
                    <button onclick="removePayment(${i})" class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg" title="કાઢી નાખો"><i class="lni lni-trash-3"></i></button>
                </td>
            </tr>`).join('')
            : '<tr><td colspan="7" class="px-3 py-8 text-center text-gray-400">કોઈ ચુકવણી નથી</td></tr>';
    });
}

function closeHistoryModal() {
    const m = document.getElementById('history-modal');
    m.style.opacity = '0';
    setTimeout(() => m.classList.add('hidden'), 200);
}

function openEdit(index) {
    const p = currentPayments[index];
    document.getElementById('edit-id').value = p.id;
    document.getElementById('edit-component').textContent = p.component_label || ('સત્ર ' + p.semester);
    document.getElementById('edit-amount').value = p.amount;
    document.getElementById('edit-date').value = p.payment_date;
    document.getElementById('edit-method').value = p.payment_method_raw || 'cash';
    document.getElementById('edit-ref').value = p.reference_number || '';
    document.getElementById('edit-notes').value = p.notes || '';

    const m = document.getElementById('edit-modal');
    m.classList.remove('hidden');
    requestAnimationFrame(() => m.style.opacity = '1');
}

function closeEditModal() {
    const m = document.getElementById('edit-modal');
    m.style.opacity = '0';
    setTimeout(() => m.classList.add('hidden'), 200);
}

document.getElementById('edit-form').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('edit-submit-btn');
    const id = document.getElementById('edit-id').value;
    btn.disabled = true;
    btn.textContent = 'સેવ થાય છે...';

    fetch('/transport/bus-students/fee-collection/payment/' + id, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json' },
        body: JSON.stringify({
            _method: 'PUT',
            amount: document.getElementById('edit-amount').value,
            payment_date: document.getElementById('edit-date').value,
            payment_method: document.getElementById('edit-method').value,
            reference_number: document.getElementById('edit-ref').value,
            notes: document.getElementById('edit-notes').value,
        }),
    })
    .then(res => { if (!res.ok) return res.json().then(e => { throw e; }); return res.json(); })
    .then(res => {
        if (res.success) {
            NexSchool.alert.success(res.message);
            closeEditModal();
            const idx = currentStudents.findIndex(s => s.id === historyStudentId);
            if (idx >= 0) showHistory(idx);
            setTimeout(() => loadStudents(), 400);
        } else {
            NexSchool.alert.danger(res.message || 'ભૂલ');
        }
    })
    .catch(err => {
        if (err.errors) NexSchool.alert.danger(Object.values(err.errors).flat().join('<br>'));
        else NexSchool.alert.danger(err.message || 'સર્વર ભૂલ');
    })
    .finally(() => { btn.disabled = false; btn.textContent = 'સુધારો'; });
});

function removePayment(index) {
    const p = currentPayments[index];
    NexSchool.confirm.show('ચુકવણી કાઢી નાખવી?', 'રસીદ ' + (p.receipt_number || '-') + ' (₹' + Number(p.amount).toLocaleString() + ') કાઢી નાખશે અને ફી બાકીમાં પરત આવશે.', 'danger')
    .then(() => {
        fetch('/transport/bus-students/fee-collection/payment/' + p.id, {
            method: 'DELETE',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                NexSchool.alert.success(res.message);
                const idx = currentStudents.findIndex(s => s.id === historyStudentId);
                if (idx >= 0) showHistory(idx);
                setTimeout(() => loadStudents(), 400);
            } else {
                NexSchool.alert.danger(res.message || 'ભૂલ');
            }
        });
    }).catch(() => {});
}

document.getElementById('search-input').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); loadStudents(); }
});

document.addEventListener('DOMContentLoaded', function() {
    loadStudents();
});
</script>
@endpush
@endsection
