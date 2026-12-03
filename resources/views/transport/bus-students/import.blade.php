@extends('layouts.app')
@section('title', 'બસ વિદ્યાર્થી Import')
@section('content')
<div class="p-4 md:p-6">
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-600 p-6 mb-6">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-white">બસ વિદ્યાર્થી Import</h1>
                <p class="text-emerald-100 mt-1 text-sm">Excel થી બીજી શાળાના બસ વિદ્યાર્થીઓની જથ્થાબંધ નોંધણી</p>
            </div>
            <a href="{{ route('transport.bus-students.index') }}" class="px-4 py-2 bg-white/20 text-white text-sm font-medium rounded-lg hover:bg-white/30 transition flex items-center gap-2">
                <i class="lni lni-arrow-left text-sm"></i> બસ વિદ્યાર્થી યાદી
            </a>
        </div>
        <div class="absolute top-0 right-0 w-40 h-40 bg-white/5 rounded-full -translate-y-1/2 translate-x-1/4"></div>
    </div>

    <div class="bg-amber-50 border border-amber-200 rounded-xl p-5 mb-6 shadow-sm">
        <h2 class="font-semibold text-amber-800 mb-3 flex items-center gap-2">
            <i class="lni lni-information text-lg"></i> Excel Import — મહત્વની સૂચનાઓ
        </h2>
        <ol class="list-decimal list-inside space-y-1.5 text-sm text-amber-900">
            <li><strong>Demo Excel ડાઉનલોડ કરો</strong> — નીચેના બટનથી ફોર્મેટ સમજો.</li>
            <li><strong>હેડર હરોળ ન બદલો</strong> — કૉલમ નામ એ જ રાખો: <code class="bg-amber-200 px-1 rounded">full_name_gu, standard_label, gaam, mobile, route, fee_sem1, fee_sem2, carry_forward</code>.</li>
            <li><strong>ફરજિયાત કૉલમ:</strong> <code class="bg-amber-200 px-1 rounded">full_name_gu</code> (નામ) અને <code class="bg-amber-200 px-1 rounded">route</code> (રૂટનું નામ). બાકીના વૈકલ્પિક છે.</li>
            <li><strong>રૂટ:</strong> <code class="bg-amber-200 px-1 rounded">route</code> કૉલમમાં નીચે દેખાતા રૂટના નામ <strong>બરાબર એ જ રીતે</strong> લખો. રૂટ ન મળે તો તે હરોળ અવગણાશે.</li>
            <li><strong>મોબાઇલ:</strong> 10 અંકનો જ લખો (વૈકલ્પિક). ખાલી છોડી શકાય.</li>
            <li><strong>ફી:</strong> <code class="bg-amber-200 px-1 rounded">fee_sem1</code> અને <code class="bg-amber-200 px-1 rounded">fee_sem2</code> માં ફક્ત આંકડા લખો (₹ ચિહ્ન નહીં).</li>
            <li><strong>કેરી ફોરવર્ડ:</strong> <code class="bg-amber-200 px-1 rounded">carry_forward</code> કૉલમમાં આગલા વર્ષ(ો)ની બાકી ફી લખો (વૈકલ્પિક). ખાલી છોડો તો 0 ગણાશે.</li>
            <li><strong>ડુપ્લિકેટ:</strong> એ જ નામ + મોબાઇલ પહેલેથી હોય તો હરોળ અવગણાશે.</li>
            <li><strong>ફી કયા વર્ષની?</strong> Import કરેલી ફી નીચે પસંદ કરેલા શૈક્ષણિક વર્ષની ગણાશે.</li>
        </ol>
    </div>

    <div class="bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200 rounded-xl p-5 mb-6 shadow-sm">
        <h2 class="font-semibold text-emerald-800 mb-3 flex items-center gap-2">
            <i class="lni lni-database-2 text-lg"></i> સિસ્ટમમાં ઉપલબ્ધ રૂટ — route કૉલમમાં આ નામો જ વાપરો
        </h2>
        <div class="flex flex-wrap gap-2">
            @forelse($routes as $r)
                <span class="px-2.5 py-1 bg-white border border-emerald-200 rounded-lg text-xs text-emerald-700 font-medium">{{ $r->route_name }}</span>
            @empty
                <span class="text-emerald-500 italic text-sm">— કોઈ રૂટ નથી. પહેલા ટ્રાન્સપોર્ટ → રૂટ માં રૂટ ઉમેરો —</span>
            @endforelse
        </div>
        <p class="text-xs text-emerald-600 mt-2">ચાલુ શૈક્ષણિક વર્ષ:
            <strong>{{ $academicYears->firstWhere('id', $yearId)->year ?? '—' }}</strong>
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-xl bg-emerald-100 flex items-center justify-center">
                    <i class="lni lni-download-1 text-emerald-600 text-lg"></i>
                </div>
                <div>
                    <h2 class="font-semibold text-gray-800">1. Demo Excel ડાઉનલોડ કરો</h2>
                    <p class="text-xs text-gray-500">નમૂના ફાઇલમાં તમારો ડેટા ભરો</p>
                </div>
            </div>
            <a href="{{ route('transport.bus-students.import.demo') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition text-sm font-medium shadow-sm">
                <i class="lni lni-download-1 text-lg"></i> Demo Excel ડાઉનલોડ કરો
            </a>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-xl bg-indigo-100 flex items-center justify-center">
                    <i class="lni lni-upload-1 text-indigo-600 text-lg"></i>
                </div>
                <div>
                    <h2 class="font-semibold text-gray-800">2. Excel ફાઇલ અપલોડ કરો</h2>
                    <p class="text-xs text-gray-500">ભરેલી ફાઇલ (.xlsx / .xls / .csv)</p>
                </div>
            </div>
            <form id="importForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="academic_year_id" value="{{ $yearId }}">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Excel ફાઇલ પસંદ કરો</label>
                    <input type="file" name="file" id="file" accept=".xlsx,.xls,.csv" required
                           class="block w-full text-sm text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                </div>
                <button type="submit" id="importBtn" class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition text-sm font-medium shadow-sm">
                    <i class="lni lni-upload-1 text-lg"></i> Import શરૂ કરો
                </button>
            </form>
        </div>
    </div>

    <div id="importResults" class="mt-6 hidden"></div>

    <div id="importLoading" class="hidden mt-6 text-center">
        <div class="inline-flex items-center gap-3 px-6 py-3 bg-white border border-gray-200 rounded-xl shadow-lg">
            <svg class="animate-spin h-5 w-5 text-indigo-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <span class="text-gray-700 font-medium">Import પ્રોસેસ થઈ રહ્યો છે... કૃપા કરી રાહ જુઓ...</span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('importForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const fileInput = document.getElementById('file');
    if (!fileInput.files.length) {
        NexSchool.alert.warning('કૃપા કરી Excel ફાઇલ પસંદ કરો.');
        return;
    }

    const formData = new FormData(this);
    const btn = document.getElementById('importBtn');
    const loading = document.getElementById('importLoading');
    const results = document.getElementById('importResults');

    btn.disabled = true;
    btn.textContent = 'Import થાય છે...';
    loading.classList.remove('hidden');
    results.classList.add('hidden');

    fetch('{{ route("transport.bus-students.import.store") }}', {
        method: 'POST',
        body: formData,
        headers: { 'Accept': 'application/json' },
    })
    .then(res => res.json())
    .then(data => {
        loading.classList.add('hidden');
        btn.disabled = false;
        btn.innerHTML = '<i class="lni lni-upload-1 text-lg"></i> Import શરૂ કરો';
        results.classList.remove('hidden');

        if (data.success) {
            let html = `
                <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm">
                    <h3 class="font-semibold text-lg text-gray-800 mb-4">Import પૂર્ણ!</h3>
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 text-center">
                            <p class="text-2xl font-bold text-emerald-700">${data.imported}</p>
                            <p class="text-sm text-emerald-600">વિદ્યાર્થી ઉમેરાયા</p>
                        </div>
                        <div class="bg-red-50 border border-red-200 rounded-xl p-4 text-center">
                            <p class="text-2xl font-bold text-red-700">${data.skipped}</p>
                            <p class="text-sm text-red-600">અવગણાયા</p>
                        </div>
                    </div>`;

            if (data.errors && data.errors.length) {
                html += `<div class="mt-4">
                    <h4 class="font-medium text-gray-700 mb-2">ભૂલો / ચેતવણીઓ:</h4>
                    <div class="max-h-48 overflow-y-auto bg-red-50 border border-red-200 rounded-lg p-3 text-sm text-red-800 space-y-1">`;
                data.errors.forEach(err => { html += `<div>${err}</div>`; });
                html += `</div></div>`;
            }

            html += `<div class="mt-4 flex gap-3">
                <a href="{{ route('transport.bus-students.index') }}" class="inline-flex items-center gap-1 px-3 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 text-sm font-medium">બસ વિદ્યાર્થી યાદી જુઓ</a>
                <button onclick="location.reload()" class="inline-flex items-center gap-1 px-3 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm font-medium">નવો Import કરો</button>
            </div></div>`;

            results.innerHTML = html;
            NexSchool.alert.success('Import પૂર્ણ! ' + data.imported + ' વિદ્યાર્થી ઉમેરાયા.');
        } else {
            results.innerHTML = `<div class="bg-red-50 border border-red-200 rounded-xl p-6">
                <h3 class="font-semibold text-lg text-red-800 mb-2">Import નિષ્ફળ</h3>
                <p class="text-red-700">${data.message || 'કૃપા કરી ફરી પ્રયાસ કરો.'}</p>
            </div>`;
            NexSchool.alert.danger('Import નિષ્ફળ: ' + (data.message || ''));
        }
    })
    .catch(err => {
        loading.classList.add('hidden');
        btn.disabled = false;
        btn.innerHTML = '<i class="lni lni-upload-1 text-lg"></i> Import શરૂ કરો';
        NexSchool.alert.danger('સર્વર ભૂલ: ' + err.message);
    });
});
</script>
@endpush
