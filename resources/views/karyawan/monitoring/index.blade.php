@extends('layouts.karyawan', ['active' => 'monitoring'])

@section('title', 'Monitoring')

@section('content')
@php
    $dropdownPlants = array_values($metrics['active_plants'] ?? []);
    $firstChartData = ($firstPlantId !== null && isset($plantCharts[$firstPlantId])) ? $plantCharts[$firstPlantId] : [
        'records' => [],
        'meta' => [],
        'chart' => [],
        'svg' => [
            'has_data' => false,
            'y_ticks' => [
                ['y' => 40, 'label' => '20 cm'],
                ['y' => 95, 'label' => '15 cm'],
                ['y' => 150, 'label' => '10 cm'],
                ['y' => 205, 'label' => '5 cm'],
                ['y' => 260, 'label' => '0'],
            ],
            'points' => [],
            'actual_path' => '',
            'ideal_path' => '',
        ],
    ];
    $initialSvg = $firstChartData['svg'] ?? [];
    $initialRecords = $firstChartData['records'] ?? [];
    $initialMeta = $firstChartData['meta'] ?? [];
    $latestInitialRec = count($initialRecords) > 0 ? $initialRecords[count($initialRecords) - 1] : null;
    $plantLabel = static function (?array $plant): string {
        if (!$plant) {
            return 'Tanaman';
        }
        $nama = trim((string) ($plant['nama'] ?? $plant['nama_tanaman'] ?? ''));
        if ($nama !== '') {
            return $nama;
        }
        $kode = trim((string) ($plant['kode_tanaman'] ?? ''));
        return ($kode !== '' && stripos($kode, 'demo') === false) ? $kode : 'Tanaman';
    };
@endphp

