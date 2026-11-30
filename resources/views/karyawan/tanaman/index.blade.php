@extends('layouts.karyawan', ['active' => 'tanaman'])

@section('title', 'Manajemen Tanaman')

@section('content')
@php
    $activeStatuses = ['pembibitan', 'pertumbuhan', 'siap_panen'];
    $activePlants = $metrics['active_plants'] ?? [];
    $plantLabel = static function (?array $plant): string {
        if (!$plant) {
            return 'Tanaman';
        }
        $nama = trim((string) ($plant['nama'] ?? ''));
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
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900 tracking-tight">Manajemen Tanaman</h1>
        </div>
        <div class="flex items-center gap-2 sm:gap-2.5 flex-wrap">
            <button type="button"
                    onclick="window.openUseStockModal()"
                    class="inline-flex items-center gap-2 px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs sm:text-[13px] font-semibold transition cursor-pointer active:scale-95 border border-amber-200/80 shadow-2xs">
                <span aria-hidden="true"
                      class="w-3.5 h-3.5 sm:w-4 sm:h-4 inline-block shrink-0 bg-current"
                      style="-webkit-mask-image: url('/icons/icon_box.png'); mask-image: url('/icons/icon_box.png'); -webkit-mask-size: contain; mask-size: contain; -webkit-mask-repeat: no-repeat; mask-repeat: no-repeat; -webkit-mask-position: center; mask-position: center;"></span>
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
                    onclick="openBatchModal('tambah')"
                    class="inline-flex items-center gap-2 px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-xl bg-[#0e5f38] hover:bg-[#0b4e2e] text-white text-xs sm:text-[13px] font-semibold shadow-xs hover:shadow transition cursor-pointer active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Tanaman</span>
            </button>
        </div>
    </div>

    {{-- Metric Cards (4 Cards) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4" data-scroll-grid>
        {{-- Card 1: Batch Aktif --}}
        <div class="bg-white rounded-xl border border-gray-100 p-3.5 sm:p-5 shadow-xs hover:shadow-sm transition">
            <div class="text-[10px] font-semibold tracking-wider text-gray-400 uppercase">BATCH AKTIF</div>
            <div class="mt-1.5 sm:mt-2 flex items-baseline gap-1 sm:gap-1.5 flex-wrap">
                <span id="statBatchAktif" class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">{{ $metrics['active_count'] ?? 0 }}</span>
                <span class="text-xs text-gray-500">Batch</span>
            </div>
            <div class="mt-2.5 sm:mt-3">
                <span id="statBatchSub1" class="text-[11px] font-semibold text-emerald-600">{{ $metrics['batch_sub1'] ?? '-' }}</span>
            </div>
        </div>

        {{-- Card 2: Populasi Ditanam --}}
        <div class="bg-white rounded-xl border border-gray-100 p-3.5 sm:p-5 shadow-xs hover:shadow-sm transition">
            <div class="text-[10px] font-semibold tracking-wider text-gray-400 uppercase">POPULASI DITANAM</div>
            <div class="mt-1.5 sm:mt-2 flex items-baseline gap-1 sm:gap-1.5 flex-wrap">
                <span id="statPopulasi" class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">{{ $metrics['populasi_value'] ?? '0' }}</span>
                <span id="statPopulasiUnit" class="text-xs text-gray-500">{{ $metrics['populasi_unit'] ?? 'Lubang' }}</span>
            </div>
            <div class="mt-2.5 sm:mt-3">
                <span id="statPopulasiSub1" class="text-[11px] font-semibold text-emerald-600">{{ $metrics['populasi_sub1'] ?? '0 Batch Aktif' }}</span>
            </div>
        </div>

        {{-- Card 3: Panen Terdekat --}}
        <div class="bg-white rounded-xl border border-gray-100 p-3.5 sm:p-5 shadow-xs hover:shadow-sm transition">
            <div class="text-[10px] font-semibold tracking-wider text-gray-400 uppercase">PANEN TERDEKAT</div>
            <div class="mt-1.5 sm:mt-2 flex items-baseline gap-1 sm:gap-1.5 flex-wrap">
                <span id="statSiapPanen" class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">{{ $metrics['panen_value'] ?? '-' }}</span>
                <span id="statSiapPanenUnit" class="text-xs text-gray-500">{{ $metrics['panen_unit'] ?? '' }}</span>
            </div>
            <div class="mt-2.5 sm:mt-3">
                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600 max-w-full">
                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                    </svg>
                    <span id="statSiapPanenSub1" class="truncate">{{ $metrics['panen_sub1'] ?? 'Belum Ada Jadwal' }}</span>
                </span>
            </div>
        </div>

        {{-- Card 4: Temuan Diagnosis --}}
        <div class="bg-white rounded-xl border border-gray-100 p-3.5 sm:p-5 shadow-xs hover:shadow-sm transition">
            <div class="text-[10px] font-semibold tracking-wider text-gray-400 uppercase">TEMUAN DIAGNOSIS</div>
            <div class="mt-1.5 sm:mt-2 flex items-baseline gap-1 sm:gap-1.5 flex-wrap">
                <span id="statDiagnosis" class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">{{ $metrics['diag_value'] ?? '0' }}</span>
                <span id="statDiagnosisUnit" class="text-xs text-gray-500">{{ $metrics['diag_unit'] ?? 'Kasus' }}</span>
            </div>
            <div class="mt-2.5 sm:mt-3">
                <span id="statDiagnosisSub1" class="text-[11px] font-semibold {{ !empty($metrics['diag_warn']) ? 'text-amber-600' : 'text-emerald-600' }}">{{ $metrics['diag_sub1'] ?? 'Belum Ada Diagnosis' }}</span>
            </div>
        </div>
    </div>

    {{-- Batch Table Section --}}
    <div id="tableSection" class="bg-white rounded-2xl border border-gray-100 p-5 sm:p-6 shadow-xs" data-scroll-reveal>
        {{-- Filter & Search Bar --}}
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
                           placeholder="Cari nama tanaman atau lokasi..."
                           class="w-full pl-10 pr-4 py-2 bg-[#f8fafc] border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38] transition">
                </div>

                {{-- Fase / Status Filter --}}
                <select id="faseFilter"
                        class="px-3 py-2 bg-[#f8fafc] border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38] transition cursor-pointer">
                    <option value="">Semua Fase</option>
                    <option value="pembibitan">Pembibitan</option>
                    <option value="pertumbuhan">Pertumbuhan</option>
                    <option value="siap_panen">Siap Panen</option>
                    <option value="dipanen">Dipanen</option>
                    <option value="mati">Mati</option>
                </select>
            </div>

            {{-- Status Tabs --}}
            <div class="flex items-center gap-1.5 p-1 bg-gray-100 rounded-xl self-start sm:self-auto shrink-0">
                <button type="button"
                        id="tabActive"
                        onclick="setTabStatus('aktif')"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#0e5f38] text-white shadow-xs transition cursor-pointer">
                    Aktif ({{ $metrics['active_count'] ?? 0 }})
                </button>
                <button type="button"
                        id="tabFinished"
                        onclick="setTabStatus('selesai')"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-semibold text-gray-600 hover:text-gray-900 transition cursor-pointer">
                    Panen / Selesai ({{ $metrics['finished_count'] ?? 0 }})
                </button>
            </div>
        </div>

        {{-- Table Container --}}
        <div class="overflow-x-auto -mx-5 sm:-mx-6 mt-2">
            <div class="inline-block min-w-full align-middle px-5 sm:px-6">
                <table class="min-w-full text-left text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider">
                            <th scope="col" class="py-4 pr-5 min-w-[185px] whitespace-nowrap">NAMA &amp; LOKASI TANAMAN</th>
                            <th scope="col" class="py-4 px-5 min-w-[205px] whitespace-nowrap">TANGGAL TANAM &amp; UMUR</th>
                            <th scope="col" class="py-4 px-5 min-w-[140px] whitespace-nowrap">FASE / STATUS</th>
                            <th scope="col" class="py-4 px-5 min-w-[195px] whitespace-nowrap">PERTUMBUHAN TERKINI</th>
                            <th scope="col" class="py-4 pl-5 min-w-[125px] text-right whitespace-nowrap">TINDAKAN</th>
                        </tr>
                    </thead>
                    <tbody id="batchTableBody" class="divide-y divide-gray-100 text-gray-700">
                        @forelse($activePlants as $p)
                            @php
                                $latest = is_array($p['latest_growth_record'] ?? null) ? $p['latest_growth_record'] : null;
                                $stLabel = ucwords(str_replace('_', ' ', (string) ($p['status'] ?? 'aktif')));
                            @endphp
                            <tr class="hover:bg-gray-50/70 transition group">
                                <td class="py-4.5 pr-5 min-w-[185px]">
                                    <div class="font-bold text-gray-900 whitespace-nowrap">{{ $plantLabel($p) }}</div>
                                    <div class="text-[11px] text-gray-400 mt-1 truncate max-w-[210px]" title="{{ $p['keterangan'] ?? '-' }}">{{ $p['keterangan'] ?? '-' }}</div>
                                </td>
                                <td class="py-4.5 px-5 min-w-[205px]">
                                    <div class="font-medium text-gray-900 whitespace-nowrap">{{ $p['tanggal_tanam'] ?? '-' }}</div>
                                    <div class="text-[11px] font-semibold text-emerald-600 mt-1 whitespace-nowrap">Umur {{ $p['umur_hari'] ?? 0 }} hari (Panen: {{ $p['tanggal_panen'] ?? '-' }})</div>
                                </td>
                                <td class="py-4.5 px-5 min-w-[140px] whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border bg-emerald-50 text-emerald-700 border-emerald-200 whitespace-nowrap">
                                        {{ $stLabel }}
                                    </span>
                                </td>
                                <td class="py-4.5 px-5 min-w-[195px]">
                                    @if($latest)
                                        <div class="font-bold text-emerald-700 whitespace-nowrap">{{ number_format((float) ($latest['tinggi_cm'] ?? 0), 2) }} cm • {{ number_format((float) ($latest['berat_gram'] ?? 0), 2) }} g</div>
                                        <div class="text-[11px] text-gray-400 mt-1 whitespace-nowrap">{{ $latest['jumlah_daun'] ?? '-' }} daun • pH {{ $latest['ph_air'] ?? '-' }}</div>
                                    @else
                                        <div class="font-medium text-gray-400 whitespace-nowrap">Belum ada catatan</div>
                                        <div class="text-[11px] text-gray-400 mt-1 whitespace-nowrap">0 catatan pertumbuhan</div>
                                    @endif
                                </td>
                                <td class="py-4.5 pl-5 min-w-[125px] text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2 justify-end">
                                        <button type="button" data-id="{{ $p['id'] }}" onclick="showDetail(this.dataset.id)" class="p-1.5 text-gray-400 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition cursor-pointer" title="Lihat Detail">Detail</button>
                                        <button type="button" data-id="{{ $p['id'] }}" onclick="editBatch(this.dataset.id)" class="p-1.5 text-gray-400 hover:text-blue-700 hover:bg-blue-50 rounded-lg transition cursor-pointer" title="Edit Data">Edit</button>
                                        <button type="button" data-id="{{ $p['id'] }}" onclick="deleteBatch(this.dataset.id)" class="p-1.5 text-gray-400 hover:text-red-700 hover:bg-red-50 rounded-lg transition cursor-pointer" title="Hapus">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-gray-400 text-xs">Belum ada batch tanaman terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Table Pagination & Info --}}
        <div class="mt-4 pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-gray-500">
            <div id="tableInfo">Menampilkan {{ count($activePlants) }} dari {{ count($plants ?? []) }} batch tanaman</div>
            <div class="flex items-center gap-1 self-center sm:self-auto">
                <button type="button" id="btnPrevBatch" class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                    Sebelumnya
                </button>
                <div id="batchPageButtons" class="flex items-center gap-1"></div>
                <button type="button" id="btnNextBatch" class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                    Berikutnya
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Tambah / Edit Data Tanaman --}}
<div id="addBatchModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-black/40 backdrop-blur-xs transition-opacity" onclick="closeBatchModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto p-4 flex items-center justify-center">
        <div class="relative bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-gray-100 text-left">
            <div class="flex items-center justify-between pb-4 border-b border-gray-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-emerald-50 flex items-center justify-center shrink-0">
                        <img src="/icons/icon_potted_plant.png" alt="Tambah Batch Tanaman" class="w-5 h-5 object-contain">
                    </div>
                    <h3 class="text-base font-bold text-gray-900" id="modal-title">Tambah Batch Tanaman Baru</h3>
                </div>
                <button type="button" onclick="closeBatchModal()" class="text-gray-400 hover:text-gray-700 p-1.5 rounded-lg transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form id="addBatchForm" onsubmit="handleSaveBatch(event)" novalidate class="mt-4 space-y-4">
                <input type="hidden" id="batchFormMode" value="tambah">
                <input type="hidden" id="editBatchId" value="">

                <div id="modalErrorBox" class="hidden bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium rounded-xl px-3.5 py-2.5"></div>

                <div>
                    <label for="modalNama" class="block text-xs font-semibold text-gray-700 mb-1">Nama Tanaman <span class="text-rose-500">*</span></label>
                    <input type="text" id="modalNama" required placeholder="Contoh: Selada Keriting" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="modalVarietas" class="block text-xs font-semibold text-gray-700 mb-1">Varietas</label>
                        <input type="text" id="modalVarietas" placeholder="Contoh: Selada Hijau Keriting" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                    </div>
                    <div>
                        <label for="modalStatus" class="block text-xs font-semibold text-gray-700 mb-1">Fase / Status <span class="text-rose-500">*</span></label>
                        <select id="modalStatus" required class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                            <option value="pembibitan">Pembibitan</option>
                            <option value="pertumbuhan">Pertumbuhan</option>
                            <option value="siap_panen">Siap Panen</option>
                            <option value="dipanen">Dipanen</option>
                            <option value="mati">Mati</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="modalTanggal" class="block text-xs font-semibold text-gray-700 mb-1">Tanggal Tanam <span class="text-rose-500">*</span></label>
                        <input type="date" id="modalTanggal" required class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                    </div>
                    <div>
                        <label for="modalTanggalPanen" class="block text-xs font-semibold text-gray-700 mb-1">Estimasi Panen</label>
                        <input type="date" id="modalTanggalPanen" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                    </div>
                </div>

                <div>
                    <label for="modalKeterangan" class="block text-xs font-semibold text-gray-700 mb-1">Keterangan / Lokasi Bedeng &amp; Jumlah Lubang</label>
                    <textarea id="modalKeterangan" rows="2" placeholder="Contoh: Rumah Kaca A - Rak 1 (120 lubang)" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]"></textarea>
                </div>

                <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeBatchModal()" class="px-4 py-2 rounded-xl text-xs font-semibold text-gray-600 hover:bg-gray-100 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="btnSaveBatch" class="px-4 py-2 rounded-xl bg-[#0e5f38] hover:bg-[#0b4e2e] text-white text-xs font-semibold transition cursor-pointer shadow-xs disabled:opacity-60">
                        Simpan Batch
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Detail Batch --}}
<div id="detailBatchModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-black/40 backdrop-blur-xs transition-opacity" onclick="closeDetailBatchModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto p-4 flex items-center justify-center">
        <div class="relative bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100 text-left">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <h3 class="text-base font-bold text-gray-900" id="detailTitle">Detail Batch Tanaman</h3>
                <button type="button" onclick="closeDetailBatchModal()" class="text-gray-400 hover:text-gray-700 p-1.5 rounded-lg transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div id="detailContent" class="py-4 space-y-3 text-xs sm:text-sm text-gray-700"></div>
            <div class="pt-3 border-t border-gray-100 flex justify-end">
                <button type="button" onclick="closeDetailBatchModal()" class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-semibold transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<div id="tanamanInitialData"
     class="hidden"
     data-be-api-url="{{ config('services.backend.url') ?? '' }}"
     data-plants="{{ json_encode($plants ?? [], JSON_UNESCAPED_UNICODE) ?: '[]' }}"
     data-diagnosis-stats="{{ json_encode($diagnosisStats ?? [], JSON_UNESCAPED_UNICODE) ?: '{}' }}"></div>

@include('karyawan.partials.use_stock_modal')

@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const initialDataEl = document.getElementById('tanamanInitialData');
    const configuredBeApiUrl = (initialDataEl?.dataset?.beApiUrl || '').trim();
    const apiHost = window.location.hostname === '127.0.0.1' ? '127.0.0.1' : 'localhost';
    const BE_API_URL = (configuredBeApiUrl || `http://${apiHost}:8000/api/v1`).replace(/\/+$/, '');
    const ACTIVE_STATUSES = ['pembibitan', 'pertumbuhan', 'siap_panen'];
    const DELETED_STATUSES = ['deleted', 'dihapus', 'nonaktif', 'inactive'];

    function isNonDeletedPlant(p) {
        if (!p || typeof p !== 'object') return false;
        const st = String(p.status || '').trim().toLowerCase();
        return !DELETED_STATUSES.includes(st);
    }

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
    let diagnosisStats = readInitialJson('diagnosisStats', {});
    let currentTab = 'aktif';
    let currentPage = 1;
    const perPage = 6;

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
            return window.hidaraParseApiError(json, fallback, { nama: 'Nama Tanaman' });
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

    function formatIntId(val) {
        return new Intl.NumberFormat('id-ID').format(Number(val) || 0);
    }

    function getTodayDateString() {
        const d = new Date(Date.now() - new Date().getTimezoneOffset() * 60000);
        return d.toISOString().split('T')[0];
    }

    function statusMeta(status) {
        const map = {
            pembibitan: { label: 'Pembibitan', cls: 'bg-blue-50 text-blue-700 border-blue-200' },
            pertumbuhan: { label: 'Pertumbuhan', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
            siap_panen: { label: 'Siap Panen', cls: 'bg-teal-50 text-teal-700 border-teal-200' },
            dipanen: { label: 'Dipanen', cls: 'bg-gray-100 text-gray-700 border-gray-200' },
            mati: { label: 'Mati', cls: 'bg-rose-50 text-rose-700 border-rose-200' },
        };
        return map[status] || { label: String(status || 'Aktif'), cls: 'bg-gray-100 text-gray-700 border-gray-200' };
    }

    function extractLubang(ket) {
        const m = String(ket || '').match(/(\d+)\s*lubang/i);
        return m ? Number(m[1]) : 0;
    }

    function updateMetricsAndFilters() {
        const active = plantsData.filter(p => ACTIVE_STATUSES.includes(p.status));
        const finished = plantsData.filter(p => !ACTIVE_STATUSES.includes(p.status));

        let totalLubang = 0;
        const phaseCounts = { pembibitan: 0, pertumbuhan: 0, siap_panen: 0 };
        let nearestDays = null;
        let nearestPlantName = null;
        let readyCount = 0;
        let readyPlantName = null;

        function displayPlantLabel(p) {
            if (!p) return 'Tanaman';
            const nama = String(p.nama || '').trim();
            if (nama) return nama;
            const kode = String(p.kode_tanaman || '').trim();
            return (kode && !/demo/i.test(kode)) ? kode : 'Tanaman';
        }

        active.forEach(p => {
            const lubang = extractLubang(p.keterangan);
            totalLubang += lubang;

            if (Object.prototype.hasOwnProperty.call(phaseCounts, p.status)) {
                phaseCounts[p.status]++;
            }

            if (p.hari_menuju_panen !== null && p.hari_menuju_panen !== undefined) {
                const d = Number(p.hari_menuju_panen);
                if (Number.isFinite(d)) {
                    const pName = displayPlantLabel(p);
                    if (d <= 0) {
                        readyCount++;
                        if (readyPlantName === null) {
                            readyPlantName = pName;
                        }
                    } else if (nearestDays === null || d < nearestDays) {
                        nearestDays = d;
                        nearestPlantName = pName;
                    }
                }
            }
        });

        const phaseParts = [];
        if (phaseCounts.pembibitan > 0) phaseParts.push(`${phaseCounts.pembibitan} Pembibitan`);
        if (phaseCounts.pertumbuhan > 0) phaseParts.push(`${phaseCounts.pertumbuhan} Pertumbuhan`);
        if (phaseCounts.siap_panen > 0) phaseParts.push(`${phaseCounts.siap_panen} Siap Panen`);

        const setEl = (id, text) => { const el = document.getElementById(id); if (el) el.textContent = text; };

        setEl('statBatchAktif', String(active.length));
        setEl('statBatchSub1', phaseParts.length > 0 ? phaseParts.join(' • ') : 'Belum ada batch aktif');

        setEl('statPopulasi', totalLubang > 0 ? formatIntId(totalLubang) : String(active.length));
        setEl('statPopulasiUnit', totalLubang > 0 ? 'Lubang' : 'Batch');
        setEl('statPopulasiSub1', `${active.length} Batch Aktif`);

        if (readyCount > 0) {
            setEl('statSiapPanen', String(readyCount));
            setEl('statSiapPanenUnit', 'Batch');
            setEl('statSiapPanenSub1', readyCount === 1 && readyPlantName ? `Siap Panen (${readyPlantName})` : 'Siap Panen Sekarang');
        } else if (nearestDays !== null) {
            setEl('statSiapPanen', String(nearestDays));
            setEl('statSiapPanenUnit', 'Hari Lagi');
            setEl('statSiapPanenSub1', nearestPlantName || 'Jadwal Terdekat');
        } else {
            setEl('statSiapPanen', '-');
            setEl('statSiapPanenUnit', '');
            setEl('statSiapPanenSub1', 'Belum Ada Jadwal');
        }

        const totalDiag = Number(diagnosisStats?.total || 0);
        const healthyCount = Number(diagnosisStats?.healthy_count ?? diagnosisStats?.stats_by_label?.Healthy ?? 0);
        const issueCount = Math.max(0, totalDiag - healthyCount);
        setEl('statDiagnosis', String(totalDiag > 0 ? issueCount : 0));
        setEl('statDiagnosisUnit', 'Kasus');
        const diagSubEl = document.getElementById('statDiagnosisSub1');
        if (diagSubEl) {
            if (totalDiag > 0) {
                diagSubEl.textContent = issueCount > 0
                    ? `Dari ${totalDiag} Total Diagnosis`
                    : `Semua ${totalDiag} Diagnosis Sehat`;
                diagSubEl.classList.toggle('text-amber-600', issueCount > 0);
                diagSubEl.classList.toggle('text-emerald-600', issueCount === 0);
            } else {
                diagSubEl.textContent = 'Belum Ada Diagnosis';
                diagSubEl.classList.remove('text-amber-600');
                diagSubEl.classList.add('text-emerald-600');
            }
        }

        const tabActive = document.getElementById('tabActive');
        const tabFinished = document.getElementById('tabFinished');
        if (tabActive) tabActive.textContent = `Aktif (${active.length})`;
        if (tabFinished) tabFinished.textContent = `Panen / Selesai (${finished.length})`;
    }

    function getFilteredPlants() {
        const q = (document.getElementById('batchSearchInput')?.value || '').toLowerCase().trim();
        const faseVal = document.getElementById('faseFilter')?.value || '';

        return plantsData.filter(p => {
            const isActive = ACTIVE_STATUSES.includes(p.status);
            if (currentTab === 'aktif' && !isActive) return false;
            if (currentTab === 'selesai' && isActive) return false;
            if (faseVal && p.status !== faseVal) return false;
            if (q) {
                const hay = `${p.nama || ''} ${p.varietas || ''} ${p.keterangan || ''}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });
    }

    function renderTable() {
        const tbody = document.getElementById('batchTableBody');
        const infoEl = document.getElementById('tableInfo');
        const prevBtn = document.getElementById('btnPrevBatch');
        const nextBtn = document.getElementById('btnNextBatch');
        const pageBtns = document.getElementById('batchPageButtons');
        if (!tbody) return;

        const filtered = getFilteredPlants();
        const total = filtered.length;
        const totalPages = Math.ceil(total / perPage) || 1;
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const start = (currentPage - 1) * perPage;
        const pageItems = filtered.slice(start, start + perPage);

        if (pageItems.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="py-8 text-center text-gray-400 text-xs">Tidak ada data batch tanaman yang sesuai filter.</td></tr>';
        } else {
            tbody.innerHTML = pageItems.map(p => {
                const st = statusMeta(p.status);
                const latest = p.latest_growth_record || null;
                const growthHtml = latest
                    ? `<div class="font-bold text-emerald-700 whitespace-nowrap">${formatNum(latest.tinggi_cm, 2)} cm • ${formatNum(latest.berat_gram, 2)} g</div>
                       <div class="text-[11px] text-gray-400 mt-1 whitespace-nowrap">${esc(latest.jumlah_daun ?? '-')} daun • pH ${esc(latest.ph_air ?? '-')}</div>`
                    : `<div class="font-medium text-gray-400 whitespace-nowrap">Belum ada catatan</div>
                       <div class="text-[11px] text-gray-400 mt-1 whitespace-nowrap">${esc(p.growth_record_count || 0)} catatan pertumbuhan</div>`;

                const rowLabel = (() => {
                    const nama = String(p.nama || '').trim();
                    if (nama) return nama;
                    const kode = String(p.kode_tanaman || '').trim();
                    return (kode && !/demo/i.test(kode)) ? kode : 'Tanaman';
                })();

                return `
                    <tr class="hover:bg-gray-50/70 transition group">
                        <td class="py-4.5 pr-5 min-w-[185px]">
                            <div class="font-bold text-gray-900 whitespace-nowrap">${esc(rowLabel)}</div>
                            <div class="text-[11px] text-gray-400 mt-1 truncate max-w-[210px]" title="${esc(p.keterangan || '-')}">${esc(p.keterangan || '-')}</div>
                        </td>
                        <td class="py-4.5 px-5 min-w-[205px]">
                            <div class="font-medium text-gray-900 whitespace-nowrap">${esc(p.tanggal_tanam || '-')}</div>
                            <div class="text-[11px] font-semibold text-emerald-600 mt-1 whitespace-nowrap">Umur ${esc(p.umur_hari ?? 0)} hari (Panen: ${esc(p.tanggal_panen || '-')})</div>
                        </td>
                        <td class="py-4.5 px-5 min-w-[140px] whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border whitespace-nowrap ${st.cls}">
                                ${esc(st.label)}
                            </span>
                        </td>
                        <td class="py-4.5 px-5 min-w-[195px]">${growthHtml}</td>
                        <td class="py-4.5 pl-5 min-w-[125px] text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2 justify-end">
                                <button type="button" onclick="showDetail(${p.id})" class="p-1.5 text-gray-400 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition cursor-pointer" title="Lihat Detail">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </button>
                                <button type="button" onclick="editBatch(${p.id})" class="p-1.5 text-gray-400 hover:text-blue-700 hover:bg-blue-50 rounded-lg transition cursor-pointer" title="Edit Data">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <button type="button" onclick="deleteBatch(${p.id})" class="p-1.5 text-gray-400 hover:text-red-700 hover:bg-red-50 rounded-lg transition cursor-pointer" title="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>`;
            }).join('');
        }

        if (infoEl) infoEl.textContent = `Menampilkan ${pageItems.length} dari ${total} batch tanaman`;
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
                btn.addEventListener('click', () => {
                    currentPage = i;
                    renderTable();
                });
                pageBtns.appendChild(btn);
            }
        }
    }

    async function syncPlantsFromApi() {
        try {
            const [plRes, diagRes] = await Promise.all([
                apiRequest('/plants?per_page=100', { method: 'GET' }),
                apiRequest('/diagnosis/stats', { method: 'GET' }),
            ]);

            if (plRes?.ok && Array.isArray(plRes.json?.data)) {
                plantsData = plRes.json.data.filter(isNonDeletedPlant);
            }
            if (diagRes?.ok && diagRes.json?.data) {
                diagnosisStats = diagRes.json.data;
            }

            updateMetricsAndFilters();
            renderTable();
        } catch (_) {
            // Pertahankan data SSR bila backend sementara tidak dapat dijangkau.
        }
    }

    window.setTabStatus = function (status) {
        currentTab = status;
        currentPage = 1;
        const tabActive = document.getElementById('tabActive');
        const tabFinished = document.getElementById('tabFinished');
        if (status === 'aktif') {
            tabActive.className = 'px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#0e5f38] text-white shadow-xs transition cursor-pointer';
            tabFinished.className = 'px-3.5 py-1.5 rounded-lg text-xs font-semibold text-gray-600 hover:text-gray-900 transition cursor-pointer';
        } else {
            tabFinished.className = 'px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#0e5f38] text-white shadow-xs transition cursor-pointer';
            tabActive.className = 'px-3.5 py-1.5 rounded-lg text-xs font-semibold text-gray-600 hover:text-gray-900 transition cursor-pointer';
        }
        renderTable();
    };

    function getBatchFieldMap() {
        return {
            nama: document.getElementById('modalNama'),
            varietas: document.getElementById('modalVarietas'),
            status: document.getElementById('modalStatus'),
            tanggal_tanam: document.getElementById('modalTanggal'),
            tanggal_panen: document.getElementById('modalTanggalPanen'),
            keterangan: document.getElementById('modalKeterangan'),
        };
    }

    function showModalError(err) {
        const box = document.getElementById('modalErrorBox');
        if (typeof window.hidaraRenderFormError === 'function') {
            window.hidaraRenderFormError(box, err, getBatchFieldMap());
            return;
        }
        if (!box) return;
        const msg = typeof err === 'string' ? err : (err?.text || err?.message || '');
        if (!msg) {
            box.classList.add('hidden');
            box.textContent = '';
            return;
        }
        box.textContent = msg;
        box.classList.remove('hidden');
    }

    window.openBatchModal = function (mode, plant = null) {
        document.getElementById('batchFormMode').value = mode;
        showModalError('');
        const btn = document.getElementById('btnSaveBatch');
        btn.disabled = false;

        if (mode === 'tambah') {
            document.getElementById('modal-title').textContent = 'Tambah Batch Tanaman Baru';
            btn.textContent = 'Simpan Batch';
            document.getElementById('editBatchId').value = '';
            document.getElementById('modalNama').value = 'Selada Keriting';
            document.getElementById('modalVarietas').value = '';
            document.getElementById('modalStatus').value = 'pembibitan';
            document.getElementById('modalTanggal').value = getTodayDateString();
            document.getElementById('modalTanggalPanen').value = '';
            document.getElementById('modalKeterangan').value = '';
        } else {
            document.getElementById('modal-title').textContent = `Edit Tanaman ${plant.nama || ''}`;
            btn.textContent = 'Simpan Perubahan';
            document.getElementById('editBatchId').value = plant.id;
            document.getElementById('modalNama').value = plant.nama || '';
            document.getElementById('modalVarietas').value = plant.varietas || '';
            document.getElementById('modalStatus').value = plant.status || 'pertumbuhan';
            document.getElementById('modalTanggal').value = plant.tanggal_tanam || getTodayDateString();
            document.getElementById('modalTanggalPanen').value = plant.tanggal_panen || '';
            document.getElementById('modalKeterangan').value = plant.keterangan || '';
        }

        document.getElementById('addBatchModal').classList.remove('hidden');
    };

    window.closeBatchModal = function () {
        document.getElementById('addBatchModal').classList.add('hidden');
    };

    window.handleSaveBatch = async function (e) {
        e.preventDefault();
        const mode = document.getElementById('batchFormMode').value;
        const editId = document.getElementById('editBatchId').value;
        const nama = document.getElementById('modalNama').value.trim();
        const varietas = document.getElementById('modalVarietas').value.trim();
        const statusVal = document.getElementById('modalStatus').value;
        const tanggal = document.getElementById('modalTanggal').value;
        const tanggalPanen = document.getElementById('modalTanggalPanen').value;
        const keterangan = document.getElementById('modalKeterangan').value.trim();
        const btn = document.getElementById('btnSaveBatch');

        showModalError('');
        if (!nama || nama.length < 2) {
            showModalError({ field: 'nama', label: 'Nama Tanaman', message: 'Minimal 2 karakter.' });
            return;
        }
        if (!statusVal) {
            showModalError({ field: 'status', label: 'Fase / Status', message: 'Wajib dipilih.' });
            return;
        }
        if (!tanggal) {
            showModalError({ field: 'tanggal_tanam', label: 'Tanggal Tanam', message: 'Wajib diisi.' });
            return;
        }
        if (tanggalPanen && tanggalPanen < tanggal) {
            showModalError({ field: 'tanggal_panen', label: 'Estimasi Panen', message: 'Tidak boleh lebih awal dari Tanggal Tanam.' });
            return;
        }

        const existingPlant = mode === 'edit'
            ? plantsData.find(b => Number(b.id) === Number(editId))
            : null;
        const payload = {
            nama,
            varietas: varietas || null,
            kode_tanaman: existingPlant?.kode_tanaman || null,
            tanggal_tanam: tanggal || getTodayDateString(),
            tanggal_panen: tanggalPanen || null,
            status: statusVal,
            keterangan: keterangan || null,
        };

        btn.disabled = true;
        btn.textContent = 'Menyimpan...';

        try {
            const url = mode === 'tambah' ? '/plants' : `/plants/${editId}`;
            const method = mode === 'tambah' ? 'POST' : 'PUT';
            const res = await apiRequest(url, { method, body: JSON.stringify(payload) });
            if (!res) return;

            if (res.ok) {
                await syncPlantsFromApi();
                window.closeBatchModal();
                if (!ACTIVE_STATUSES.includes(statusVal)) {
                    window.setTabStatus('selesai');
                } else {
                    window.setTabStatus('aktif');
                }
            } else {
                showModalError(extractApiError(res.json, 'Gagal menyimpan data tanaman.'));
            }
        } catch (_) {
            showModalError('Tidak dapat terhubung ke layanan server. Silakan coba lagi.');
        } finally {
            btn.disabled = false;
            btn.textContent = mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Batch';
        }
    };

    function renderDetailHtml(p) {
        const st = statusMeta(p.status);
        const latest = p.latest_growth_record || null;
        const growthSection = latest
            ? `<div class="p-3 bg-emerald-50/70 border border-emerald-100 rounded-xl space-y-1.5">
                    <div class="text-[11px] font-bold text-emerald-800 uppercase">Catatan Pertumbuhan Terbaru (Hari ke-${esc(latest.umur_tanaman ?? '-')})</div>
                    <div class="flex justify-between text-xs"><span class="text-gray-600">Tinggi / Daun / Berat:</span> <span class="font-semibold text-gray-900">${formatNum(latest.tinggi_cm, 2)} cm • ${esc(latest.jumlah_daun ?? '-')} daun • ${formatNum(latest.berat_gram, 2)} g</span></div>
                    <div class="flex justify-between text-xs"><span class="text-gray-600">pH / EC / Suhu Air:</span> <span class="font-semibold text-gray-900">pH ${esc(latest.ph_air ?? '-')} • EC ${esc(latest.ec ?? '-')} • ${esc(latest.suhu_air ?? '-')} °C</span></div>
                    <div class="flex justify-between text-xs"><span class="text-gray-600">Suhu / Kelembapan:</span> <span class="font-medium text-gray-800">${esc(latest.suhu_c ?? '-')} °C • ${esc(latest.kelembapan_persen ?? '-')}%</span></div>
                    <div class="text-[11px] text-gray-500 pt-1">Catatan (${esc(latest.recorded_by_nama || 'Staf')}): ${esc(latest.catatan || '-')}</div>
               </div>`
            : `<div class="p-3 bg-gray-50 rounded-xl text-xs text-gray-400">Belum ada catatan pertumbuhan untuk batch ini.</div>`;

        const detailLabel = (() => {
            const nama = String(p.nama || '').trim();
            if (nama) return nama;
            const kode = String(p.kode_tanaman || '').trim();
            return (kode && !/demo/i.test(kode)) ? kode : 'Tanaman';
        })();

        return `
            <div class="p-3 bg-gray-50 rounded-xl space-y-2">
                <div class="flex justify-between"><span class="text-gray-500">Tanaman:</span> <span class="font-bold text-gray-900">${esc(detailLabel)}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Tanggal Tanam:</span> <span class="font-medium text-gray-800">${esc(p.tanggal_tanam || '-')}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Umur / Perkiraan Panen:</span> <span class="font-bold text-emerald-600">${esc(p.umur_hari ?? 0)} Hari / ${esc(p.tanggal_panen || '-')}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Status Fase:</span> <span class="font-semibold text-gray-800">${esc(st.label)}</span></div>
                <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Lokasi / Ket.:</span> <span class="font-medium text-gray-800 text-right">${esc(p.keterangan || '-')}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Dicatat Oleh:</span> <span class="font-medium text-gray-800">${esc(p.created_by_nama || '-')}</span></div>
            </div>
            ${growthSection}
        `;
    }

    window.showDetail = async function (id) {
        const cached = plantsData.find(b => Number(b.id) === Number(id));
        const contentEl = document.getElementById('detailContent');
        const titleEl = document.getElementById('detailTitle');
        const labelTitle = (pl) => {
            const nama = String(pl?.nama || '').trim();
            if (nama) return nama;
            const kode = String(pl?.kode_tanaman || '').trim();
            return (kode && !/demo/i.test(kode)) ? kode : 'Tanaman';
        };
        if (cached) {
            if (titleEl) titleEl.textContent = `Detail ${labelTitle(cached)}`;
            if (contentEl) contentEl.innerHTML = renderDetailHtml(cached);
            document.getElementById('detailBatchModal').classList.remove('hidden');
        }

        try {
            const res = await apiRequest(`/plants/${id}`, { method: 'GET' });
            if (res?.ok && res.json?.data) {
                const detail = res.json.data;
                if (titleEl) titleEl.textContent = `Detail ${labelTitle(detail)}`;
                if (contentEl) contentEl.innerHTML = renderDetailHtml(detail);
            }
        } catch (_) {
            // Gunakan cache jika request detail gagal.
        }
    };

    window.closeDetailBatchModal = function () {
        document.getElementById('detailBatchModal').classList.add('hidden');
    };

    window.editBatch = function (id) {
        const plant = plantsData.find(b => Number(b.id) === Number(id));
        if (plant) window.openBatchModal('edit', plant);
    };

    window.deleteBatch = function (id) {
        const plant = plantsData.find(b => Number(b.id) === Number(id));
        if (!plant) return;
        const delLabel = plant.nama || ((plant.kode_tanaman && !/demo/i.test(plant.kode_tanaman)) ? plant.kode_tanaman : 'Tanaman');

        window.hidaraConfirmDelete({
            title: 'Hapus Data Tanaman?',
            prefix: 'Data tanaman ',
            subject: delLabel,
            onConfirm: async () => {
                try {
                    const res = await apiRequest(`/plants/${id}`, { method: 'DELETE' });
                    if (!res) return;
                    if (res.ok) {
                        await syncPlantsFromApi();
                    }
                } catch (_) {}
            },
        });
    };

    window.exportSummary = function () {
        const rows = [
            ['Kode Tanaman', 'Nama', 'Varietas', 'Status', 'Tanggal Tanam', 'Umur (Hari)', 'Tanggal Panen', 'Tinggi Terkini (cm)', 'Berat Terkini (g)', 'Keterangan'],
            ...plantsData.map(p => [
                p.kode_tanaman || '',
                p.nama || '',
                p.varietas || '',
                p.status || '',
                p.tanggal_tanam || '',
                p.umur_hari ?? 0,
                p.tanggal_panen || '',
                p.latest_growth_record?.tinggi_cm ?? '',
                p.latest_growth_record?.berat_gram ?? '',
                p.keterangan || '',
            ]),
        ];
        const csv = rows.map(r => r.map(v => `"${String(v ?? '').replace(/"/g, '""')}"`).join(',')).join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `manajemen-tanaman-hidara-${getTodayDateString()}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    };

    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('batchSearchInput')?.addEventListener('input', () => { currentPage = 1; renderTable(); });
        document.getElementById('faseFilter')?.addEventListener('change', () => { currentPage = 1; renderTable(); });
        document.getElementById('btnPrevBatch')?.addEventListener('click', () => {
            if (currentPage > 1) { currentPage--; renderTable(); }
        });
        document.getElementById('btnNextBatch')?.addEventListener('click', () => {
            const totalPages = Math.ceil(getFilteredPlants().length / perPage) || 1;
            if (currentPage < totalPages) { currentPage++; renderTable(); }
        });

        updateMetricsAndFilters();
        renderTable();
        syncPlantsFromApi();
        window.addEventListener('pageshow', ev => {
            if (ev.persisted) {
                syncPlantsFromApi();
            }
        });
    });
})();
</script>
@endpush