<div class="space-y-6 max-w-7xl mx-auto pb-12">
    @if(!empty($apiError))
        <div id="apiWarningBanner" class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl px-4 py-3 text-xs font-medium flex items-center justify-between gap-3">
            <span>{{ $apiError }}</span>
            <button type="button" onclick="window.location.reload()" class="px-2.5 py-1 bg-amber-100 hover:bg-amber-200 rounded-md font-semibold cursor-pointer">Muat Ulang</button>
        </div>
    @endif

    {{-- Header Section --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900 tracking-tight">Pemantauan &amp; Catatan Pertumbuhan</h1>
        </div>
        <div class="flex items-center gap-2 sm:gap-2.5 flex-wrap">
            <button type="button"
                    onclick="window.openUseStockModal({ note: 'Perawatan harian / pengisian tandon' })"
                    class="inline-flex items-center gap-2 px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs sm:text-[13px] font-semibold transition cursor-pointer active:scale-95 border border-amber-200/80 shadow-2xs">
                <svg class="w-4 h-4 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                <span>Pakai Barang Gudang</span>
            </button>
            <button type="button"
                    onclick="exportSummary()"
                    class="inline-flex items-center gap-2 px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl bg-[#eef4f8] hover:bg-[#e2edf5] text-slate-700 text-xs sm:text-[13px] font-semibold transition cursor-pointer active:scale-95 border border-slate-200/70 shadow-2xs">
                <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Unduh Ringkasan</span>
            </button>
            <button type="button"
                    onclick="openLogModal('tambah')"
                    class="inline-flex items-center gap-2 px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-xl bg-[#0e5f38] hover:bg-[#0b4e2e] text-white text-xs sm:text-[13px] font-semibold shadow-xs hover:shadow transition cursor-pointer active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Data Pertumbuhan</span>
            </button>
        </div>
    </div>

    {{-- Metric Cards (4 Cards) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4" data-scroll-grid>
        <div class="bg-white rounded-xl border border-gray-100 p-3.5 sm:p-5 shadow-xs hover:shadow-sm transition">
            <div class="text-[10px] font-semibold tracking-wider text-gray-400 uppercase">BATCH DIPANTAU</div>
            <div class="mt-1.5 sm:mt-2 flex items-baseline gap-1 sm:gap-1.5 flex-wrap">
                <span id="statBatchAktif" class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">{{ $metrics['active_count'] ?? 0 }}</span>
                <span class="text-xs text-gray-500">Batch</span>
            </div>
            <div class="mt-2.5 sm:mt-3">
                <span id="statBatchSub1" class="text-[11px] font-semibold {{ !empty($metrics['batch_warn']) ? 'text-amber-600' : 'text-emerald-600' }}">{{ $metrics['batch_sub1'] ?? '-' }}</span>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 p-3.5 sm:p-5 shadow-xs hover:shadow-sm transition">
            <div class="text-[10px] font-semibold tracking-wider text-gray-400 uppercase">CATATAN PERTUMBUHAN</div>
            <div class="mt-1.5 sm:mt-2 flex items-baseline gap-1 sm:gap-1.5 flex-wrap">
                <span id="statTotalLogs" class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">{{ $metrics['logs_count'] ?? 0 }}</span>
                <span class="text-xs text-gray-500">Catatan</span>
            </div>
            <div class="mt-2.5 sm:mt-3">
                <span id="statTotalLogsSub1" class="text-[11px] font-semibold text-emerald-600 truncate block">{{ $metrics['logs_sub1'] ?? 'Belum ada catatan' }}</span>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 p-3.5 sm:p-5 shadow-xs hover:shadow-sm transition">
            <div class="text-[10px] font-semibold tracking-wider text-gray-400 uppercase">RATA-RATA pH AIR</div>
            <div class="mt-1.5 sm:mt-2 flex items-baseline gap-1 sm:gap-1.5 flex-wrap">
                <span id="statAvgPh" class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">{{ $metrics['ph_value'] ?? '-' }}</span>
                <span class="text-xs text-gray-500">pH</span>
            </div>
            <div class="mt-2.5 sm:mt-3">
                <span id="statAvgPhSub1" class="text-[11px] font-semibold {{ !empty($metrics['ph_warn']) ? 'text-amber-600' : 'text-emerald-600' }}">{{ $metrics['ph_sub1'] ?? 'Belum ada data pH' }}</span>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 p-3.5 sm:p-5 shadow-xs hover:shadow-sm transition">
            <div class="text-[10px] font-semibold tracking-wider text-gray-400 uppercase">RATA-RATA EC NUTRISI</div>
            <div class="mt-1.5 sm:mt-2 flex items-baseline gap-1 sm:gap-1.5 flex-wrap">
                <span id="statAvgEc" class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">{{ $metrics['ec_value'] ?? '-' }}</span>
                <span class="text-xs text-gray-500">mS/cm</span>
            </div>
            <div class="mt-2.5 sm:mt-3">
                <span id="statAvgEcSub1" class="text-[11px] font-semibold {{ !empty($metrics['ec_warn']) ? 'text-amber-600' : 'text-emerald-600' }}">{{ $metrics['ec_sub1'] ?? 'Belum ada data EC' }}</span>
            </div>
        </div>
    </div>

    {{-- Growth Curve Chart --}}
    <div id="chartSection" class="bg-white rounded-2xl border border-gray-100 p-4 sm:p-6 shadow-xs" data-scroll-reveal="scale">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
            <div>
                <h2 class="text-base font-bold text-gray-900 tracking-tight">Grafik Pertumbuhan Tinggi Tanaman</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <select id="chartBedengSelect"
                        onchange="updateChartData()"
                        class="px-3.5 py-1.5 bg-[#f8fafc] border border-gray-200 rounded-xl text-xs font-semibold text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38] transition cursor-pointer">
                    @foreach($dropdownPlants as $p)
                        <option value="{{ $p['id'] }}" {{ (int) ($p['id'] ?? 0) === (int) ($firstPlantId ?? 0) ? 'selected' : '' }}>
                            {{ $plantLabel($p) }}
                        </option>
                    @endforeach
                </select>

                <div class="flex items-center gap-1 p-1 bg-gray-100 rounded-xl text-xs">
                    <button type="button" onclick="setPeriod(7)" id="btnP7" class="px-3 py-1 rounded-lg text-gray-600 hover:text-gray-900 transition font-medium cursor-pointer">7 Hari</button>
                    <button type="button" onclick="setPeriod(14)" id="btnP14" class="px-3 py-1 rounded-lg text-gray-600 hover:text-gray-900 transition font-medium cursor-pointer">14 Hari</button>
                    <button type="button" onclick="setPeriod('full')" id="btnPFull" class="px-3 py-1 rounded-lg bg-white text-gray-900 font-semibold shadow-2xs border border-gray-200/80 transition cursor-pointer">Siklus Penuh</button>
                </div>
            </div>
        </div>

        {{-- SVG Chart Viewport --}}
        <div class="w-full overflow-x-auto">
            <div class="min-w-[650px] sm:min-w-full relative py-2">
                <svg viewBox="0 0 900 320" class="w-full h-auto overflow-visible select-none" id="growthSvgChart">
                    <defs>
                        <linearGradient id="chartLineGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#10b981" />
                            <stop offset="75%" stop-color="#0e5f38" />
                            <stop offset="100%" stop-color="#059669" />
                        </linearGradient>
                        <filter id="nodeGlow" x="-20%" y="-20%" width="140%" height="140%">
                            <feDropShadow dx="0" dy="2" stdDeviation="3" flood-color="#10b981" flood-opacity="0.35"/>
                        </filter>
                    </defs>

                    <g id="chartYAxisGroup">
                        @foreach(($initialSvg['y_ticks'] ?? []) as $idx => $tick)
                            <g class="text-[11px] fill-gray-400">
                                <text x="42" y="{{ $tick['y'] + 4 }}" text-anchor="end">{{ $tick['label'] }}</text>
                                <line x1="55" y1="{{ $tick['y'] }}" x2="860" y2="{{ $tick['y'] }}"
                                      stroke="{{ $idx === count($initialSvg['y_ticks'] ?? []) - 1 ? '#e2e8f0' : '#f1f5f9' }}"
                                      stroke-dasharray="{{ $idx === count($initialSvg['y_ticks'] ?? []) - 1 ? '' : '4 4' }}"
                                      stroke-width="1.5"/>
                            </g>
                        @endforeach
                    </g>

                    {{-- Ideal Reference Trajectory (Dashed line) --}}
                    <path id="projectedCurvePath"
                          d="{{ $initialSvg['ideal_path'] ?? '' }}"
                          fill="none"
                          stroke="#94a3b8"
                          stroke-width="2"
                          stroke-dasharray="5 5"
                          stroke-linecap="round"/>

                    {{-- Actual Measurements Path --}}
                    <path id="actualCurvePath"
                          d="{{ $initialSvg['actual_path'] ?? '' }}"
                          fill="none"
                          stroke="url(#chartLineGrad)"
                          stroke-width="3.5"
                          stroke-linecap="round"
                          stroke-linejoin="round"/>

                    <g id="chartNodesGroup">
                        @foreach(($initialSvg['points'] ?? []) as $pt)
                            @if(!empty($pt['is_last']))
                                <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="6" fill="#0e5f38" stroke="#ffffff" stroke-width="2.5" filter="url(#nodeGlow)">
                                    <title>{{ $pt['label'] }}: {{ number_format((float) $pt['tinggi_cm'], 2) }} cm</title>
                                </circle>
                            @else
                                <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="5" fill="#ffffff" stroke="#10b981" stroke-width="3" filter="url(#nodeGlow)">
                                    <title>{{ $pt['label'] }}: {{ number_format((float) $pt['tinggi_cm'], 2) }} cm</title>
                                </circle>
                            @endif
                        @endforeach
                    </g>

                    <g id="chartXAxisGroup">
                        @foreach(($initialSvg['points'] ?? []) as $pt)
                            <text x="{{ $pt['x'] }}" y="285" text-anchor="middle" class="text-[11px] {{ !empty($pt['is_last']) ? 'fill-[#0e5f38] font-bold' : 'fill-gray-500 font-medium' }}">
                                {{ $pt['label'] }} ({{ number_format((float) $pt['tinggi_cm'], 1) }} cm)
                            </text>
                        @endforeach
                    </g>

                    {{-- Legend --}}
                    <circle cx="670" cy="14" r="4" fill="#0e5f38"/>
                    <text x="680" y="18" class="text-[11px] fill-gray-600 font-medium">Tinggi Aktual</text>
                    <line x1="765" y1="14" x2="788" y2="14" stroke="#94a3b8" stroke-width="2" stroke-dasharray="5 5"/>
                    <text x="795" y="18" class="text-[11px] fill-gray-500">Target Ideal</text>
                </svg>
            </div>
        </div>

        {{-- Chart Key Statistics --}}
        <div class="mt-4 pt-4 border-t border-gray-100 grid grid-cols-2 sm:grid-cols-3 gap-2.5 sm:gap-3 text-xs">
            <div class="bg-gray-50 rounded-xl p-3">
                <span class="text-gray-400 block text-[11px]">Tinggi Terakhir</span>
                <span id="statChartHeight" class="text-sm font-bold text-gray-900 mt-0.5 block">
                    {{ $latestInitialRec && isset($latestInitialRec['tinggi_cm']) ? number_format((float) $latestInitialRec['tinggi_cm'], 2) . ' cm (Hari ' . ($latestInitialRec['umur_tanaman'] ?? '-') . ')' : '-' }}
                </span>
            </div>
            <div class="bg-gray-50 rounded-xl p-3">
                <span class="text-gray-400 block text-[11px]">Berat &amp; Daun</span>
                <span id="statChartBiomass" class="text-sm font-bold text-gray-900 mt-0.5 block">
                    {{ $latestInitialRec ? (number_format((float) ($latestInitialRec['berat_gram'] ?? 0), 2) . ' g (' . ($latestInitialRec['jumlah_daun'] ?? '-') . ' daun)') : '-' }}
                </span>
            </div>
            <div class="col-span-2 sm:col-span-1 bg-gray-50 rounded-xl p-3">
                <span class="text-gray-400 block text-[11px]">Kondisi Air</span>
                <span id="statChartWater" class="text-sm font-bold text-[#0e5f38] mt-0.5 block">
                    {{ $latestInitialRec ? ('pH ' . ($latestInitialRec['ph_air'] ?? '-') . ' • EC ' . ($latestInitialRec['ec'] ?? '-')) : '-' }}
                </span>
            </div>
        </div>
    </div>

    {{-- Log Pertumbuhan Table Section --}}
    <div id="tableSection" class="bg-white rounded-2xl border border-gray-100 p-5 sm:p-6 shadow-xs" data-scroll-reveal>
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 pb-5 border-b border-gray-100">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1 max-w-2xl">
                <div class="relative flex-1">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text"
                           id="batchSearchInput"
                           placeholder="Cari nama tanaman atau catatan..."
                           class="w-full pl-10 pr-4 py-2 bg-[#f8fafc] border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38] transition">
                </div>

                <select id="bedengFilter"
                        class="px-3 py-2 bg-[#f8fafc] border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38] transition cursor-pointer">
                    <option value="">Semua Tanaman</option>
                    @foreach($dropdownPlants as $p)
                        <option value="{{ $p['id'] }}">{{ $plantLabel($p) }}</option>
                    @endforeach
                </select>

                <select id="faseFilter"
                        class="px-3 py-2 bg-[#f8fafc] border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38] transition cursor-pointer">
                    <option value="">Semua Umur</option>
                    <option value="awal">Awal (0 - 14 Hari)</option>
                    <option value="tengah">Pertumbuhan (15 - 25 Hari)</option>
                    <option value="panen">Menjelang Panen (26+ Hari)</option>
                </select>
            </div>

            <div class="flex items-center gap-1.5 p-1 bg-gray-100 rounded-xl self-start sm:self-auto shrink-0">
                <button type="button" id="tabActive" onclick="setTabStatus('aktif')" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#0e5f38] text-white shadow-xs transition cursor-pointer">
                    Batch Aktif
                </button>
                <button type="button" id="tabFinished" onclick="setTabStatus('semua')" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold text-gray-600 hover:text-gray-900 transition cursor-pointer">
                    Semua Catatan ({{ count($growthLogs ?? []) }})
                </button>
            </div>
        </div>

        <div class="overflow-x-auto -mx-5 sm:-mx-6 mt-2">
            <div class="inline-block min-w-full align-middle px-5 sm:px-6">
                <table class="min-w-full text-left text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider">
                            <th scope="col" class="py-4 pr-5 min-w-[175px] whitespace-nowrap">TANAMAN</th>
                            <th scope="col" class="py-4 px-5 min-w-[185px] whitespace-nowrap">TANGGAL &amp; UMUR</th>
                            <th scope="col" class="py-4 px-5 min-w-[195px] whitespace-nowrap">TINGGI &amp; BERAT</th>
                            <th scope="col" class="py-4 px-5 min-w-[230px] whitespace-nowrap">AIR &amp; CATATAN</th>
                            <th scope="col" class="py-4 pl-5 min-w-[125px] text-right whitespace-nowrap">TINDAKAN</th>
                        </tr>
                    </thead>
                    <tbody id="batchTableBody" class="divide-y divide-gray-100 text-gray-700">
                        @forelse(array_slice($growthLogs ?? [], 0, 8) as $log)
                            <tr class="hover:bg-gray-50/70 transition group">
                                <td class="py-4.5 pr-5 min-w-[175px]">
                                    <div class="font-bold text-gray-900 whitespace-nowrap">{{ $plantLabel($log) }}</div>
                                </td>
                                <td class="py-4.5 px-5 min-w-[185px]">
                                    <div class="font-medium text-gray-900 whitespace-nowrap">{{ !empty($log['tanggal_pengamatan']) ? \Carbon\Carbon::parse($log['tanggal_pengamatan'])->format('d M Y, H:i') : '-' }}</div>
                                    <div class="text-[11px] font-semibold text-emerald-600 mt-1 whitespace-nowrap">Hari ke-{{ $log['umur_tanaman'] ?? '-' }}</div>
                                </td>
                                <td class="py-4.5 px-5 min-w-[195px]">
                                    <div class="font-bold text-emerald-700 whitespace-nowrap">{{ isset($log['tinggi_cm']) ? number_format((float) $log['tinggi_cm'], 2) . ' cm' : '-' }} • {{ isset($log['berat_gram']) ? number_format((float) $log['berat_gram'], 2) . ' g' : '-' }}</div>
                                    <div class="text-[11px] text-gray-400 mt-1 whitespace-nowrap">{{ $log['jumlah_daun'] ?? '-' }} helai daun</div>
                                </td>
                                <td class="py-4.5 px-5 min-w-[230px]">
                                    <div class="font-semibold text-gray-800 whitespace-nowrap">pH {{ $log['ph_air'] ?? '-' }} • EC {{ $log['ec'] ?? '-' }}</div>
                                    <div class="text-[11px] text-gray-400 mt-1 truncate max-w-[220px]" title="{{ $log['catatan'] ?? '-' }}">{{ $log['catatan'] ?? '-' }}</div>
                                </td>
                                <td class="py-4.5 pl-5 min-w-[125px] text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2 justify-end">
                                        <button type="button" data-id="{{ $log['id'] }}" onclick="showLogDetail(this.dataset.id)" class="p-1.5 text-gray-400 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition cursor-pointer">Detail</button>
                                        <button type="button" data-id="{{ $log['id'] }}" onclick="editLog(this.dataset.id)" class="p-1.5 text-gray-400 hover:text-blue-700 hover:bg-blue-50 rounded-lg transition cursor-pointer">Edit</button>
                                        <button type="button" data-plant-id="{{ $log['plant_id'] }}" data-id="{{ $log['id'] }}" onclick="deleteLog(this.dataset.plantId, this.dataset.id)" class="p-1.5 text-gray-400 hover:text-red-700 hover:bg-red-50 rounded-lg transition cursor-pointer">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-gray-400 text-xs">Belum ada catatan pengamatan pertumbuhan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4 pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-gray-500">
            <div id="tableInfo">Menampilkan {{ min(8, count($growthLogs ?? [])) }} dari {{ count($growthLogs ?? []) }} catatan pertumbuhan</div>
            <div class="flex items-center gap-1 self-center sm:self-auto">
                <button type="button" id="btnPrevLog" class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">Sebelumnya</button>
                <div id="logPageButtons" class="flex items-center gap-1"></div>
                <button type="button" id="btnNextLog" class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">Berikutnya</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Tambah / Edit Data Pertumbuhan --}}
<div id="addLogModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-black/40 backdrop-blur-xs transition-opacity" onclick="closeLogModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto p-4 flex items-center justify-center">
        <div class="relative bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-gray-100 text-left">
            <div class="flex items-center justify-between pb-4 border-b border-gray-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-emerald-50 flex items-center justify-center shrink-0">
                        <img src="/icons/icon_garden.png" alt="Catat Pertumbuhan Harian" class="w-5 h-5 object-contain">
                    </div>
                    <h3 id="logModalTitle" class="text-base font-bold text-gray-900">Catat Pertumbuhan Harian</h3>
                </div>
                <button type="button" onclick="closeLogModal()" class="text-gray-400 hover:text-gray-700 p-1.5 rounded-lg transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form id="addLogForm" onsubmit="handleSaveLog(event)" novalidate class="mt-4 space-y-4">
                <input type="hidden" id="logFormMode" value="tambah">
                <input type="hidden" id="editLogId" value="">

                <div id="logModalError" class="hidden bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium rounded-xl px-3.5 py-2.5"></div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="logPlantId" class="block text-xs font-semibold text-gray-700 mb-1">Batch Tanaman <span class="text-rose-500">*</span></label>
                        <select id="logPlantId" required class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                            @foreach($dropdownPlants as $p)
                                <option value="{{ $p['id'] }}">{{ $plantLabel($p) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="logTanggal" class="block text-xs font-semibold text-gray-700 mb-1">Tanggal Pengamatan <span class="text-rose-500">*</span></label>
                        <input type="datetime-local" id="logTanggal" min="2020-01-01T00:00" required class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div>
                        <label for="logHst" class="block text-xs font-semibold text-gray-700 mb-1">Umur (Hari)</label>
                        <input type="number" id="logHst" min="0" max="120" placeholder="0–120" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                    </div>
                    <div>
                        <label for="logTinggi" class="block text-xs font-semibold text-gray-700 mb-1">Tinggi (cm) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0.1" max="100" id="logTinggi" placeholder="0.1–100" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                    </div>
                    <div>
                        <label for="logDaun" class="block text-xs font-semibold text-gray-700 mb-1">Jumlah Daun</label>
                        <input type="number" min="0" max="200" id="logDaun" placeholder="0–200" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                    </div>
                    <div>
                        <label for="logBiomassa" class="block text-xs font-semibold text-gray-700 mb-1">Berat (gram)</label>
                        <input type="number" step="0.01" min="0" max="5000" id="logBiomassa" placeholder="0–5000" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div>
                        <label for="logPh" class="block text-xs font-semibold text-gray-700 mb-1">pH Air</label>
                        <input type="number" step="0.1" min="0" max="14" id="logPh" value="6.0" placeholder="0–14" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                    </div>
                    <div>
                        <label for="logEc" class="block text-xs font-semibold text-gray-700 mb-1">EC (mS/cm)</label>
                        <input type="number" step="0.01" min="0" max="10" id="logEc" value="1.2" placeholder="0–10" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                    </div>
                    <div>
                        <label for="logSuhuAir" class="block text-xs font-semibold text-gray-700 mb-1">Suhu Air (°C)</label>
                        <input type="number" step="0.1" min="0" max="50" id="logSuhuAir" value="22.0" placeholder="0–50" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                    </div>
                    <div>
                        <label for="logKelembapan" class="block text-xs font-semibold text-gray-700 mb-1">Kelembapan (%)</label>
                        <input type="number" step="0.1" min="0" max="100" id="logKelembapan" value="70" placeholder="0–100" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                    </div>
                </div>

                <div>
                    <label for="logCatatan" class="block text-xs font-semibold text-gray-700 mb-1">Catatan Kondisi</label>
                    <textarea id="logCatatan" rows="2" placeholder="Contoh: Pengamatan rutin pagi hari" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]"></textarea>
                </div>

                <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeLogModal()" class="px-4 py-2 rounded-xl text-xs font-semibold text-gray-600 hover:bg-gray-100 transition cursor-pointer">Batal</button>
                    <button type="submit" id="btnSaveLog" class="px-4 py-2 rounded-xl bg-[#0e5f38] hover:bg-[#0b4e2e] text-white text-xs font-semibold transition cursor-pointer shadow-xs disabled:opacity-60">Simpan Catatan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Detail Log --}}
<div id="detailLogModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-black/40 backdrop-blur-xs transition-opacity" onclick="closeDetailLogModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto p-4 flex items-center justify-center">
        <div class="relative bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100 text-left">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <h3 class="text-base font-bold text-gray-900" id="detailLogTitle">Detail Catatan Pertumbuhan</h3>
                <button type="button" onclick="closeDetailLogModal()" class="text-gray-400 hover:text-gray-700 p-1.5 rounded-lg transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div id="detailLogContent" class="py-4 space-y-2.5 text-xs sm:text-sm text-gray-700"></div>
            <div class="pt-3 border-t border-gray-100 flex justify-end">
                <button type="button" onclick="closeDetailLogModal()" class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-semibold transition cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>
</div>

<div id="monitoringInitialData"
     class="hidden"
     data-be-api-url="{{ config('services.backend.url') ?? '' }}"
     data-plants="{{ json_encode($plants ?? [], JSON_UNESCAPED_UNICODE) ?: '[]' }}"
     data-plant-charts="{{ json_encode($plantCharts ?? [], JSON_UNESCAPED_UNICODE) ?: '{}' }}"
     data-growth-logs="{{ json_encode($growthLogs ?? [], JSON_UNESCAPED_UNICODE) ?: '[]' }}"></div>

@include('karyawan.partials.use_stock_modal')

@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const initialDataEl = document.getElementById('monitoringInitialData');
    const configuredBeApiUrl = (initialDataEl?.dataset?.beApiUrl || '').trim();
    const apiHost = window.location.hostname === '127.0.0.1' ? '127.0.0.1' : 'localhost';
    const BE_API_URL = (configuredBeApiUrl || `http://${apiHost}:8000/api/v1`).replace(/\/+$/, '');
    const ACTIVE_STATUSES = ['pembibitan', 'pertumbuhan', 'siap_panen'];
    const DELETED_STATUSES = ['deleted', 'dihapus', 'nonaktif', 'inactive'];

    const isNonDeletedPlant = p => {
        if (!p || typeof p !== 'object') return false;
        const st = String(p.status || '').toLowerCase().trim();
        return !DELETED_STATUSES.includes(st);
    };

    const isActivePlant = p => {
        if (!isNonDeletedPlant(p)) return false;
        const st = String(p.status || '').toLowerCase().trim();
        return ACTIVE_STATUSES.includes(st);
    };

    const readInitialJson = (key, fallback) => {
        const raw = initialDataEl?.dataset?.[key];
        if (!raw) return fallback;
        try {
            return JSON.parse(raw);
        } catch (_) {
            return fallback;
        }
    };

    let plantsData = readInitialJson('plants', []).filter(isNonDeletedPlant);
    let plantCharts = readInitialJson('plantCharts', {});
    let growthLogs = readInitialJson('growthLogs', []);
    let currentTab = 'aktif';
    let currentPeriod = 'full';
    let currentPage = 1;
    const perPage = 8;

    function getAuthCookie(name) {
        const prefix = `${name}=`;
        const row = document.cookie.split('; ').find(r => r.startsWith(prefix));
        return row ? decodeURIComponent(row.slice(prefix.length)) : '';
    }

    function clearAuthCookies() {
        ['hidara_token', 'hidara_role', 'hidara_user'].forEach(name => {
            document.cookie = `${name}=; path=/; max-age=0; SameSite=Lax`;
        });
    }

    async function apiRequest(path, options = {}) {
        const token = getAuthCookie('hidara_token');
        if (!token) {
            window.location.href = '/login';
            return null;
        }

        const headers = {
            'Accept': 'application/json',
            'Authorization': `Bearer ${token}`,
            ...(options.headers || {}),
        };
        if (options.body && !headers['Content-Type']) {
            headers['Content-Type'] = 'application/json';
        }

        const res = await fetch(`${BE_API_URL}${path}`, { ...options, headers });
        if (res.status === 401) {
            clearAuthCookies();
            window.location.href = '/login';
            return null;
        }

        const json = await res.json().catch(() => ({}));
        return { ok: res.ok, status: res.status, json };
    }

    function extractApiError(json, fallback) {
        if (typeof window.hidaraParseApiError === 'function') {
            return window.hidaraParseApiError(json, fallback);
        }
        return json?.message || fallback;
    }

    function esc(val) {
        return String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatNum(val, dec = 2) {
        const num = Number(val);
        if (!Number.isFinite(num)) return '-';
        return num.toFixed(dec);
    }

    function formatDateTimeId(iso) {
        if (!iso) return '-';
        const dt = new Date(iso);
        if (Number.isNaN(dt.getTime())) return String(iso);
        return dt.toLocaleString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    }

    function toLocalInputValue(iso) {
        const dt = iso ? new Date(iso) : new Date();
        const valid = Number.isNaN(dt.getTime()) ? new Date() : dt;
        const local = new Date(valid.getTime() - valid.getTimezoneOffset() * 60000);
        return local.toISOString().slice(0, 16);
    }

    function updateCardsAndSelectors() {
        const active = plantsData.filter(p => ACTIVE_STATUSES.includes(p.status));
        let unrecordedCount = 0;
        const phVals = [];
        const ecVals = [];

        active.forEach(p => {
            const chartRecords = Array.isArray(plantCharts?.[p.id]?.records) ? plantCharts[p.id].records : [];
            const latest = chartRecords.length > 0
                ? chartRecords[chartRecords.length - 1]
                : (p.latest_growth_record || null);

            if (!latest && chartRecords.length === 0) {
                unrecordedCount++;
            }

            if (latest) {
                const ph = latest.ph_air !== null && latest.ph_air !== undefined ? Number(latest.ph_air) : null;
                const ec = latest.ec !== null && latest.ec !== undefined ? Number(latest.ec) : null;
                if (ph !== null && Number.isFinite(ph)) phVals.push(ph);
                if (ec !== null && Number.isFinite(ec)) ecVals.push(ec);
            }
        });

        function displayPlantLabel(p) {
            if (!p) return 'Tanaman';
            const nama = String(p.nama || p.nama_tanaman || '').trim();
            if (nama) return nama;
            const kode = String(p.kode_tanaman || '').trim();
            return (kode && !/demo/i.test(kode)) ? kode : 'Tanaman';
        }

        const setEl = (id, t) => { const el = document.getElementById(id); if (el) el.textContent = t; };
        setEl('statBatchAktif', String(active.length));
        const batchSubEl = document.getElementById('statBatchSub1');
        if (batchSubEl) {
            if (active.length === 0) {
                batchSubEl.textContent = 'Belum ada batch aktif';
                batchSubEl.classList.remove('text-amber-600');
                batchSubEl.classList.add('text-emerald-600');
            } else if (unrecordedCount > 0) {
                batchSubEl.textContent = `${unrecordedCount} Batch Belum Dicatat`;
                batchSubEl.classList.add('text-amber-600');
                batchSubEl.classList.remove('text-emerald-600');
            } else {
                batchSubEl.textContent = 'Semua Batch Tercatat';
                batchSubEl.classList.remove('text-amber-600');
                batchSubEl.classList.add('text-emerald-600');
            }
        }

        setEl('statTotalLogs', String(growthLogs.length));
        const latestLogDate = growthLogs.length > 0 ? growthLogs[0]?.tanggal_pengamatan : null;
        setEl('statTotalLogsSub1', growthLogs.length > 0
            ? (latestLogDate ? `Terakhir: ${formatDateTimeId(latestLogDate)}` : 'Tercatat pada sistem')
            : 'Belum ada catatan');

        const phSubEl = document.getElementById('statAvgPhSub1');
        if (phVals.length > 0) {
            const avgPh = phVals.reduce((acc, v) => acc + v, 0) / phVals.length;
            const isPhOk = avgPh >= 5.5 && avgPh <= 6.5;
            setEl('statAvgPh', formatNum(avgPh, 1));
            if (phSubEl) {
                phSubEl.textContent = isPhOk ? 'Optimal (5.5–6.5)' : 'Perlu Penyesuaian';
                phSubEl.classList.toggle('text-amber-600', !isPhOk);
                phSubEl.classList.toggle('text-emerald-600', isPhOk);
            }
        } else {
            setEl('statAvgPh', '-');
            if (phSubEl) {
                phSubEl.textContent = 'Belum ada data pH';
                phSubEl.classList.remove('text-amber-600');
                phSubEl.classList.add('text-emerald-600');
            }
        }

        const ecSubEl = document.getElementById('statAvgEcSub1');
        if (ecVals.length > 0) {
            const avgEc = ecVals.reduce((acc, v) => acc + v, 0) / ecVals.length;
            const isEcOk = avgEc >= 0.8 && avgEc <= 1.8;
            setEl('statAvgEc', formatNum(avgEc, 2));
            if (ecSubEl) {
                ecSubEl.textContent = isEcOk ? 'Optimal (0.8–1.8)' : 'Perlu Cek Nutrisi';
                ecSubEl.classList.toggle('text-amber-600', !isEcOk);
                ecSubEl.classList.toggle('text-emerald-600', isEcOk);
            }
        } else {
            setEl('statAvgEc', '-');
            if (ecSubEl) {
                ecSubEl.textContent = 'Belum ada data EC';
                ecSubEl.classList.remove('text-amber-600');
                ecSubEl.classList.add('text-emerald-600');
            }
        }

        const tabFinished = document.getElementById('tabFinished');
        if (tabFinished) tabFinished.textContent = `Semua Catatan (${growthLogs.length})`;

        const activeChoices = plantsData.filter(isActivePlant);
        const populatePlantSelect = (selectEl, includeAllLabel) => {
            if (!selectEl) return;
            const cur = selectEl.value;
            const hasCur = activeChoices.some(p => String(p.id) === String(cur));
            let html = includeAllLabel
                ? `<option value="">${esc(includeAllLabel)}</option>`
                : (activeChoices.length === 0 ? '<option value="">Belum ada tanaman aktif</option>' : '');
            html += activeChoices.map(p => `<option value="${p.id}" ${hasCur && String(p.id) === String(cur) ? 'selected' : ''}>${esc(displayPlantLabel(p))}</option>`).join('');
            selectEl.innerHTML = html;
            if (includeAllLabel) {
                if (!hasCur) selectEl.value = '';
            } else if ((!cur || !hasCur) && activeChoices.length > 0) {
                selectEl.value = String(activeChoices[0].id);
            }
        };

        populatePlantSelect(document.getElementById('chartBedengSelect'), null);
        populatePlantSelect(document.getElementById('bedengFilter'), 'Semua Tanaman');
        populatePlantSelect(document.getElementById('logPlantId'), null);
    }

    function displayPlantText(p) {
        if (!p) return 'Tanaman';
        const nama = String(p.nama || p.nama_tanaman || '').trim();
        if (nama) return nama;
        const kode = String(p.kode_tanaman || '').trim();
        return (kode && !/demo/i.test(kode)) ? kode : 'Tanaman';
    }

    function renderSvgChartForPlant(plantId) {
        const plant = plantsData.find(p => Number(p.id) === Number(plantId)) || null;
        const data = plantCharts[plantId] || { records: [], meta: {} };
        const allRecords = Array.isArray(data.records) ? data.records : [];

        let paired = allRecords.map(r => ({
            rec: r,
            tinggi: r.tinggi_cm !== null && r.tinggi_cm !== undefined ? Number(r.tinggi_cm) : null,
            ideal: r.ideal_height_cm !== null && r.ideal_height_cm !== undefined ? Number(r.ideal_height_cm) : null,
        })).filter(item => item.tinggi !== null && Number.isFinite(item.tinggi));

        if (currentPeriod !== 'full' && paired.length > 0) {
            const maxHst = Math.max(...paired.map(p => Number(p.rec.umur_tanaman || 0)));
            const cutoff = maxHst - Number(currentPeriod);
            const filtered = paired.filter(p => Number(p.rec.umur_tanaman || 0) >= cutoff);
            if (filtered.length > 0) paired = filtered;
        }

        const allVals = [4];
        paired.forEach(p => {
            allVals.push(p.tinggi);
            if (p.ideal !== null && Number.isFinite(p.ideal)) allVals.push(p.ideal);
        });
        const maxVal = Math.max(...allVals);
        const step = maxVal <= 8 ? 2 : 5;
        const maxY = Math.max(step * 4, Math.ceil(maxVal / step) * step);

        const yTicks = [
            { y: 40, label: `${maxY} cm` },
            { y: 95, label: `${Math.round(maxY * 0.75)} cm` },
            { y: 150, label: `${Math.round(maxY * 0.5)} cm` },
            { y: 205, label: `${Math.round(maxY * 0.25)} cm` },
            { y: 260, label: '0' },
        ];
        const yGroup = document.getElementById('chartYAxisGroup');
        if (yGroup) {
            yGroup.innerHTML = yTicks.map((t, idx) => {
                const isBase = idx === yTicks.length - 1;
                return `<g class="text-[11px] fill-gray-400">
                    <text x="42" y="${t.y + 4}" text-anchor="end">${t.label}</text>
                    <line x1="55" y1="${t.y}" x2="860" y2="${t.y}" stroke="${isBase ? '#e2e8f0' : '#f1f5f9'}" ${isBase ? '' : 'stroke-dasharray="4 4"'} stroke-width="1.5"/>
                </g>`;
            }).join('');
        }

        const actualEl = document.getElementById('actualCurvePath');
        const idealEl = document.getElementById('projectedCurvePath');
        const nodesEl = document.getElementById('chartNodesGroup');
        const xAxisEl = document.getElementById('chartXAxisGroup');

        if (paired.length === 0) {
            if (actualEl) actualEl.setAttribute('d', '');
            if (idealEl) idealEl.setAttribute('d', '');
            if (nodesEl) nodesEl.innerHTML = '';
            if (xAxisEl) xAxisEl.innerHTML = '<text x="450" y="155" text-anchor="middle" class="text-xs fill-gray-400">Belum ada catatan tinggi tanaman pada rentang ini</text>';
        } else {
            const xStart = 90;
            const xEnd = 820;
            const yTop = 40;
            const yBottom = 260;
            const n = paired.length;

            const coords = paired.map((p, idx) => {
                const x = n === 1 ? (xStart + xEnd) / 2 : xStart + (idx / (n - 1)) * (xEnd - xStart);
                const y = yBottom - ((p.tinggi / maxY) * (yBottom - yTop));
                const iy = p.ideal !== null && Number.isFinite(p.ideal) ? yBottom - ((p.ideal / maxY) * (yBottom - yTop)) : null;
                return {
                    x: Number(x.toFixed(1)),
                    y: Number(y.toFixed(1)),
                    iy: iy !== null ? Number(iy.toFixed(1)) : null,
                    label: `Hari ${p.rec.umur_tanaman ?? '-'}`,
                    tinggi: p.tinggi,
                    berat: p.rec.berat_gram,
                    daun: p.rec.jumlah_daun,
                    isLast: idx === n - 1,
                };
            });

            if (actualEl) actualEl.setAttribute('d', coords.map((c, i) => `${i === 0 ? 'M' : 'L'} ${c.x} ${c.y}`).join(' '));
            const idealPts = coords.filter(c => c.iy !== null);
            if (idealEl) idealEl.setAttribute('d', idealPts.map((c, i) => `${i === 0 ? 'M' : 'L'} ${c.x} ${c.iy}`).join(' '));
            if (nodesEl) {
                nodesEl.innerHTML = coords.map(c => {
                    const tip = `${c.label}: ${formatNum(c.tinggi, 2)} cm${c.berat ? ' | ' + formatNum(c.berat, 1) + ' g' : ''}${c.daun ? ' | ' + c.daun + ' daun' : ''}`;
                    return c.isLast
                        ? `<circle cx="${c.x}" cy="${c.y}" r="6" fill="#0e5f38" stroke="#ffffff" stroke-width="2.5" filter="url(#nodeGlow)"><title>${esc(tip)}</title></circle>`
                        : `<circle cx="${c.x}" cy="${c.y}" r="5" fill="#ffffff" stroke="#10b981" stroke-width="3" filter="url(#nodeGlow)"><title>${esc(tip)}</title></circle>`;
                }).join('');
            }
            if (xAxisEl) {
                xAxisEl.innerHTML = coords.map(c =>
                    `<text x="${c.x}" y="285" text-anchor="middle" class="text-[11px] ${c.isLast ? 'fill-[#0e5f38] font-bold' : 'fill-gray-500 font-medium'}">${esc(c.label)} (${formatNum(c.tinggi, 1)} cm)</text>`
                ).join('');
            }
        }

        const lastRec = allRecords.length > 0 ? allRecords[allRecords.length - 1] : null;
        const meta = data.meta || {};
        const setEl = (id, t) => { const el = document.getElementById(id); if (el) el.textContent = t; };
        setEl('statChartHeight', lastRec && lastRec.tinggi_cm !== null ? `${formatNum(lastRec.tinggi_cm, 2)} cm (Hari ${lastRec.umur_tanaman ?? '-'})` : '-');
        setEl('statChartBiomass', lastRec ? `${formatNum(lastRec.berat_gram, 2)} g (${lastRec.jumlah_daun ?? '-'} daun)` : '-');
        setEl('statChartWater', lastRec ? `pH ${lastRec.ph_air ?? '-'} • EC ${lastRec.ec ?? '-'}` : '-');
    }

    function getFilteredLogs() {
        const q = (document.getElementById('batchSearchInput')?.value || '').toLowerCase().trim();
        const plantFilter = document.getElementById('bedengFilter')?.value || '';
        const faseFilter = document.getElementById('faseFilter')?.value || '';

        return growthLogs.filter(log => {
            if (currentTab === 'aktif' && !ACTIVE_STATUSES.includes(log.plant_status)) return false;
            if (plantFilter && String(log.plant_id) !== String(plantFilter)) return false;
            const hst = Number(log.umur_tanaman ?? -1);
            if (faseFilter === 'awal' && (hst < 0 || hst > 14)) return false;
            if (faseFilter === 'tengah' && (hst < 15 || hst > 25)) return false;
            if (faseFilter === 'panen' && hst < 26) return false;
            if (q) {
                const hay = `${log.kode_tanaman || ''} ${log.nama_tanaman || ''} ${log.varietas || ''} ${log.catatan || ''}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });
    }

    function renderTable() {
        const tbody = document.getElementById('batchTableBody');
        const infoEl = document.getElementById('tableInfo');
        const prevBtn = document.getElementById('btnPrevLog');
        const nextBtn = document.getElementById('btnNextLog');
        const pageBtns = document.getElementById('logPageButtons');
        if (!tbody) return;

        const filtered = getFilteredLogs();
        const total = filtered.length;
        const totalPages = Math.ceil(total / perPage) || 1;
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const start = (currentPage - 1) * perPage;
        const items = filtered.slice(start, start + perPage);

        if (items.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="py-8 text-center text-gray-400 text-xs">Tidak ada catatan pertumbuhan yang sesuai filter.</td></tr>';
        } else {
            tbody.innerHTML = items.map(log => `
                <tr class="hover:bg-gray-50/70 transition group">
                    <td class="py-4.5 pr-5 min-w-[175px]">
                        <div class="font-bold text-gray-900 whitespace-nowrap">${esc(displayPlantText(log))}</div>
                    </td>
                    <td class="py-4.5 px-5 min-w-[185px]">
                        <div class="font-medium text-gray-900 whitespace-nowrap">${esc(formatDateTimeId(log.tanggal_pengamatan))}</div>
                        <div class="text-[11px] font-semibold text-emerald-600 mt-1 whitespace-nowrap">Hari ke-${esc(log.umur_tanaman ?? '-')}</div>
                    </td>
                    <td class="py-4.5 px-5 min-w-[195px]">
                        <div class="font-bold text-emerald-700 whitespace-nowrap">${log.tinggi_cm !== null && log.tinggi_cm !== undefined ? formatNum(log.tinggi_cm, 2) + ' cm' : '-'} • ${log.berat_gram !== null && log.berat_gram !== undefined ? formatNum(log.berat_gram, 2) + ' g' : '-'}</div>
                        <div class="text-[11px] text-gray-400 mt-1 whitespace-nowrap">${esc(log.jumlah_daun ?? '-')} helai daun</div>
                    </td>
                    <td class="py-4.5 px-5 min-w-[230px]">
                        <div class="font-semibold text-gray-800 whitespace-nowrap">pH ${esc(log.ph_air ?? '-')} • EC ${esc(log.ec ?? '-')}</div>
                        <div class="text-[11px] text-gray-400 mt-1 truncate max-w-[220px]" title="${esc(log.catatan || '-')}">${esc(log.catatan || '-')}</div>
                    </td>
                    <td class="py-4.5 pl-5 min-w-[125px] text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-2 justify-end">
                            <button type="button" onclick="showLogDetail(${log.id})" class="p-1.5 text-gray-400 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition cursor-pointer" title="Detail">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </button>
                            <button type="button" onclick="editLog(${log.id})" class="p-1.5 text-gray-400 hover:text-blue-700 hover:bg-blue-50 rounded-lg transition cursor-pointer" title="Edit">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            <button type="button" onclick="deleteLog(${log.plant_id}, ${log.id})" class="p-1.5 text-gray-400 hover:text-red-700 hover:bg-red-50 rounded-lg transition cursor-pointer" title="Hapus">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                    </td>
                </tr>`
            ).join('');
        }

        if (infoEl) infoEl.textContent = `Menampilkan ${items.length} dari ${total} catatan pertumbuhan`;
        if (prevBtn) prevBtn.disabled = currentPage <= 1;
        if (nextBtn) nextBtn.disabled = currentPage >= totalPages;

        if (pageBtns) {
            pageBtns.innerHTML = '';
            for (let i = 1; i <= totalPages; i++) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = i;
                btn.className = i === currentPage
                    ? 'px-3 py-1.5 rounded-lg bg-[#0e5f38] text-white font-semibold transition cursor-pointer'
                    : 'px-3 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 transition cursor-pointer';
                btn.addEventListener('click', () => { currentPage = i; renderTable(); });
                pageBtns.appendChild(btn);
            }
        }
    }

    async function syncMonitoringFromApi() {
        try {
            const plRes = await apiRequest('/plants?per_page=100', { method: 'GET' });
            if (plRes?.ok && Array.isArray(plRes.json?.data)) {
                plantsData = plRes.json.data.filter(isNonDeletedPlant);
            }

            const newLogs = [];
            await Promise.all(plantsData.map(async plant => {
                const hRes = await apiRequest(`/plants/${plant.id}/growth-history`, { method: 'GET' });
                const records = hRes?.ok && Array.isArray(hRes.json?.data) ? hRes.json.data : [];
                const meta = hRes?.ok ? (hRes.json?.meta || {}) : {};
                plantCharts[plant.id] = { records, meta };
                records.forEach(r => {
                    newLogs.push({
                        ...r,
                        kode_tanaman: plant.kode_tanaman || '-',
                        nama_tanaman: plant.nama || 'Selada',
                        varietas: plant.varietas || '-',
                        plant_status: plant.status || 'pertumbuhan',
                        keterangan_tanaman: plant.keterangan || '-',
                    });
                });
            }));

            newLogs.sort((a, b) => String(b.tanggal_pengamatan || '').localeCompare(String(a.tanggal_pengamatan || '')) || (Number(b.id) - Number(a.id)));
            growthLogs = newLogs;

            updateCardsAndSelectors();
            renderTable();
            const selId = document.getElementById('chartBedengSelect')?.value || plantsData.find(isActivePlant)?.id;
            if (selId) renderSvgChartForPlant(selId);
        } catch (_) {
            // Gunakan hasil render SSR bila backend gagal dijangkau.
        }
    }

    window.updateChartData = async function () {
        const sel = document.getElementById('chartBedengSelect');
        if (!sel || !sel.value) return;
        const pid = sel.value;
        renderSvgChartForPlant(pid);
        try {
            const hRes = await apiRequest(`/plants/${pid}/growth-history`, { method: 'GET' });
            if (hRes?.ok) {
                plantCharts[pid] = {
                    records: hRes.json?.data || [],
                    meta: hRes.json?.meta || {},
                };
                renderSvgChartForPlant(pid);
            }
        } catch (_) {}
    };

    window.setPeriod = function (p) {
        currentPeriod = p;
        ['btnP7', 'btnP14', 'btnPFull'].forEach(id => {
            const b = document.getElementById(id);
            if (b) b.className = 'px-3 py-1 rounded-lg text-gray-600 hover:text-gray-900 transition font-medium cursor-pointer';
        });
        const activeId = p === 7 ? 'btnP7' : (p === 14 ? 'btnP14' : 'btnPFull');
        const activeBtn = document.getElementById(activeId);
        if (activeBtn) activeBtn.className = 'px-3 py-1 rounded-lg bg-white text-gray-900 font-semibold shadow-2xs border border-gray-200/80 transition cursor-pointer';

        const sel = document.getElementById('chartBedengSelect');
        if (sel && sel.value) renderSvgChartForPlant(sel.value);
    };

    window.setTabStatus = function (tab) {
        currentTab = tab;
        currentPage = 1;
        const tAct = document.getElementById('tabActive');
        const tFin = document.getElementById('tabFinished');
        if (tab === 'aktif') {
            tAct.className = 'px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#0e5f38] text-white shadow-xs transition cursor-pointer';
            tFin.className = 'px-3.5 py-1.5 rounded-lg text-xs font-semibold text-gray-600 hover:text-gray-900 transition cursor-pointer';
        } else {
            tFin.className = 'px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#0e5f38] text-white shadow-xs transition cursor-pointer';
            tAct.className = 'px-3.5 py-1.5 rounded-lg text-xs font-semibold text-gray-600 hover:text-gray-900 transition cursor-pointer';
        }
        renderTable();
    };

    function getLogFieldMap() {
        return {
            plant_id: document.getElementById('logPlantId'),
            tanggal_pengamatan: document.getElementById('logTanggal'),
            umur_tanaman: document.getElementById('logHst'),
            tinggi_cm: document.getElementById('logTinggi'),
            jumlah_daun: document.getElementById('logDaun'),
            berat_gram: document.getElementById('logBiomassa'),
            ph_air: document.getElementById('logPh'),
            ec: document.getElementById('logEc'),
            suhu_air: document.getElementById('logSuhuAir'),
            kelembapan_persen: document.getElementById('logKelembapan'),
            catatan: document.getElementById('logCatatan'),
        };
    }

    function showLogModalError(err) {
        const box = document.getElementById('logModalError');
        if (typeof window.hidaraRenderFormError === 'function') {
            window.hidaraRenderFormError(box, err, getLogFieldMap());
            return;
        }
        if (!box) return;
        const msg = typeof err === 'string' ? err : (err?.text || err?.message || '');
        if (!msg) { box.classList.add('hidden'); box.textContent = ''; return; }
        box.textContent = msg;
        box.classList.remove('hidden');
    }

    window.openLogModal = function (mode = 'tambah', log = null) {
        document.getElementById('logFormMode').value = mode;
        showLogModalError('');
        const plantSel = document.getElementById('logPlantId');
        const dtInput = document.getElementById('logTanggal');
        const btn = document.getElementById('btnSaveLog');
        btn.disabled = false;
        if (dtInput) {
            dtInput.max = toLocalInputValue(null);
        }

        if (mode === 'tambah') {
            document.getElementById('logModalTitle').textContent = 'Catat Pertumbuhan Harian';
            btn.textContent = 'Simpan Catatan';
            document.getElementById('editLogId').value = '';
            plantSel.disabled = false;
            const chartSel = document.getElementById('chartBedengSelect');
            if (chartSel?.value) plantSel.value = chartSel.value;
            document.getElementById('logTanggal').value = toLocalInputValue(null);
            document.getElementById('logHst').value = '';
            document.getElementById('logTinggi').value = '';
            document.getElementById('logDaun').value = '';
            document.getElementById('logBiomassa').value = '';
            document.getElementById('logPh').value = '6.0';
            document.getElementById('logEc').value = '1.2';
            document.getElementById('logSuhuAir').value = '22.0';
            document.getElementById('logKelembapan').value = '70';
            document.getElementById('logCatatan').value = '';
        } else {
            document.getElementById('logModalTitle').textContent = `Edit Catatan Hari ke-${log.umur_tanaman ?? ''} (${displayPlantText(log)})`;
            btn.textContent = 'Simpan Perubahan';
            document.getElementById('editLogId').value = log.id;
            plantSel.value = String(log.plant_id);
            plantSel.disabled = true;
            document.getElementById('logTanggal').value = toLocalInputValue(log.tanggal_pengamatan);
            document.getElementById('logHst').value = log.umur_tanaman ?? '';
            document.getElementById('logTinggi').value = log.tinggi_cm ?? '';
            document.getElementById('logDaun').value = log.jumlah_daun ?? '';
            document.getElementById('logBiomassa').value = log.berat_gram ?? '';
            document.getElementById('logPh').value = log.ph_air ?? '';
            document.getElementById('logEc').value = log.ec ?? '';
            document.getElementById('logSuhuAir').value = log.suhu_air ?? '';
            document.getElementById('logKelembapan').value = log.kelembapan_persen ?? '';
            document.getElementById('logCatatan').value = log.catatan || '';
        }

        document.getElementById('addLogModal').classList.remove('hidden');
    };

    window.openAddLogModal = function () { window.openLogModal('tambah'); };

    window.closeLogModal = function () {
        document.getElementById('addLogModal').classList.add('hidden');
    };

    window.handleSaveLog = async function (e) {
        e.preventDefault();
        const mode = document.getElementById('logFormMode').value;
        const plantId = document.getElementById('logPlantId').value;
        const dtRaw = document.getElementById('logTanggal').value;
        const hstRaw = document.getElementById('logHst').value;
        const tinggiRaw = document.getElementById('logTinggi').value;
        const daunRaw = document.getElementById('logDaun').value;
        const beratRaw = document.getElementById('logBiomassa').value;
        const phRaw = document.getElementById('logPh').value;
        const ecRaw = document.getElementById('logEc').value;
        const suhuAirRaw = document.getElementById('logSuhuAir').value;
        const lembapRaw = document.getElementById('logKelembapan').value;
        const catatan = document.getElementById('logCatatan').value.trim();
        const btn = document.getElementById('btnSaveLog');

        showLogModalError('');
        if (!plantId) {
            showLogModalError({ field: 'plant_id', label: 'Batch Tanaman', message: 'Pilih batch tanaman terlebih dahulu.' });
            return;
        }
        if (!dtRaw) {
            showLogModalError({ field: 'tanggal_pengamatan', label: 'Tanggal Pengamatan', message: 'Wajib diisi.' });
            return;
        }
        const parsedDt = new Date(dtRaw);
        if (Number.isNaN(parsedDt.getTime())) {
            showLogModalError({ field: 'tanggal_pengamatan', label: 'Tanggal Pengamatan', message: 'Format tanggal dan waktu tidak valid.' });
            return;
        }
        if (parsedDt.getTime() < new Date('2020-01-01T00:00:00').getTime()) {
            showLogModalError({ field: 'tanggal_pengamatan', label: 'Tanggal Pengamatan', message: 'Tanggal pengamatan terlalu lampau.' });
            return;
        }
        if (parsedDt.getTime() > Date.now() + 5 * 60000) {
            showLogModalError({ field: 'tanggal_pengamatan', label: 'Tanggal Pengamatan', message: 'Tanggal pengamatan tidak boleh melebihi waktu saat ini.' });
            return;
        }

        const parseOptionalNumber = (raw, field, label, { min = null, max = null, integer = false, unit = '' } = {}) => {
            if (raw === '' || raw === null || raw === undefined) return { ok: true, value: null };
            const num = integer ? Number(raw) : parseFloat(raw);
            if (!Number.isFinite(num) || (integer && !Number.isInteger(num))) {
                showLogModalError({ field, label, message: integer ? 'Harus berupa bilangan bulat.' : 'Harus berupa angka yang valid.' });
                return { ok: false };
            }
            if ((min !== null && num < min) || (max !== null && num > max)) {
                const suffix = unit ? ` ${unit}` : '';
                if (min !== null && max !== null) {
                    showLogModalError({ field, label, message: `Nilai tidak masuk akal (harus antara ${min} – ${max}${suffix}).` });
                } else if (min !== null) {
                    showLogModalError({ field, label, message: `Nilai minimal ${min}${suffix}.` });
                } else {
                    showLogModalError({ field, label, message: `Nilai maksimal ${max}${suffix}.` });
                }
                return { ok: false };
            }
            return { ok: true, value: num };
        };

        if (tinggiRaw === '') {
            showLogModalError({ field: 'tinggi_cm', label: 'Tinggi (cm)', message: 'Wajib diisi.' });
            return;
        }
        const hstCheck = parseOptionalNumber(hstRaw, 'umur_tanaman', 'Umur (Hari)', { min: 0, max: 120, integer: true, unit: 'hari' });
        if (!hstCheck.ok) return;
        const tinggiCheck = parseOptionalNumber(tinggiRaw, 'tinggi_cm', 'Tinggi (cm)', { min: 0.1, max: 100, unit: 'cm' });
        if (!tinggiCheck.ok) return;
        const daunCheck = parseOptionalNumber(daunRaw, 'jumlah_daun', 'Jumlah Daun', { min: 0, max: 200, integer: true, unit: 'helai' });
        if (!daunCheck.ok) return;
        const beratCheck = parseOptionalNumber(beratRaw, 'berat_gram', 'Berat (gram)', { min: 0, max: 5000, unit: 'gram' });
        if (!beratCheck.ok) return;
        const phCheck = parseOptionalNumber(phRaw, 'ph_air', 'pH Air', { min: 0, max: 14 });
        if (!phCheck.ok) return;
        const ecCheck = parseOptionalNumber(ecRaw, 'ec', 'EC (mS/cm)', { min: 0, max: 10, unit: 'mS/cm' });
        if (!ecCheck.ok) return;
        const suhuCheck = parseOptionalNumber(suhuAirRaw, 'suhu_air', 'Suhu Air (°C)', { min: 0, max: 50, unit: '°C' });
        if (!suhuCheck.ok) return;
        const lembapCheck = parseOptionalNumber(lembapRaw, 'kelembapan_persen', 'Kelembapan (%)', { min: 0, max: 100, unit: '%' });
        if (!lembapCheck.ok) return;

        const payload = {
            tanggal_pengamatan: dtRaw.length === 16 ? `${dtRaw}:00` : dtRaw,
            umur_tanaman: hstCheck.value,
            tinggi_cm: tinggiCheck.value,
            jumlah_daun: daunCheck.value,
            berat_gram: beratCheck.value,
            ph_air: phCheck.value,
            ec: ecCheck.value,
            suhu_air: suhuCheck.value,
            kelembapan_persen: lembapCheck.value,
            catatan: catatan || null,
        };

        btn.disabled = true;
        btn.textContent = 'Menyimpan...';

        try {
            const url = mode === 'tambah'
                ? `/plants/${plantId}/growth-records`
                : `/plants/${plantId}/growth-records/${document.getElementById('editLogId').value}`;
            const method = mode === 'tambah' ? 'POST' : 'PUT';
            const res = await apiRequest(url, { method, body: JSON.stringify(payload) });
            if (!res) return;

            if (res.ok) {
                await syncMonitoringFromApi();
                window.closeLogModal();
            } else {
                showLogModalError(extractApiError(res.json, 'Gagal menyimpan catatan pertumbuhan.'));
            }
        } catch (_) {
            showLogModalError('Tidak dapat terhubung ke layanan server. Silakan coba lagi.');
        } finally {
            btn.disabled = false;
            btn.textContent = mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Catatan';
        }
    };

    window.showLogDetail = function (logId) {
        const log = growthLogs.find(l => Number(l.id) === Number(logId));
        if (!log) return;
        document.getElementById('detailLogTitle').textContent = `Catatan ${displayPlantText(log)} (Hari ke-${log.umur_tanaman ?? '-'})`;
        document.getElementById('detailLogContent').innerHTML = `
            <div class="p-3 bg-gray-50 rounded-xl space-y-2">
                <div class="flex justify-between"><span class="text-gray-500">Tanaman:</span> <span class="font-bold text-gray-900">${esc(displayPlantText(log))}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Waktu:</span> <span class="font-medium text-gray-800">${esc(formatDateTimeId(log.tanggal_pengamatan))}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Tinggi / Daun / Berat:</span> <span class="font-bold text-emerald-700">${formatNum(log.tinggi_cm, 2)} cm · ${esc(log.jumlah_daun ?? '-')} daun · ${formatNum(log.berat_gram, 2)} g</span></div>
                <div class="flex justify-between"><span class="text-gray-500">pH / EC / PPM:</span> <span class="font-semibold text-gray-800">pH ${esc(log.ph_air ?? '-')} • EC ${esc(log.ec ?? '-')} (${esc(log.ppm_estimasi ?? '-')} ppm)</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Suhu Air / Kelembapan:</span> <span class="font-medium text-gray-800">${esc(log.suhu_air ?? '-')} °C · ${esc(log.kelembapan_persen ?? '-')}%</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Petugas:</span> <span class="font-medium text-gray-800">${esc(log.recorded_by_nama || 'Staf Kebun')}</span></div>
                <div class="pt-1 border-t border-gray-200"><span class="text-gray-500 block">Catatan:</span><span class="text-gray-800">${esc(log.catatan || '-')}</span></div>
            </div>`;
        document.getElementById('detailLogModal').classList.remove('hidden');
    };

    window.closeDetailLogModal = function () {
        document.getElementById('detailLogModal').classList.add('hidden');
    };

    window.editLog = function (logId) {
        const log = growthLogs.find(l => Number(l.id) === Number(logId));
        if (log) window.openLogModal('edit', log);
    };

    window.deleteLog = function (plantId, logId) {
        const log = growthLogs.find(l => Number(l.id) === Number(logId));
        const subject = log
            ? displayPlantText(log)
            : 'catatan pertumbuhan ini';

        window.hidaraConfirmDelete({
            title: 'Hapus Catatan Pertumbuhan?',
            prefix: 'Catatan pertumbuhan ',
            subject,
            onConfirm: async () => {
                try {
                    const res = await apiRequest(`/plants/${plantId}/growth-records/${logId}`, { method: 'DELETE' });
                    if (!res) return;
                    if (res.ok) {
                        await syncMonitoringFromApi();
                    }
                } catch (_) {}
            },
        });
    };

    window.exportSummary = function () {
        const rows = [
            ['Kode Tanaman', 'Nama', 'Varietas', 'Tanggal', 'Umur (Hari)', 'Tinggi (cm)', 'Daun', 'Berat (g)', 'pH', 'EC', 'Petugas', 'Catatan'],
            ...growthLogs.map(l => [
                l.kode_tanaman || '',
                l.nama_tanaman || '',
                l.varietas || '',
                l.tanggal_pengamatan || '',
                l.umur_tanaman ?? '',
                l.tinggi_cm ?? '',
                l.jumlah_daun ?? '',
                l.berat_gram ?? '',
                l.ph_air ?? '',
                l.ec ?? '',
                l.recorded_by_nama || '',
                l.catatan || '',
            ]),
        ];
        const csv = rows.map(r => r.map(v => `"${String(v ?? '').replace(/"/g, '""')}"`).join(',')).join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `monitoring-pertumbuhan-hidara-${new Date().toISOString().slice(0, 10)}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    };

    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('batchSearchInput')?.addEventListener('input', () => { currentPage = 1; renderTable(); });
        document.getElementById('bedengFilter')?.addEventListener('change', () => { currentPage = 1; renderTable(); });
        document.getElementById('faseFilter')?.addEventListener('change', () => { currentPage = 1; renderTable(); });
        document.getElementById('btnPrevLog')?.addEventListener('click', () => { if (currentPage > 1) { currentPage--; renderTable(); } });
        document.getElementById('btnNextLog')?.addEventListener('click', () => {
            const totalPages = Math.ceil(getFilteredLogs().length / perPage) || 1;
            if (currentPage < totalPages) { currentPage++; renderTable(); }
        });

        updateCardsAndSelectors();
        renderTable();
        const selId = document.getElementById('chartBedengSelect')?.value || plantsData.find(isActivePlant)?.id;
        if (selId) renderSvgChartForPlant(selId);
        syncMonitoringFromApi();
        window.addEventListener('pageshow', ev => {
            if (ev.persisted) {
                syncMonitoringFromApi();
            }
        });
    });
})();
</script>
@endpush
