@extends('layouts.karyawan', ['active' => 'diagnosis'])

@section('title', 'Diagnosis Penyakit')

@section('content')
<div class="space-y-6 max-w-7xl mx-auto pb-12">
    {{-- Header Section --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900 tracking-tight">Diagnosis Penyakit &amp; Kondisi Nutrisi Selada</h1>
        </div>
        <div class="flex items-center gap-2 sm:gap-2.5 flex-wrap">
            <button type="button"
                    onclick="exportDiagnosisCsv()"
                    class="inline-flex items-center gap-2 px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl bg-[#eef4f8] hover:bg-[#e2edf5] text-slate-700 text-xs sm:text-[13px] font-semibold transition cursor-pointer active:scale-95 border border-slate-200/70 shadow-2xs">
                <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Unduh Laporan</span>
            </button>
        </div>
    </div>

    @if(!empty($apiError))
        <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs sm:text-sm text-amber-800 flex items-center justify-between gap-3">
            <span>{{ $apiError }}</span>
            <span class="font-semibold text-[11px] uppercase tracking-wider">Koneksi Terganggu</span>
        </div>
    @endif

    {{-- Main Two-Column Layout (Upload & Diagnosis Result) --}}
    <div id="uploadCitraSection" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column: Upload Foto Daun (5 cols) --}}
        <div class="lg:col-span-5 bg-white rounded-2xl border border-gray-100 p-5 sm:p-6 shadow-xs" data-scroll-reveal="left">
            <h2 class="text-base font-bold text-gray-900 tracking-tight">Unggah Foto Daun</h2>
            <form id="svmForm" onsubmit="handleRunSvm(event)" novalidate class="mt-4 space-y-4">
                <div id="svmFormError" class="hidden rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"></div>

                {{-- Upload / Camera Area --}}
                <div id="svmDropzone"
                     class="border-2 border-dashed border-emerald-200/90 rounded-2xl p-4 sm:p-5 bg-emerald-50/20 text-center hover:bg-emerald-50/40 transition cursor-pointer"
                     onclick="openStoragePicker()">
                    <div id="svmUploadPreviewWrap" class="hidden relative mb-3 rounded-xl overflow-hidden border border-emerald-200 shadow-2xs">
                        <img id="svmUploadPreviewImg" src="/images/beds/bed_a01.jpg" alt="Pratinjau Foto Daun" class="w-full h-44 mx-auto object-cover block">
                        <div id="svmScanOverlay" class="hidden absolute inset-0 bg-emerald-950/35 backdrop-blur-[1px] pointer-events-none">
                            <div class="diag-scan-grid absolute inset-0"></div>
                            <div class="diag-scan-line"></div>
                            <div class="absolute inset-x-0 bottom-2.5 flex justify-center">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-gray-950/75 text-emerald-300 text-[11px] font-semibold tracking-wide border border-emerald-400/30">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                    Memindai daun...
                                </span>
                            </div>
                        </div>
                    </div>
                    <div id="svmUploadIcon" class="w-12 h-12 mx-auto rounded-2xl bg-emerald-100 text-[#0e5f38] flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <circle cx="12" cy="13" r="3" stroke-width="2"/>
                        </svg>
                    </div>
                    <h3 id="svmUploadTitle" class="text-sm font-bold text-gray-900 mt-3">Ambil atau Pilih Foto Daun</h3>
                    <p id="svmFileNameLabel" class="text-xs text-gray-500 mt-1">JPG atau PNG &bull; Maks. 5 MB</p>

                    <div class="mt-4 grid grid-cols-2 gap-2" onclick="event.stopPropagation()">
                        <button type="button"
                                onclick="openCameraPicker()"
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-[#0e5f38] hover:bg-[#0b4e2e] text-white text-xs font-semibold transition cursor-pointer active:scale-95 shadow-2xs">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <circle cx="12" cy="13" r="3" stroke-width="2"/>
                            </svg>
                            <span>Buka Kamera</span>
                        </button>
                        <button type="button"
                                onclick="openStoragePicker()"
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 text-xs font-semibold transition cursor-pointer active:scale-95">
                            <svg class="w-4 h-4 shrink-0 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                            </svg>
                            <span>Upload</span>
                        </button>
                    </div>
                </div>

                <input type="file" id="svmCameraInput" class="hidden" accept="image/*" capture="environment" onchange="handleSvmImageUploaded(event)">
                <input type="file" id="svmFileInput" class="hidden" accept=".jpg,.jpeg,.png,image/jpeg,image/png" onchange="handleSvmImageUploaded(event)">

                {{-- Form Fields --}}
                <div>
                    <label for="svmBedeng" class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1">Tanaman</label>
                    <select id="svmBedeng" required class="w-full px-3 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38] transition cursor-pointer">
                        @forelse(($activePlants ?? $plants) as $p)
                            @php
                                $selNama = trim((string) ($p['nama'] ?? ''));
                                $selKode = trim((string) ($p['kode_tanaman'] ?? ''));
                                $selLabel = $selNama !== '' ? $selNama : (($selKode !== '' && stripos($selKode, 'demo') === false) ? $selKode : 'Selada');
                            @endphp
                            <option value="{{ $p['id'] }}">{{ $selLabel }}</option>
                        @empty
                            <option value="">Belum ada tanaman</option>
                        @endforelse
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1">Waktu Pengambilan</label>
                    <input type="text" id="svmTanggal" readonly value="" class="w-full px-3 py-2 bg-gray-100 border border-gray-200 rounded-xl text-xs text-gray-700">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1">Catatan Gejala (Opsional)</label>
                    <input type="text" id="svmCatatan" placeholder="Contoh: Tepi daun muda sedikit mengering..." class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                </div>

                {{-- Action Buttons --}}
                <div class="pt-1 flex items-center gap-2.5">
                    <button type="button"
                            onclick="resetSvmForm()"
                            class="w-1/3 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold transition cursor-pointer">
                        Reset Foto
                    </button>
                    <button type="submit"
                            id="btnRunSvm"
                            class="w-2/3 py-2.5 rounded-xl bg-[#0e5f38] hover:bg-[#0b4e2e] text-white text-xs font-semibold shadow-xs flex items-center justify-center gap-2 transition cursor-pointer active:scale-95">
                        <span>Periksa &amp; Simpan</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Right Column: Simple & Modern Diagnosis Result Card (Desktop Only - Mobile uses Popup) --}}
        <div class="hidden lg:block lg:col-span-7 bg-white rounded-2xl border border-gray-100 p-5 sm:p-6 shadow-xs" data-scroll-reveal="right">
            {{-- Empty State --}}
            <div id="diagEmptyState" class="py-12 px-4 text-center">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-50 text-[#0e5f38] flex items-center justify-center">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h2 class="mt-4 text-base font-bold text-gray-900 tracking-tight">Belum Ada Hasil Diagnosis</h2>
                <p class="mt-1 text-xs text-gray-500 max-w-sm mx-auto">Ambil foto daun melalui kamera atau unggah dari penyimpanan untuk melihat kondisi tanaman.</p>
            </div>

            {{-- Photo Scanning Animation State --}}
            <div id="diagScanningState" class="hidden py-6 sm:py-8 px-2 text-center">
                <div class="relative w-full max-w-sm mx-auto h-52 sm:h-56 rounded-2xl overflow-hidden border border-emerald-200 bg-gray-950 shadow-sm">
                    <img id="diagScanPreviewImg" src="/images/beds/bed_a01.jpg" alt="Memindai Foto Daun" class="w-full h-full object-cover opacity-85">
                    <div class="diag-scan-grid absolute inset-0"></div>
                    <div class="absolute inset-0 bg-gradient-to-b from-emerald-950/25 via-transparent to-emerald-950/45 pointer-events-none"></div>
                    <span class="absolute top-3 left-3 w-5 h-5 border-t-2 border-l-2 border-emerald-400 rounded-tl-md"></span>
                    <span class="absolute top-3 right-3 w-5 h-5 border-t-2 border-r-2 border-emerald-400 rounded-tr-md"></span>
                    <span class="absolute bottom-3 left-3 w-5 h-5 border-b-2 border-l-2 border-emerald-400 rounded-bl-md"></span>
                    <span class="absolute bottom-3 right-3 w-5 h-5 border-b-2 border-r-2 border-emerald-400 rounded-br-md"></span>
                    <div class="diag-scan-line"></div>
                </div>
                <div class="mt-5 inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-emerald-50 border border-emerald-200/80 text-[#0e5f38]">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="diag-pulse-ring absolute inline-flex h-full w-full rounded-full bg-emerald-500"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-600"></span>
                    </span>
                    <span class="text-xs font-bold tracking-tight">Sedang Mendiagnosis Foto Daun...</span>
                </div>
                <p class="mt-2 text-xs text-gray-500 max-w-xs mx-auto">Memeriksa kondisi warna daun dan menyiapkan saran penanganan.</p>
            </div>

            {{-- Active Result Content --}}
            <div id="diagResultContent" class="hidden space-y-5">
                {{-- Hero Summary: Leaf Photo + Primary Status --}}
                <div class="flex flex-col sm:flex-row sm:items-center gap-4 pb-5 border-b border-gray-100">
                    <button type="button"
                            onclick="openActiveDiagnosisModal()"
                            class="relative w-full sm:w-28 h-44 sm:h-28 rounded-2xl overflow-hidden bg-gray-100 border border-gray-200/80 shrink-0 group cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/30"
                            title="Perbesar foto daun">
                        <img id="diagResImage" src="/images/beds/bed_a01.jpg" onerror="this.onerror=null;this.src='/images/beds/bed_a01.jpg';" alt="Foto Daun" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        <span class="absolute bottom-2 right-2 w-7 h-7 rounded-lg bg-black/55 text-white flex items-center justify-center backdrop-blur-xs opacity-90 group-hover:opacity-100 transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m3-3H7"/>
                            </svg>
                        </span>
                    </button>

                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex flex-wrap items-center gap-2">
                                <div id="diagResBadge" class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-[#e8f8f1] text-[#0e5f38] border border-[#d2f3e4]">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    <span>Sehat</span>
                                </div>
                                <div id="diagResNutBadge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <span>Nutrisi Optimal</span>
                                </div>
                            </div>
                            <button type="button"
                                    onclick="openActiveDiagnosisModal()"
                                    class="text-xs font-semibold text-[#0e5f38] hover:text-[#0b4e2e] transition cursor-pointer">
                                Detail Lengkap &rarr;
                            </button>
                        </div>
                        <h2 id="diagResPlant" class="text-lg sm:text-xl font-bold text-gray-900 tracking-tight truncate">-</h2>
                        <p id="diagResMeta" class="text-xs text-gray-500">-</p>
                    </div>
                </div>

                {{-- Low-Confidence / Spot Verification Warning --}}
                <div id="diagCardWarning" class="hidden rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900 flex items-start gap-2.5">
                    <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86l-7.4 12.84A2 2 0 004.62 19.7h14.76a2 2 0 001.73-3l-7.4-12.84a2 2 0 00-3.42 0z"/>
                    </svg>
                    <div class="space-y-0.5 min-w-0">
                        <span class="font-bold block text-amber-900">Peringatan Verifikasi AI</span>
                        <p id="diagCardWarningText" class="text-[11.5px] text-amber-800 leading-relaxed"></p>
                    </div>
                </div>

                {{-- Clean 2-Column Info --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="p-4 bg-[#f8fafc] rounded-2xl border border-gray-100">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 block">Deteksi Kondisi Nutrisi</span>
                        <div id="diagCardNutrition" class="text-xs sm:text-[13px] font-medium text-gray-800 mt-2 leading-relaxed space-y-2.5">-</div>
                    </div>

                    <div class="p-4 bg-[#f8fafc] rounded-2xl border border-gray-100">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 block">Gejala &amp; Catatan</span>
                        <div id="diagCardDisease" class="text-xs sm:text-[13px] font-medium text-gray-800 mt-2 leading-relaxed space-y-2.5">-</div>
                    </div>
                </div>

                {{-- Actionable Recommendation Callout + Stock Matching --}}
                <div id="diagRecBox" class="p-4 sm:p-5 rounded-2xl bg-emerald-50/60 border border-emerald-100 space-y-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-[#0e5f38] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                            </svg>
                            <span class="text-xs font-bold text-gray-900">Saran Penanganan</span>
                        </div>
                        <div id="diagCardRecommendation" class="text-xs sm:text-[13px] text-gray-700 mt-2.5 leading-relaxed">-</div>
                    </div>
                    <div id="diagCardStockWrap" class="pt-3 border-t border-emerald-200/60 hidden">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-700 block mb-2">Rekomendasi Barang</span>
                        <div id="diagCardStockList" class="bg-white/90 rounded-xl border border-gray-100 divide-y divide-gray-100 overflow-hidden"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- History Table Section: Riwayat Diagnosis --}}
    <div class="bg-white rounded-2xl border border-gray-100 p-5 sm:p-6 shadow-xs" data-scroll-reveal>
        <div class="pb-4">
            <h2 class="text-base font-bold text-gray-900 tracking-tight">Riwayat Diagnosis</h2>
        </div>

        {{-- Filters Bar --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 pb-5 border-b border-gray-100">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1">
                <div class="relative flex-1 min-w-[180px]">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text"
                           id="svmSearchInput"
                           placeholder="Cari tanaman, penyakit, nutrisi, gejala..."
                           class="w-full pl-10 pr-4 py-2 bg-[#f8fafc] border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38] transition">
                </div>

                <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 shrink-0 flex-wrap">
                    <select id="svmBedengFilter"
                            class="w-full sm:w-auto sm:max-w-[170px] min-w-0 px-3 py-2 bg-[#f8fafc] border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38] transition cursor-pointer">
                        <option value="">Semua Tanaman</option>
                        @foreach(($activePlants ?? $plants) as $p)
                            @php
                                $pNama = trim((string) ($p['nama'] ?? ''));
                                $pKode = trim((string) ($p['kode_tanaman'] ?? ''));
                                $pTxt = $pNama !== '' ? $pNama : (($pKode !== '' && stripos($pKode, 'demo') === false) ? $pKode : 'Selada');
                            @endphp
                            <option value="{{ $p['id'] }}">{{ $pTxt }}</option>
                        @endforeach
                    </select>

                    <select id="svmStatusFilter"
                            class="w-full sm:w-auto sm:max-w-[180px] min-w-0 px-3 py-2 bg-[#f8fafc] border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38] transition cursor-pointer">
                        <option value="">Semua Penyakit</option>
                        <option value="Healthy">Sehat</option>
                        <option value="Bacterial">Hawar Bakteri</option>
                        <option value="Downy_mildew">Embun Bulu</option>
                        <option value="Lettuce - Anthracnose">Antraknosa</option>
                        <option value="Lettuce Mosaic Virus">Virus Mosaik Selada</option>
                        <option value="Powdery_mildew">Embun Tepung</option>
                        <option value="Septoria_Blight">Hawar Daun Septoria</option>
                        <option value="Tip Burn">Ujung Daun Terbakar</option>
                        <option value="Leaf Blight">Hawar Daun</option>
                        <option value="Downy Mildew">Embun Bulu (Lainnya)</option>
                    </select>

                    <select id="svmNutritionFilter"
                            class="w-full sm:w-auto sm:max-w-[180px] min-w-0 px-3 py-2 bg-[#f8fafc] border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38] transition cursor-pointer">
                        <option value="">Semua Nutrisi</option>
                        <option value="Healthy">Optimal / Normal</option>
                        <option value="Defisiensi Nitrogen">Defisiensi Nitrogen (N)</option>
                        <option value="Defisiensi Fosfor">Defisiensi Fosfor (P)</option>
                        <option value="Defisiensi Kalium">Defisiensi Kalium (K)</option>
                        <option value="Kalsium">Kekurangan Kalsium (Ca)</option>
                    </select>
                </div>
            </div>

            <div class="overflow-x-auto max-w-full no-scrollbar self-start sm:self-auto shrink-0">
                <div class="inline-flex items-center gap-1.5 p-1 bg-gray-100 rounded-xl min-w-max">
                    <button type="button"
                            id="tabSvmSemua"
                            onclick="setSvmTab('semua')"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#0e5f38] text-white shadow-xs transition cursor-pointer">
                        Semua (0)
                    </button>
                    <button type="button"
                            id="tabSvmPrima"
                            onclick="setSvmTab('prima')"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold text-gray-600 hover:text-gray-900 transition cursor-pointer">
                        Sehat (0)
                    </button>
                    <button type="button"
                            id="tabSvmNutrisi"
                            onclick="setSvmTab('nutrisi')"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold text-gray-600 hover:text-gray-900 transition cursor-pointer">
                        Bermasalah (0)
                    </button>
                </div>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto -mx-5 sm:-mx-6 mt-2">
            <div class="inline-block min-w-full align-middle px-5 sm:px-6">
                <table class="min-w-full text-left text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider">
                            <th scope="col" class="py-3.5 pr-3 whitespace-nowrap">TANGGAL</th>
                            <th scope="col" class="py-3.5 px-4 min-w-[160px]">TANAMAN</th>
                            <th scope="col" class="py-3.5 px-4 min-w-[110px]">FOTO</th>
                            <th scope="col" class="py-3.5 px-4 min-w-[185px]">HASIL DIAGNOSIS</th>
                            <th scope="col" class="py-3.5 px-3 whitespace-nowrap">NUTRISI</th>
                            <th scope="col" class="py-3.5 px-3 w-36 max-w-[140px]">KETERANGAN</th>
                            <th scope="col" class="py-3.5 pl-3 text-right whitespace-nowrap">AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="svmTableBody" class="divide-y divide-gray-100 text-gray-700">
                        {{-- Rendered via JS --}}
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pagination --}}
        <div class="mt-4 pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-gray-500">
            <div id="svmTableInfo">Menampilkan 0 dari 0 riwayat diagnosis</div>
            <div class="flex items-center gap-1 self-center sm:self-auto">
                <button type="button" id="btnSvmPrev" class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 disabled:opacity-50 text-gray-600 transition cursor-pointer">
                    Sebelumnya
                </button>
                <div id="svmPageButtons" class="flex items-center gap-1"></div>
                <button type="button" id="btnSvmNext" class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 disabled:opacity-50 text-gray-600 transition cursor-pointer">
                    Berikutnya
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Kamera (Desktop / Browser Webcam) --}}
<div id="diagCameraModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="diagCameraTitle">
    <div class="fixed inset-0 bg-black/60 backdrop-blur-xs transition-opacity" onclick="closeCameraModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl border border-gray-100 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <h3 id="diagCameraTitle" class="text-base font-bold text-gray-900">Ambil Foto Daun</h3>
                <button type="button" onclick="closeCameraModal()" class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition cursor-pointer" aria-label="Tutup kamera">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="relative rounded-xl overflow-hidden bg-gray-900 aspect-4/3 flex items-center justify-center">
                <video id="diagCameraVideo" autoplay playsinline muted class="w-full h-full object-cover"></video>
                <span id="diagCameraStatus" class="absolute inset-0 flex items-center justify-center text-xs text-white/80 bg-black/40">Menyiapkan kamera...</span>
            </div>
            <div class="flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeCameraModal()" class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold transition cursor-pointer">
                    Batal
                </button>
                <button type="button" id="btnCaptureCamera" onclick="captureCameraPhoto()" disabled class="px-4 py-2.5 rounded-xl bg-[#0e5f38] hover:bg-[#0b4e2e] text-white text-xs font-semibold transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="12" cy="13" r="3" stroke-width="2"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                    </svg>
                    <span>Ambil Foto</span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Detail Diagnosis Modal --}}
<div id="diagDetailModal" class="fixed inset-0 z-50 hidden">
    <div class="fixed inset-0 bg-black/40 backdrop-blur-xs transition-opacity" onclick="closeDiagDetailModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-2xl border border-gray-100 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <h3 id="diagDetailTitle" class="text-base font-bold text-gray-900">Detail Diagnosis Kesehatan</h3>
                <button type="button" onclick="closeDiagDetailModal()" class="p-1 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div id="diagDetailBody" class="mt-4 space-y-3 text-xs"></div>
            <div class="mt-5 flex justify-end">
                <button type="button" onclick="closeDiagDetailModal()" class="px-4 py-2 rounded-xl bg-[#0e5f38] hover:bg-[#0b4e2e] text-white text-xs font-semibold cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- Mobile Diagnosis Result Popup (Auto-shown after scan on < lg screens) --}}
<div id="diagMobileResultModal" class="fixed inset-0 z-50 hidden lg:hidden" role="dialog" aria-modal="true" aria-labelledby="diagMobileResultTitle">
    <div class="fixed inset-0 bg-black/45 backdrop-blur-xs transition-opacity" onclick="closeMobileResultPopup()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto flex items-end sm:items-center justify-center p-3 sm:p-4">
        <div id="diagMobileResultCard" class="diag-mobile-modal-enter bg-white rounded-3xl sm:rounded-2xl max-w-lg w-full shadow-2xl border border-gray-100 max-h-[88vh] flex flex-col overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 shrink-0 bg-white">
                <h3 id="diagMobileResultTitle" class="text-base font-bold text-gray-900 truncate pr-3">Hasil Diagnosis Daun</h3>
                <button type="button"
                        id="btnCloseMobileResult"
                        onclick="closeMobileResultPopup()"
                        class="w-9 h-9 rounded-full bg-gray-100 hover:bg-gray-200 active:scale-95 text-gray-600 hover:text-gray-900 flex items-center justify-center transition cursor-pointer shrink-0"
                        aria-label="Tutup hasil diagnosis">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="p-5 overflow-y-auto space-y-4">
                <div class="space-y-3">
                    <div id="diagMobileZoomViewport"
                         style="touch-action: none;"
                         class="relative w-full h-52 sm:h-56 rounded-2xl overflow-hidden bg-gray-950 border border-gray-200/80 select-none touch-none cursor-zoom-in">
                        <img id="diagMobileImage"
                             src="/images/beds/bed_a01.jpg"
                             onerror="this.onerror=null;this.src='/images/beds/bed_a01.jpg';"
                             alt="Foto Daun Terdiagnosis"
                             draggable="false"
                             class="w-full h-full object-contain origin-center will-change-transform pointer-events-none">
                        <div class="absolute bottom-2.5 right-2.5 z-10 inline-flex items-center gap-1 px-1.5 py-1 rounded-full bg-gray-950/75 backdrop-blur-md border border-white/15 text-white shadow-lg" onpointerdown="event.stopPropagation()" onclick="event.stopPropagation()">
                            <button type="button" id="btnMobileZoomOut" class="w-8 h-8 sm:w-7 sm:h-7 rounded-full hover:bg-white/15 active:scale-90 flex items-center justify-center transition cursor-pointer touch-manipulation disabled:opacity-35 disabled:cursor-not-allowed" aria-label="Perkecil gambar" title="Perkecil (Zoom Out)">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 12h14"/></svg>
                            </button>
                            <span id="diagMobileZoomPct" class="min-w-[40px] text-center text-[11px] font-semibold tabular-nums select-none">100%</span>
                            <button type="button" id="btnMobileZoomIn" class="w-8 h-8 sm:w-7 sm:h-7 rounded-full hover:bg-white/15 active:scale-90 flex items-center justify-center transition cursor-pointer touch-manipulation disabled:opacity-35 disabled:cursor-not-allowed" aria-label="Perbesar gambar" title="Perbesar (Zoom In)">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                            </button>
                            <button type="button" id="btnMobileZoomReset" class="hidden px-2 h-8 sm:h-7 rounded-full hover:bg-white/15 active:scale-95 text-[10.5px] font-semibold text-emerald-300 transition cursor-pointer touch-manipulation" aria-label="Reset ukuran gambar" title="Reset Zoom">
                                Reset
                            </button>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0">
                            <h4 id="diagMobilePlant" class="text-base font-bold text-gray-900 truncate">-</h4>
                            <p id="diagMobileMeta" class="text-xs text-gray-500 mt-0.5">-</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span id="diagMobileBadge" class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-[#e8f8f1] text-[#0e5f38] border border-[#d2f3e4]">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span>-</span>
                            </span>
                            <span id="diagMobileNutBadge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span>Nutrisi Optimal</span>
                            </span>
                        </div>
                    </div>
                </div>

                <div id="diagMobileWarning" class="hidden rounded-2xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs text-amber-900 flex items-start gap-2">
                    <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86l-7.4 12.84A2 2 0 004.62 19.7h14.76a2 2 0 001.73-3l-7.4-12.84a2 2 0 00-3.42 0z"/>
                    </svg>
                    <div class="space-y-0.5 min-w-0">
                        <span class="font-bold block text-amber-900">Peringatan Verifikasi AI</span>
                        <p id="diagMobileWarningText" class="text-[11px] text-amber-800 leading-relaxed"></p>
                    </div>
                </div>

                <div class="space-y-3">
                    <div class="p-3.5 bg-[#f8fafc] rounded-2xl border border-gray-100">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 block">Deteksi Kondisi Nutrisi</span>
                        <div id="diagMobileNutrition" class="text-xs font-medium text-gray-800 mt-1.5 leading-relaxed space-y-2">-</div>
                    </div>

                    <div class="p-3.5 bg-[#f8fafc] rounded-2xl border border-gray-100">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 block">Gejala &amp; Catatan</span>
                        <div id="diagMobileDisease" class="text-xs font-medium text-gray-800 mt-1.5 leading-relaxed space-y-2">-</div>
                    </div>
                </div>

                <div id="diagMobileRecBox" class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-100 space-y-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-[#0e5f38] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                            </svg>
                            <span class="text-xs font-bold text-gray-900">Saran Penanganan</span>
                        </div>
                        <div id="diagMobileRecommendation" class="text-xs text-gray-700 mt-2 leading-relaxed">-</div>
                    </div>
                    <div id="diagMobileStockWrap" class="pt-2.5 border-t border-emerald-200/60 hidden">
                        <span class="text-[10.5px] font-bold uppercase tracking-wider text-gray-700 block mb-2">Rekomendasi Barang</span>
                        <div id="diagMobileStockList" class="bg-white/90 rounded-xl border border-gray-100 divide-y divide-gray-100 overflow-hidden"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Draggable AssistiveTouch-style Floating Icon to Re-open Diagnosis Result on Mobile --}}
<button type="button"
        id="diagMobileFab"
        class="hidden lg:hidden fixed bottom-20 right-3 z-30 w-14 h-14 rounded-2xl bg-[#0e5f38]/90 hover:bg-[#0b4e2e] backdrop-blur-md text-white shadow-xl shadow-emerald-950/25 border border-white/30 ring-4 ring-emerald-950/10 flex items-center justify-center cursor-grab active:cursor-grabbing select-none touch-none"
        aria-label="Lihat kembali hasil diagnosis"
        title="Ketuk untuk melihat hasil diagnosis (geser ke sisi layar)">
    <svg class="w-6 h-6 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
    </svg>
</button>

<div id="diagnosisInitialData"
     class="hidden"
     data-be-api-url="{{ config('services.backend.url') ?? '' }}"
     data-plants="{{ json_encode($plants ?? [], JSON_UNESCAPED_UNICODE) ?: '[]' }}"
     data-diagnoses="{{ json_encode($diagnoses ?? [], JSON_UNESCAPED_UNICODE) ?: '[]' }}"></div>

@include('karyawan.partials.use_stock_modal')

@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const initialDataEl = document.getElementById('diagnosisInitialData');
    const configuredBeApiUrl = (initialDataEl?.dataset?.beApiUrl || '').trim();
    const apiHost = window.location.hostname === '127.0.0.1' ? '127.0.0.1' : 'localhost';
    const BE_API_URL = (configuredBeApiUrl || `http://${apiHost}:8000/api/v1`).replace(/\/+$/, '');
    const BE_ORIGIN = BE_API_URL.replace(/\/api\/v1$/, '');

    const ACTIVE_STATUSES = ['pembibitan', 'pertumbuhan', 'siap_panen'];
    const DELETED_STATUSES = ['deleted', 'dihapus', 'nonaktif', 'inactive'];

    function isNonDeletedPlant(p) {
        if (!p || typeof p !== 'object') return false;
        const st = String(p.status || '').trim().toLowerCase();
        return !DELETED_STATUSES.includes(st);
    }

    function isActivePlant(p) {
        return isNonDeletedPlant(p) && ACTIVE_STATUSES.includes(p.status);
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
    let diagnosesData = readInitialJson('diagnoses', []);
    let activeDiagnosis = diagnosesData[0] || null;
    let svmActiveTab = 'semua';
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
        if (options.body && !(options.body instanceof FormData) && !headers['Content-Type']) {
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
            return window.hidaraParseApiError(json, fallback, {
                plant_id: 'Tanaman',
                keterangan: 'Catatan Gejala',
            });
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

    function formatNumberedHtml(rawText, badgeClass = 'bg-emerald-100/80 text-[#0e5f38]') {
        const text = String(rawText ?? '').trim();
        if (!text || text === '-') {
            return '<span class="leading-relaxed">-</span>';
        }

        const markerRegex = /(^|[\s\r\n:;])(\d{1,2})[.)]\s+(?=\S)/g;
        const candidates = [];
        let m;
        while ((m = markerRegex.exec(text)) !== null) {
            const num = parseInt(m[2], 10);
            const rawStart = m.index;
            const digitStart = m.index + m[1].length;
            candidates.push({
                num,
                rawStart,
                start: digitStart,
                contentStart: m.index + m[0].length,
            });
        }

        const seq = [];
        for (const c of candidates) {
            if (seq.length === 0) {
                if (c.num === 1) seq.push(c);
            } else if (c.num === seq[seq.length - 1].num + 1) {
                seq.push(c);
            }
        }

        if (seq.length >= 2 || (seq.length === 1 && (seq[0].start === 0 || text[seq[0].start - 1] === '\n'))) {
            const intro = text.slice(0, seq[0].rawStart).trim();
            const itemsHtml = seq.map((item, idx) => {
                const end = idx + 1 < seq.length ? seq[idx + 1].rawStart : text.length;
                const body = text.slice(item.contentStart, end).trim();
                return `<li class="flex items-start gap-2.5"><span class="mt-0.5 inline-flex items-center justify-center w-5 h-5 rounded-md ${badgeClass} text-[11px] font-bold shrink-0">${item.num}</span><span class="leading-relaxed flex-1">${esc(body).replace(/\r?\n+/g, '<br>')}</span></li>`;
            }).join('');

            return `${intro ? `<p class="leading-relaxed mb-2">${esc(intro).replace(/\r?\n+/g, '<br>')}</p>` : ''}<ol class="space-y-2">${itemsHtml}</ol>`;
        }

        const lines = text.split(/\r?\n+/).map(l => l.trim()).filter(Boolean);
        if (lines.length > 1 && lines.some(l => /^[-•*]\s+/.test(l))) {
            return `<ul class="space-y-1.5">${lines.map(l => {
                const cleaned = l.replace(/^[-•*]\s+/, '');
                return `<li class="flex items-start gap-2"><span class="mt-2 w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span><span class="leading-relaxed flex-1">${esc(cleaned)}</span></li>`;
            }).join('')}</ul>`;
        }

        if (lines.length > 1) {
            return `<div class="space-y-1.5">${lines.map(l => `<p class="leading-relaxed">${esc(l)}</p>`).join('')}</div>`;
        }

        return `<p class="leading-relaxed">${esc(text)}</p>`;
    }

    function fmtPct(conf) {
        const n = Number(conf);
        if (!Number.isFinite(n)) return '-';
        return `${(n <= 1 ? n * 100 : n).toFixed(1)}%`;
    }

    function fmtDate(iso) {
        if (!iso) return '-';
        const dt = new Date(iso);
        if (Number.isNaN(dt.getTime())) return String(iso);
        return dt.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    }

    function resolveImageUrl(item) {
        if (item?.image_url) {
            try {
                const parsed = new URL(item.image_url);
                return `${BE_ORIGIN}${parsed.pathname}`;
            } catch (_) {
                return item.image_url;
            }
        }
        if (item?.image_path) {
            return `${BE_ORIGIN}/uploads/${String(item.image_path).replace(/^\/+/, '')}`;
        }
        return '/images/beds/bed_a01.jpg';
    }

    function classPill(label) {
        switch (label) {
            case 'Healthy':
                return 'bg-emerald-50 text-emerald-700 border-emerald-200';
            case 'Tip Burn':
                return 'bg-amber-50 text-amber-700 border-amber-200';
            case 'Leaf Blight':
            case 'Bacterial':
            case 'Septoria_Blight':
            case 'Lettuce - Anthracnose':
                return 'bg-rose-50 text-rose-700 border-rose-200';
            case 'Downy Mildew':
            case 'Downy_mildew':
            case 'Powdery_mildew':
                return 'bg-purple-50 text-purple-700 border-purple-200';
            case 'Lettuce Mosaic Virus':
                return 'bg-orange-50 text-orange-700 border-orange-200';
            default:
                return 'bg-cyan-50 text-cyan-700 border-cyan-200';
        }
    }

    let selectedPhotoFile = null;
    let cameraStream = null;

    const DIAG_LABELS = {
        'Healthy': 'Sehat',
        'Bacterial': 'Hawar Bakteri',
        'Downy_mildew': 'Embun Bulu',
        'Lettuce - Anthracnose': 'Antraknosa',
        'Lettuce Mosaic Virus': 'Virus Mosaik Selada',
        'Powdery_mildew': 'Embun Tepung',
        'Septoria_Blight': 'Hawar Daun Septoria',
        'Tip Burn': 'Ujung Daun Terbakar',
        'Leaf Blight': 'Hawar Daun',
        'Downy Mildew': 'Embun Bulu',
    };

    function formatDiagLabel(label) {
        return DIAG_LABELS[label] || String(label || '-');
    }

    function formatPlantName(itemOrPlant) {
        if (!itemOrPlant) return 'Tanaman';
        const nama = String(itemOrPlant.nama_tanaman || itemOrPlant.nama || '').trim();
        if (nama) return nama;
        const kode = String(itemOrPlant.kode_tanaman || '').trim();
        return (kode && !/demo/i.test(kode)) ? kode : 'Selada';
    }

    function formatStockQty(val) {
        const num = Number(val);
        if (!Number.isFinite(num)) return '-';
        return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(num);
    }

    function isNutritionHealthy(item) {
        if (!item) return true;
        const status = String(item.status_nutrisi || '').toUpperCase();
        if (status === 'DEFISIENSI' || status === 'DEFISIENSI_GANDA') return false;
        if (status === 'SEHAT') return true;
        const raw = `${item.kelas_nutrisi || ''} ${item.nutrition_condition_rel?.nama_kondisi || ''}`.toLowerCase();
        if (!raw.trim()) return true;
        return (raw.includes('healthy') || raw.includes('normal')) && !raw.includes('defisiensi') && !raw.includes('kekurangan') && !raw.includes('kelebihan');
    }

    function nutritionBadgeMeta(item) {
        const nutRel = item?.nutrition_condition_rel;
        const status = String(item?.status_nutrisi || '').toUpperCase();
        const isHealthy = isNutritionHealthy(item);
        const title = item?.nutrition_result
            || nutRel?.nama_kondisi
            || (item?.kelas_nutrisi ? item.kelas_nutrisi : null)
            || item?.nutrient_condition
            || 'Nutrisi Optimal';

        let shortLabel = title;
        if (isHealthy && /healthy|normal/i.test(shortLabel)) {
            shortLabel = 'Nutrisi Optimal';
        }
        if (status === 'DEFISIENSI_GANDA') {
            return {
                isHealthy: false,
                shortLabel,
                badgeCls: 'bg-rose-50 text-rose-700 border-rose-200',
                dotCls: 'bg-rose-500',
                statusText: 'Defisiensi Ganda',
            };
        }
        if (!isHealthy) {
            return {
                isHealthy: false,
                shortLabel,
                badgeCls: 'bg-amber-50 text-amber-800 border-amber-200',
                dotCls: 'bg-amber-500',
                statusText: 'Defisiensi Nutrisi',
            };
        }
        return {
            isHealthy: true,
            shortLabel,
            badgeCls: 'bg-emerald-50 text-emerald-700 border-emerald-200',
            dotCls: 'bg-emerald-500',
            statusText: 'Optimal',
        };
    }

    function renderNutritionDetailsHtml(item) {
        const meta = nutritionBadgeMeta(item);
        const nutRel = item?.nutrition_condition_rel;
        const unsur = nutRel?.unsur_nutrisi || '';
        const desc = nutRel?.deskripsi || '';
        const preds = Array.isArray(item?.nutrition_top_predictions) ? item.nutrition_top_predictions : [];

        const titleHtml = `
            <div class="flex items-start justify-between gap-2 flex-wrap">
                <div>
                    <div class="text-xs sm:text-[13px] font-bold ${meta.isHealthy ? 'text-emerald-800' : 'text-amber-900'}">${esc(meta.shortLabel)}</div>
                    ${unsur ? `<div class="text-[11px] text-gray-500 mt-0.5">Unsur terkait: <span class="font-semibold text-gray-700">${esc(unsur)}</span></div>` : ''}
                </div>
                ${item?.nutrition_confidence != null ? `<span class="px-2 py-0.5 rounded-md text-[10.5px] font-semibold border ${meta.badgeCls}">${esc(fmtPct(item.nutrition_confidence))}</span>` : ''}
            </div>
            ${desc ? `<p class="text-xs text-gray-600 leading-relaxed mt-1.5">${esc(desc)}</p>` : ''}
        `;

        if (preds.length === 0) {
            return titleHtml;
        }

        const barsHtml = preds.map(p => {
            const pctNum = Math.max(0, Math.min(100, Number(p.confidence || 0) * 100));
            const isDef = p.label !== 'Healthy';
            const active = Boolean(p.above_threshold);
            const barColor = !active ? 'bg-gray-300' : (isDef ? 'bg-amber-500' : 'bg-emerald-500');
            return `
                <div class="space-y-1">
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="font-medium ${active ? 'text-gray-900 font-semibold' : 'text-gray-500'}">${esc(p.display || p.label)}</span>
                        <span class="tabular-nums ${active ? 'font-bold text-gray-900' : 'text-gray-400'}">${pctNum.toFixed(1)}%</span>
                    </div>
                    <div class="w-full h-1.5 rounded-full bg-gray-200/80 overflow-hidden">
                        <div class="h-full rounded-full ${barColor}" style="width: ${pctNum.toFixed(1)}%"></div>
                    </div>
                </div>
            `;
        }).join('');

        return `${titleHtml}<div class="pt-2.5 mt-2.5 border-t border-gray-200/70 space-y-2"><div class="text-[10.5px] font-bold uppercase tracking-wider text-gray-400">Skor Deteksi AI Nutrisi</div>${barsHtml}</div>`;
    }

    function extractDiseaseWarning(item) {
        if (item?.disease_warning && String(item.disease_warning).trim()) {
            return String(item.disease_warning).trim();
        }
        const segments = String(item?.keterangan || '').split(/\s*\|\s*/).map(s => s.trim()).filter(Boolean);
        for (const seg of segments) {
            if (/^Peringatan AI:\s*/i.test(seg)) {
                return seg.replace(/^Peringatan AI:\s*/i, '').trim();
            }
        }
        return '';
    }

    function parseUserAndSystemNotes(rawKet) {
        const text = String(rawKet || '').trim();
        if (!text) return { userNote: '', systemNote: '' };
        const segments = text.split(/\s*\|\s*/).map(s => s.trim()).filter(Boolean);
        let userNote = '';
        const sysParts = [];
        segments.forEach(seg => {
            if (/^Catatan:\s*/i.test(seg)) {
                userNote = seg.replace(/^Catatan:\s*/i, '').trim();
            } else if (/^Peringatan AI:\s*/i.test(seg)) {
                // Ditampilkan di banner Peringatan Verifikasi AI khusus
            } else if (/^Komposisi warna daun:/i.test(seg)) {
                sysParts.push(seg);
            } else if (!/^\[(Penyakit|Nutrisi)\]/i.test(seg)) {
                sysParts.push(seg);
            }
        });
        return { userNote, systemNote: sysParts.join(' • ') };
    }

    function renderSymptomsNotesHtml(item) {
        const isHealthy = item?.kelas_diagnosis === 'Healthy';
        const disRel = item?.disease_info_rel;
        const nutRel = item?.nutrition_condition_rel;
        const disSymptom = (item?.disease_symptoms || disRel?.gejala || disRel?.deskripsi || (isHealthy ? 'Tidak ditemukan gejala penyakit pada daun.' : '')).trim();
        const nutSymptom = (item?.nutrition_symptoms || nutRel?.gejala || (isNutritionHealthy(item) ? 'Warna daun sehat, belum ada gejala defisiensi hara.' : '')).trim();
        const { userNote, systemNote } = parseUserAndSystemNotes(item?.keterangan);

        const blocks = [];
        if (disSymptom) {
            blocks.push(`
                <div class="bg-white rounded-xl p-2.5 border border-gray-100">
                    <span class="text-[10.5px] font-bold uppercase tracking-wider text-gray-400 block">Gejala Penyakit</span>
                    <p class="text-xs text-gray-700 leading-relaxed mt-1">${esc(disSymptom)}</p>
                </div>
            `);
        }
        if (nutSymptom) {
            blocks.push(`
                <div class="bg-white rounded-xl p-2.5 border border-gray-100">
                    <span class="text-[10.5px] font-bold uppercase tracking-wider text-gray-400 block">Gejala Kondisi Nutrisi</span>
                    <p class="text-xs text-gray-700 leading-relaxed mt-1">${esc(nutSymptom)}</p>
                </div>
            `);
        }
        if (userNote || systemNote) {
            blocks.push(`
                <div class="bg-white rounded-xl p-2.5 border border-gray-100">
                    <span class="text-[10.5px] font-bold uppercase tracking-wider text-gray-400 block">Catatan &amp; Analisis Citra</span>
                    ${userNote ? `<p class="text-xs font-semibold text-gray-800 leading-relaxed mt-1">Catatan petugas: ${esc(userNote)}</p>` : ''}
                    ${systemNote ? `<p class="text-[11px] text-gray-500 leading-relaxed mt-0.5">${esc(systemNote)}</p>` : ''}
                </div>
            `);
        }
        return blocks.length ? blocks.join('') : '<p class="text-xs text-gray-500">-</p>';
    }

    function renderStockRecommendationsHtml(item) {
        const recs = Array.isArray(item?.stock_recommendations) ? item.stock_recommendations : [];
        if (recs.length === 0) {
            return { html: '', hasItems: false };
        }

        const html = recs.map(r => {
            const isAvail = Boolean(r.available);
            const isLow = Boolean(r.is_low_stock);
            const dotCls = isAvail
                ? (isLow ? 'bg-amber-500' : 'bg-emerald-500')
                : 'bg-rose-400';
            const badgeCls = isAvail
                ? (isLow ? 'bg-amber-50 text-amber-800 border-amber-200/80' : 'bg-emerald-50 text-emerald-700 border-emerald-200/80')
                : 'bg-rose-50 text-rose-700 border-rose-200/80';
            const title = r.inventory_name || r.product_name;
            const qtyText = (r.jumlah_stok !== null && r.jumlah_stok !== undefined)
                ? `${formatStockQty(r.jumlah_stok)} ${r.satuan || ''}`.trim()
                : '';
            const statusText = isAvail
                ? (qtyText ? `Tersedia (${qtyText})` : 'Tersedia')
                : (r.inventory_name ? 'Stok Habis' : 'Perlu Beli');
            const wholeAvail = Math.floor(Number(r.jumlah_stok || 0));
            const diagId = Number(item?.id || 0);
            const invId = Number(r.inventory_item_id || 0);
            const useBtnHtml = (isAvail && invId > 0 && wholeAvail >= 1)
                ? `<button type="button" onclick="event.stopPropagation(); window.useDiagnosisStockItem(${invId}, ${diagId})" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-[#0e5f38] hover:bg-[#0b4e2e] text-white transition cursor-pointer active:scale-95 shrink-0">Pakai</button>`
                : '';

            return `
                <div class="flex items-center justify-between gap-2 px-3 py-2.5">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-1.5 h-1.5 rounded-full ${dotCls} shrink-0"></span>
                        <span class="text-xs font-semibold text-gray-800 truncate">${esc(title)}</span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10.5px] font-semibold border ${badgeCls}">
                            ${esc(statusText)}
                        </span>
                        ${useBtnHtml}
                    </div>
                </div>
            `;
        }).join('');

        return { html, hasItems: true };
    }

    let mobileResultDismissed = false;

    const DESKTOP_VIEW_IDS = {
        plant: 'diagResPlant',
        meta: 'diagResMeta',
        badge: 'diagResBadge',
        nutBadge: 'diagResNutBadge',
        image: 'diagResImage',
        warningWrap: 'diagCardWarning',
        warningText: 'diagCardWarningText',
        nutrition: 'diagCardNutrition',
        disease: 'diagCardDisease',
        recommendation: 'diagCardRecommendation',
        recBox: 'diagRecBox',
        stockWrap: 'diagCardStockWrap',
        stockList: 'diagCardStockList',
    };

    const MOBILE_VIEW_IDS = {
        plant: 'diagMobilePlant',
        meta: 'diagMobileMeta',
        badge: 'diagMobileBadge',
        nutBadge: 'diagMobileNutBadge',
        image: 'diagMobileImage',
        warningWrap: 'diagMobileWarning',
        warningText: 'diagMobileWarningText',
        nutrition: 'diagMobileNutrition',
        disease: 'diagMobileDisease',
        recommendation: 'diagMobileRecommendation',
        recBox: 'diagMobileRecBox',
        stockWrap: 'diagMobileStockWrap',
        stockList: 'diagMobileStockList',
    };

    function extractDiagnosisFields(item) {
        const isDiseaseHealthy = item.kelas_diagnosis === 'Healthy';
        const nutMeta = nutritionBadgeMeta(item);
        const isAllHealthy = isDiseaseHealthy && nutMeta.isHealthy;
        const diagLabel = formatDiagLabel(item.kelas_diagnosis);
        const disRel = item.disease_info_rel;
        const nutRel = item.nutrition_condition_rel;

        const recFallback = [disRel?.penanganan_awal, nutRel?.penanganan_awal].filter(Boolean).join(' ');
        const recText = (item.rekomendasi || recFallback || 'Pertahankan pemeliharaan rutin.').trim();
        const stockInfo = renderStockRecommendationsHtml(item);
        const diseaseWarning = extractDiseaseWarning(item);

        return {
            isHealthy: isAllHealthy,
            isDiseaseHealthy,
            diagLabel,
            diagConfText: item.confidence != null ? fmtPct(item.confidence) : '',
            nutMeta,
            plantName: formatPlantName(item),
            metaText: fmtDate(item.tanggal_diagnosis),
            imageUrl: resolveImageUrl(item),
            diseaseWarning,
            nutHtml: renderNutritionDetailsHtml(item),
            symptomsHtml: renderSymptomsNotesHtml(item),
            recText,
            stockInfo,
            statusBadgeCls: isDiseaseHealthy
                ? 'inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-[#e8f8f1] text-[#0e5f38] border border-[#d2f3e4]'
                : 'inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200',
            dotCls: isDiseaseHealthy ? 'bg-emerald-500' : 'bg-amber-500',
            recBadgeCls: isAllHealthy ? 'bg-emerald-100 text-[#0e5f38]' : 'bg-amber-100 text-amber-800',
        };
    }

    function applyDiagnosisView(ids, fields, recBoxBaseClass) {
        const plantEl = document.getElementById(ids.plant);
        const metaEl = document.getElementById(ids.meta);
        const badgeEl = document.getElementById(ids.badge);
        const nutBadgeEl = document.getElementById(ids.nutBadge);
        const imgEl = document.getElementById(ids.image);
        const warnWrap = document.getElementById(ids.warningWrap);
        const warnText = document.getElementById(ids.warningText);
        const nutEl = document.getElementById(ids.nutrition);
        const disEl = document.getElementById(ids.disease);
        const recEl = document.getElementById(ids.recommendation);
        const recBox = document.getElementById(ids.recBox);
        const stockWrap = document.getElementById(ids.stockWrap);
        const stockList = document.getElementById(ids.stockList);

        if (plantEl) plantEl.textContent = fields.plantName;
        if (metaEl) metaEl.textContent = fields.metaText;
        if (badgeEl) {
            badgeEl.className = fields.statusBadgeCls;
            badgeEl.innerHTML = `<span class="w-2 h-2 rounded-full ${fields.dotCls}"></span><span>Penyakit: ${esc(fields.diagLabel)}${fields.diagConfText ? ' (' + esc(fields.diagConfText) + ')' : ''}</span>`;
        }
        if (nutBadgeEl) {
            nutBadgeEl.className = `inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border ${fields.nutMeta.badgeCls}`;
            nutBadgeEl.innerHTML = `<span class="w-2 h-2 rounded-full ${fields.nutMeta.dotCls}"></span><span>Nutrisi: ${esc(fields.nutMeta.shortLabel)}</span>`;
        }
        if (imgEl) imgEl.src = fields.imageUrl;
        if (warnWrap && warnText) {
            if (fields.diseaseWarning) {
                warnWrap.classList.remove('hidden');
                warnText.textContent = fields.diseaseWarning;
            } else {
                warnWrap.classList.add('hidden');
                warnText.textContent = '';
            }
        }
        if (nutEl) nutEl.innerHTML = fields.nutHtml;
        if (disEl) disEl.innerHTML = fields.symptomsHtml;
        if (recEl) recEl.innerHTML = formatNumberedHtml(fields.recText, fields.recBadgeCls);
        if (recBox) {
            recBox.className = fields.isHealthy
                ? `${recBoxBaseClass} bg-emerald-50/60 border border-emerald-100`
                : `${recBoxBaseClass} bg-amber-50/70 border border-amber-200/70`;
        }
        if (stockWrap && stockList) {
            if (fields.stockInfo.hasItems) {
                stockWrap.classList.remove('hidden');
                stockList.innerHTML = fields.stockInfo.html;
            } else {
                stockWrap.classList.add('hidden');
                stockList.innerHTML = '';
            }
        }
    }

    const FAB_EDGE_MARGIN = 12;
    let fabSnappedSide = 'right';
    let fabHasCustomPos = false;
    let fabStoredTop = null;

    function applyFabEdgePosition(animate = false) {
        const fab = document.getElementById('diagMobileFab');
        if (!fab || fab.classList.contains('hidden') || !fabHasCustomPos) return;

        const maxLeft = Math.max(FAB_EDGE_MARGIN, window.innerWidth - fab.offsetWidth - FAB_EDGE_MARGIN);
        const maxTop = Math.max(FAB_EDGE_MARGIN, window.innerHeight - fab.offsetHeight - FAB_EDGE_MARGIN);
        const targetLeft = fabSnappedSide === 'left' ? FAB_EDGE_MARGIN : maxLeft;
        const safeTop = Math.min(Math.max(Number.isFinite(fabStoredTop) ? fabStoredTop : FAB_EDGE_MARGIN, FAB_EDGE_MARGIN), maxTop);
        fabStoredTop = safeTop;

        if (animate) {
            fab.classList.add('diag-fab-snapping');
            void fab.offsetWidth;
        } else {
            fab.classList.remove('diag-fab-snapping');
        }

        fab.style.right = 'auto';
        fab.style.bottom = 'auto';
        fab.style.left = `${targetLeft}px`;
        fab.style.top = `${safeTop}px`;
    }

    function snapFabToNearestEdge(animate = true) {
        const fab = document.getElementById('diagMobileFab');
        if (!fab || fab.classList.contains('hidden')) return;

        const rect = fab.getBoundingClientRect();
        const centerX = rect.left + (rect.width / 2);
        fabSnappedSide = centerX < (window.innerWidth / 2) ? 'left' : 'right';
        fabHasCustomPos = true;
        fabStoredTop = rect.top;

        applyFabEdgePosition(animate);
    }

    function showMobileFab(visible) {
        const fab = document.getElementById('diagMobileFab');
        if (!fab) return;
        if (!visible || !activeDiagnosis) {
            fab.classList.add('hidden');
            fab.classList.remove('diag-fab-enter', 'diag-fab-snapping');
            return;
        }
        fab.classList.remove('hidden', 'diag-fab-enter', 'diag-fab-snapping');
        applyFabEdgePosition(false);
        void fab.offsetWidth;
        fab.classList.add('diag-fab-enter');
    }

    window.openMobileResultPopup = function (item = activeDiagnosis) {
        if (!item) return;
        const fields = extractDiagnosisFields(item);
        applyDiagnosisView(MOBILE_VIEW_IDS, fields, 'p-4 rounded-2xl');

        mobileResultDismissed = false;
        showMobileFab(false);

        const modal = document.getElementById('diagMobileResultModal');
        const card = document.getElementById('diagMobileResultCard');
        if (modal) modal.classList.remove('hidden');
        ensureMobileZoom()?.reset();
        if (card) {
            card.classList.remove('diag-mobile-modal-enter');
            void card.offsetWidth;
            card.classList.add('diag-mobile-modal-enter');
        }
    };

    window.closeMobileResultPopup = function () {
        document.getElementById('diagMobileResultModal')?.classList.add('hidden');
        if (activeDiagnosis) {
            mobileResultDismissed = true;
            showMobileFab(true);
        }
    };

    function initDraggableMobileFab() {
        const fab = document.getElementById('diagMobileFab');
        if (!fab) return;

        let activePointerId = null;
        let startClientX = 0;
        let startClientY = 0;
        let originLeft = 0;
        let originTop = 0;
        let dragged = false;

        fab.addEventListener('pointerdown', e => {
            if (e.button !== undefined && e.button !== 0 && e.pointerType === 'mouse') return;
            const rect = fab.getBoundingClientRect();
            activePointerId = e.pointerId;
            startClientX = e.clientX;
            startClientY = e.clientY;
            originLeft = rect.left;
            originTop = rect.top;
            dragged = false;

            fab.classList.remove('diag-fab-enter', 'diag-fab-snapping');
            try { fab.setPointerCapture(e.pointerId); } catch (_) {}
        });

        fab.addEventListener('pointermove', e => {
            if (e.pointerId !== activePointerId) return;
            const dx = e.clientX - startClientX;
            const dy = e.clientY - startClientY;

            if (!dragged && Math.hypot(dx, dy) > 6) {
                dragged = true;
                fab.style.right = 'auto';
                fab.style.bottom = 'auto';
            }
            if (!dragged) return;

            const maxLeft = Math.max(FAB_EDGE_MARGIN, window.innerWidth - fab.offsetWidth - FAB_EDGE_MARGIN);
            const maxTop = Math.max(FAB_EDGE_MARGIN, window.innerHeight - fab.offsetHeight - FAB_EDGE_MARGIN);
            fab.style.left = `${Math.min(Math.max(originLeft + dx, FAB_EDGE_MARGIN), maxLeft)}px`;
            fab.style.top = `${Math.min(Math.max(originTop + dy, FAB_EDGE_MARGIN), maxTop)}px`;
        });

        const releasePointer = (e, allowTapOpen) => {
            if (e.pointerId !== activePointerId) return;
            const wasDragged = dragged;
            activePointerId = null;
            dragged = false;
            try {
                if (fab.hasPointerCapture(e.pointerId)) fab.releasePointerCapture(e.pointerId);
            } catch (_) {}

            if (wasDragged) {
                snapFabToNearestEdge(true);
                return;
            }
            if (allowTapOpen) {
                window.openMobileResultPopup();
            } else if (fabHasCustomPos) {
                applyFabEdgePosition(true);
            }
        };

        fab.addEventListener('pointerup', e => releasePointer(e, true));
        fab.addEventListener('pointercancel', e => releasePointer(e, false));

        fab.addEventListener('keydown', e => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                window.openMobileResultPopup();
            }
        });

        window.addEventListener('resize', () => applyFabEdgePosition(false));
    }

    function renderResultPanel(item, animateReveal = false) {
        activeDiagnosis = item || null;
        const emptyEl = document.getElementById('diagEmptyState');
        const scanEl = document.getElementById('diagScanningState');
        const contentEl = document.getElementById('diagResultContent');

        scanEl?.classList.add('hidden');

        if (!item) {
            emptyEl?.classList.remove('hidden');
            contentEl?.classList.add('hidden');
            contentEl?.classList.remove('diag-result-enter');
            mobileResultDismissed = false;
            document.getElementById('diagMobileResultModal')?.classList.add('hidden');
            showMobileFab(false);
            return;
        }

        emptyEl?.classList.add('hidden');
        contentEl?.classList.remove('hidden');

        if (animateReveal && contentEl) {
            contentEl.classList.remove('diag-result-enter');
            void contentEl.offsetWidth;
            contentEl.classList.add('diag-result-enter');
        } else {
            contentEl?.classList.remove('diag-result-enter');
        }

        const fields = extractDiagnosisFields(item);
        applyDiagnosisView(DESKTOP_VIEW_IDS, fields, 'p-4 sm:p-5 rounded-2xl');

        const mobileModal = document.getElementById('diagMobileResultModal');
        if (mobileModal && !mobileModal.classList.contains('hidden')) {
            applyDiagnosisView(MOBILE_VIEW_IDS, fields, 'p-4 rounded-2xl');
        }
    }

    function displayPlantOption(p) {
        return formatPlantName(p);
    }

    function populatePlantSelects() {
        const activeList = plantsData.filter(isActivePlant);
        const formSel = document.getElementById('svmBedeng');
        const filterSel = document.getElementById('svmBedengFilter');
        if (formSel) {
            const cur = formSel.value;
            const hasCur = activeList.some(p => String(p.id) === String(cur));
            formSel.innerHTML = activeList.length
                ? activeList.map(p => `<option value="${p.id}" ${hasCur && String(p.id) === String(cur) ? 'selected' : ''}>${esc(displayPlantOption(p))}</option>`).join('')
                : '<option value="">Belum ada tanaman</option>';
            if (!hasCur && activeList.length > 0) {
                formSel.value = String(activeList[0].id);
            }
        }
        if (filterSel) {
            const cur = filterSel.value;
            const hasCur = activeList.some(p => String(p.id) === String(cur));
            filterSel.innerHTML = '<option value="">Semua Tanaman</option>' +
                activeList.map(p => `<option value="${p.id}" ${hasCur && String(p.id) === String(cur) ? 'selected' : ''}>${esc(displayPlantOption(p))}</option>`).join('');
            if (!hasCur) {
                filterSel.value = '';
            }
        }
    }

    function isOverallHealthy(item) {
        return item?.kelas_diagnosis === 'Healthy' && isNutritionHealthy(item);
    }

    function updateTabCounts() {
        const healthyCount = diagnosesData.filter(isOverallHealthy).length;
        const issueCount = diagnosesData.length - healthyCount;
        const tSemua = document.getElementById('tabSvmSemua');
        const tPrima = document.getElementById('tabSvmPrima');
        const tNutrisi = document.getElementById('tabSvmNutrisi');
        if (tSemua) tSemua.textContent = `Semua (${diagnosesData.length})`;
        if (tPrima) tPrima.textContent = `Sehat (${healthyCount})`;
        if (tNutrisi) tNutrisi.textContent = `Bermasalah (${issueCount})`;
    }

    function getFilteredDiagnoses() {
        const q = (document.getElementById('svmSearchInput')?.value || '').toLowerCase().trim();
        const plantFilter = document.getElementById('svmBedengFilter')?.value || '';
        const classFilter = document.getElementById('svmStatusFilter')?.value || '';
        const nutFilter = document.getElementById('svmNutritionFilter')?.value || '';

        return diagnosesData.filter(item => {
            const isHealthy = isOverallHealthy(item);
            if (svmActiveTab === 'prima' && !isHealthy) return false;
            if (svmActiveTab === 'nutrisi' && isHealthy) return false;
            if (plantFilter && String(item.plant_id) !== String(plantFilter)) return false;
            if (classFilter && String(item.kelas_diagnosis) !== String(classFilter)) return false;
            if (nutFilter) {
                const nutHay = `${item.kelas_nutrisi || ''} ${item.nutrition_result || ''} ${item.nutrition_condition_rel?.nama_kondisi || ''}`.toLowerCase();
                if (nutFilter === 'Healthy') {
                    if (!isNutritionHealthy(item)) return false;
                } else if (!nutHay.includes(nutFilter.toLowerCase())) {
                    return false;
                }
            }
            if (q) {
                const stockHay = Array.isArray(item.stock_recommendations)
                    ? item.stock_recommendations.map(s => `${s.inventory_name || ''} ${s.product_name || ''}`).join(' ')
                    : '';
                const hay = `${item.nama_tanaman || ''} ${formatDiagLabel(item.kelas_diagnosis)} ${item.kelas_diagnosis || ''} ${item.nutrition_result || ''} ${item.kelas_nutrisi || ''} ${item.nutrient_condition || ''} ${item.disease_symptoms || ''} ${item.nutrition_symptoms || ''} ${item.keterangan || ''} ${stockHay}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });
    }

    function renderSvmTable() {
        updateTabCounts();
        const tbody = document.getElementById('svmTableBody');
        const infoEl = document.getElementById('svmTableInfo');
        const prevBtn = document.getElementById('btnSvmPrev');
        const nextBtn = document.getElementById('btnSvmNext');
        const pageBtns = document.getElementById('svmPageButtons');
        if (!tbody) return;

        const filtered = getFilteredDiagnoses();
        const total = filtered.length;
        const totalPages = Math.ceil(total / perPage) || 1;
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const start = (currentPage - 1) * perPage;
        const items = filtered.slice(start, start + perPage);

        if (items.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-gray-400 text-xs">Tidak ada riwayat diagnosis yang sesuai filter.</td></tr>';
        } else {
            tbody.innerHTML = items.map(item => {
                const imgSrc = resolveImageUrl(item);
                const nutMeta = nutritionBadgeMeta(item);
                const diagLabel = formatDiagLabel(item.kelas_diagnosis);
                const disSym = item.disease_symptoms || item.disease_info_rel?.gejala || '';
                const nutSym = item.nutrition_symptoms || item.nutrition_condition_rel?.gejala || '';
                const ketText = (!nutMeta.isHealthy && nutSym)
                    ? nutSym
                    : (disSym || item.keterangan || diagLabel);
                return `
                    <tr class="hover:bg-gray-50/70 transition group">
                        <td class="py-4 pr-3 whitespace-nowrap">
                            <div class="font-medium text-gray-800 whitespace-nowrap">${esc(fmtDate(item.tanggal_diagnosis))}</div>
                        </td>
                        <td class="py-4 px-4 min-w-[160px]">
                            <div class="font-bold text-gray-900 whitespace-nowrap">${esc(formatPlantName(item))}</div>
                        </td>
                        <td class="py-4 px-4 min-w-[110px]">
                            <img src="${esc(imgSrc)}" onerror="this.onerror=null;this.src='/images/beds/bed_a01.jpg';" alt="Foto Daun" class="w-14 h-12 rounded-lg object-cover border border-gray-200 cursor-pointer shrink-0" onclick="selectDiagnosisRow(${item.id})">
                        </td>
                        <td class="py-4 px-4 min-w-[185px]">
                            <span class="inline-flex items-center whitespace-nowrap px-3 py-1 rounded-full text-xs font-semibold border ${classPill(item.kelas_diagnosis)}">
                                ${esc(diagLabel)}
                            </span>
                        </td>
                        <td class="py-4 px-3 whitespace-nowrap">
                            <span class="inline-flex items-center whitespace-nowrap px-2.5 py-1 rounded-full text-xs font-semibold border ${nutMeta.badgeCls}">
                                ${esc(nutMeta.shortLabel)}
                            </span>
                        </td>
                        <td class="py-4 px-3 w-40 max-w-[165px]">
                            <div class="text-xs text-gray-700 truncate max-w-[155px]" title="${esc(ketText)}">${esc(ketText)}</div>
                        </td>
                        <td class="py-4 pl-3 text-right">
                            <div class="inline-flex items-center gap-1.5 justify-end">
                                <button type="button" onclick="viewDiagnosisDetail(${item.id})" class="p-1.5 text-gray-400 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition cursor-pointer" title="Lihat Detail">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </button>
                                <button type="button" onclick="deleteSvmRow(${item.id})" class="p-1.5 text-gray-400 hover:text-red-700 hover:bg-red-50 rounded-lg transition cursor-pointer" title="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>`;
            }).join('');
        }

        if (infoEl) infoEl.textContent = `Menampilkan ${items.length} dari ${total} riwayat diagnosis`;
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
                btn.addEventListener('click', () => { currentPage = i; renderSvmTable(); });
                pageBtns.appendChild(btn);
            }
        }
    }

    async function syncFromApi() {
        try {
            const [plRes, histRes] = await Promise.all([
                apiRequest('/plants?per_page=100&brief=true', { method: 'GET' }),
                apiRequest('/diagnosis/history?per_page=100', { method: 'GET' }),
            ]);
            if (plRes?.ok && Array.isArray(plRes.json?.data)) {
                plantsData = plRes.json.data.filter(isNonDeletedPlant);
                populatePlantSelects();
            }
            if (histRes?.ok && Array.isArray(histRes.json?.data)) {
                diagnosesData = histRes.json.data;
                renderSvmTable();
                renderResultPanel(diagnosesData[0] || null);
            }
        } catch (_) {}
    }

    function getDiagnosisFieldMap() {
        return {
            plant_id: document.getElementById('svmBedeng'),
            file: document.getElementById('svmDropzone'),
            image: document.getElementById('svmDropzone'),
            keterangan: document.getElementById('svmCatatan'),
        };
    }

    function showFormError(err) {
        const errBox = document.getElementById('svmFormError');
        if (typeof window.hidaraRenderFormError === 'function') {
            window.hidaraRenderFormError(errBox, err, getDiagnosisFieldMap());
            return;
        }
        if (!errBox) return;
        const msg = typeof err === 'string' ? err : (err?.text || err?.message || '');
        if (!msg) {
            errBox.classList.add('hidden');
            errBox.textContent = '';
            return;
        }
        errBox.textContent = msg;
        errBox.classList.remove('hidden');
    }

    function rgbToHsv(r, g, b) {
        const rn = r / 255;
        const gn = g / 255;
        const bn = b / 255;
        const max = Math.max(rn, gn, bn);
        const min = Math.min(rn, gn, bn);
        const d = max - min;
        let h = 0;
        if (d !== 0) {
            if (max === rn) {
                h = ((gn - bn) / d) % 6;
            } else if (max === gn) {
                h = (bn - rn) / d + 2;
            } else {
                h = (rn - gn) / d + 4;
            }
            h *= 60;
            if (h < 0) h += 360;
        }
        const s = max === 0 ? 0 : d / max;
        return { h, s, v: max };
    }

    function validateLeafImageFile(file) {
        return new Promise((resolve) => {
            const url = URL.createObjectURL(file);
            const img = new Image();
            img.onload = () => {
                try {
                    if (img.naturalWidth < 100 || img.naturalHeight < 100) {
                        resolve({ ok: false, reason: 'Resolusi foto terlalu kecil. Gunakan foto daun selada yang jelas (minimal 100x100 piksel).' });
                        return;
                    }
                    const sampleSize = 96;
                    const canvas = document.createElement('canvas');
                    canvas.width = sampleSize;
                    canvas.height = sampleSize;
                    const ctx = canvas.getContext('2d');
                    if (!ctx) {
                        resolve({ ok: true });
                        return;
                    }
                    ctx.drawImage(img, 0, 0, sampleSize, sampleSize);
                    const { data } = ctx.getImageData(0, 0, sampleSize, sampleSize);
                    const totalPixels = sampleSize * sampleSize;
                    const centerMin = 18;
                    const centerMax = sampleSize - 18;

                    let greenPixels = 0;
                    let chloroticPixels = 0;
                    let warmPixels = 0;
                    let bluePixels = 0;
                    let centerTotalPixels = 0;
                    let centerGreenPixels = 0;
                    let centerChloroticPixels = 0;
                    let sumV = 0;
                    let sumV2 = 0;

                    for (let idx = 0; idx < totalPixels; idx++) {
                        const i = idx * 4;
                        const r = data[i];
                        const g = data[i + 1];
                        const b = data[i + 2];
                        const { h, s, v } = rgbToHsv(r, g, b);
                        sumV += v;
                        sumV2 += v * v;

                        const x = idx % sampleSize;
                        const y = Math.floor(idx / sampleSize);
                        const inCenter = x >= centerMin && x < centerMax && y >= centerMin && y < centerMax;
                        if (inCenter) centerTotalPixels++;

                        const isGreenLeaf = h >= 62 && h <= 165 && s >= 0.18 && v >= 0.14 && g > r && g >= b;
                        const isChloroticLeaf = !isGreenLeaf && h >= 45 && h < 62 && s >= 0.22 && v >= 0.20 && g >= r * 0.85 && g > b * 1.15;
                        const isWarmNonLeaf = (h < 42 || h > 330) && s >= 0.18 && v >= 0.20;
                        const isBlueNonLeaf = h > 175 && h < 270 && s >= 0.22 && v >= 0.18;

                        if (isGreenLeaf) {
                            greenPixels++;
                            if (inCenter) centerGreenPixels++;
                        } else if (isChloroticLeaf) {
                            chloroticPixels++;
                            if (inCenter) centerChloroticPixels++;
                        } else if (isWarmNonLeaf) {
                            warmPixels++;
                        } else if (isBlueNonLeaf) {
                            bluePixels++;
                        }
                    }

                    const avgV = sumV / totalPixels;
                    const stdV = Math.sqrt(Math.max(0, (sumV2 / totalPixels) - (avgV * avgV)));
                    const greenRatio = greenPixels / totalPixels;
                    const foliageRatio = (greenPixels + chloroticPixels) / totalPixels;
                    const centerGreenRatio = centerTotalPixels > 0 ? centerGreenPixels / centerTotalPixels : 0;
                    const centerFoliageRatio = centerTotalPixels > 0 ? (centerGreenPixels + centerChloroticPixels) / centerTotalPixels : 0;
                    const warmRatio = warmPixels / totalPixels;
                    const blueRatio = bluePixels / totalPixels;

                    if (avgV < 0.09) {
                        resolve({ ok: false, reason: 'Foto terlalu gelap sehingga daun selada tidak terlihat. Ambil foto di tempat yang lebih terang' });
                        return;
                    }
                    if (avgV > 0.93 && foliageRatio < 0.15) {
                        resolve({ ok: false, reason: 'Foto terlalu terang/polos dan bukan merupakan foto daun selada' });
                        return;
                    }
                    if (stdV < 0.025) {
                        resolve({ ok: false, reason: 'Foto terlihat polos atau bukan foto nyata daun selada. Ambil foto daun selada secara langsung' });
                        return;
                    }
                    if ((warmRatio > 0.45 && greenRatio < 0.12) || (blueRatio > 0.45 && greenRatio < 0.12)) {
                        resolve({ ok: false, reason: 'Foto didominasi objek selain daun selada. Pastikan foto fokus pada daun selada' });
                        return;
                    }

                    const isValidChloroticLeaf = foliageRatio >= 0.35 && centerFoliageRatio >= 0.40 && greenRatio >= 0.04;
                    if (!isValidChloroticLeaf && (greenRatio < 0.09 || foliageRatio < 0.16)) {
                        resolve({ ok: false, reason: 'Foto tidak terdeteksi sebagai daun selada. Pastikan area daun hijau terlihat cukup jelas pada foto' });
                        return;
                    }
                    if (!isValidChloroticLeaf && (centerGreenRatio < 0.10 || centerFoliageRatio < 0.18)) {
                        resolve({ ok: false, reason: 'Objek daun selada tidak terlihat dominan di bagian tengah foto. Arahkan kamera lebih dekat ke daun selada' });
                        return;
                    }

                    resolve({ ok: true });
                } catch (_) {
                    resolve({ ok: true });
                } finally {
                    URL.revokeObjectURL(url);
                }
            };
            img.onerror = () => {
                URL.revokeObjectURL(url);
                resolve({ ok: false, reason: 'File gambar rusak atau tidak dapat dibaca' });
            };
            img.src = url;
        });
    }

    async function applySelectedPhotoFile(file) {
        if (!file) return;
        showFormError('');
        const isImage = (file.type && file.type.startsWith('image/')) || /\.(jpg|jpeg|png)$/i.test(file.name || '');
        if (!isImage) {
            selectedPhotoFile = null;
            showFormError({ field: 'file', label: 'Foto Daun', message: 'Format file harus berupa gambar JPG atau PNG' });
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            selectedPhotoFile = null;
            showFormError({ field: 'file', label: 'Foto Daun', message: 'Ukuran foto maksimal 5 MB' });
            return;
        }

        const check = await validateLeafImageFile(file);
        if (!check.ok) {
            selectedPhotoFile = null;
            const previewImg = document.getElementById('svmUploadPreviewImg');
            if (previewImg) previewImg.removeAttribute('src');
            document.getElementById('svmUploadPreviewWrap')?.classList.add('hidden');
            document.getElementById('svmUploadIcon')?.classList.remove('hidden');
            const fileEl = document.getElementById('svmFileInput');
            const camEl = document.getElementById('svmCameraInput');
            if (fileEl) fileEl.value = '';
            if (camEl) camEl.value = '';
            document.getElementById('svmUploadTitle').textContent = 'Foto bukan daun selada';
            document.getElementById('svmFileNameLabel').textContent = 'Pilih atau ambil ulang foto daun selada';
            showFormError({ field: 'file', label: 'Foto Daun', message: check.reason });
            return;
        }

        const reader = new FileReader();
        reader.onload = ev => {
            if (ev.target?.result) {
                document.getElementById('svmUploadPreviewImg').src = ev.target.result;
                document.getElementById('svmUploadPreviewWrap').classList.remove('hidden');
                document.getElementById('svmUploadIcon').classList.add('hidden');
            }
        };
        reader.readAsDataURL(file);

        selectedPhotoFile = file;
        document.getElementById('svmUploadTitle').textContent = file.name || 'foto-daun.jpg';
        document.getElementById('svmFileNameLabel').textContent = `${(file.size / 1024).toFixed(0)} KB • Siap diperiksa`;
    }

    function stopCameraStream() {
        if (cameraStream) {
            cameraStream.getTracks().forEach(track => track.stop());
            cameraStream = null;
        }
        const videoEl = document.getElementById('diagCameraVideo');
        if (videoEl) videoEl.srcObject = null;
    }

    window.openStoragePicker = function () {
        const input = document.getElementById('svmFileInput');
        if (input) {
            input.value = '';
            input.click();
        }
    };

    window.openCameraPicker = async function () {
        showFormError('');
        const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)
            || (window.matchMedia && window.matchMedia('(pointer: coarse)').matches && 'ontouchstart' in window);

        const camInput = document.getElementById('svmCameraInput');
        if (isMobile) {
            if (camInput) {
                camInput.value = '';
                camInput.click();
            }
            return;
        }

        if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
            if (camInput) {
                camInput.value = '';
                camInput.click();
            }
            return;
        }

        const modal = document.getElementById('diagCameraModal');
        const video = document.getElementById('diagCameraVideo');
        const statusEl = document.getElementById('diagCameraStatus');
        const captureBtn = document.getElementById('btnCaptureCamera');

        if (!modal || !video) return;

        modal.classList.remove('hidden');
        if (statusEl) {
            statusEl.textContent = 'Menyiapkan kamera...';
            statusEl.classList.remove('hidden');
        }
        if (captureBtn) captureBtn.disabled = true;

        try {
            stopCameraStream();
            cameraStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false,
            });
            video.srcObject = cameraStream;
            await video.play();
            statusEl?.classList.add('hidden');
            if (captureBtn) captureBtn.disabled = false;
        } catch (_) {
            window.closeCameraModal();
            showFormError('Kamera tidak dapat diakses atau tidak tersedia. Pastikan izin kamera aktif atau gunakan tombol Penyimpanan.');
        }
    };

    window.closeCameraModal = function () {
        stopCameraStream();
        document.getElementById('diagCameraModal')?.classList.add('hidden');
    };

    window.captureCameraPhoto = function () {
        const video = document.getElementById('diagCameraVideo');
        if (!video || !video.videoWidth || !video.videoHeight) return;

        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        canvas.toBlob(async blob => {
            if (!blob) return;
            const file = new File([blob], `foto-daun-${Date.now()}.jpg`, { type: 'image/jpeg' });
            window.closeCameraModal();
            await applySelectedPhotoFile(file);
        }, 'image/jpeg', 0.92);
    };

    window.focusDiagnosisUpload = function () {
        document.getElementById('uploadCitraSection')?.scrollIntoView({ behavior: 'smooth' });
        document.getElementById('svmBedeng')?.focus();
    };

    window.setSvmTab = function (tab) {
        svmActiveTab = tab;
        currentPage = 1;
        const map = { semua: 'tabSvmSemua', prima: 'tabSvmPrima', nutrisi: 'tabSvmNutrisi' };
        Object.entries(map).forEach(([k, id]) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.className = k === tab
                ? 'px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#0e5f38] text-white shadow-xs transition cursor-pointer'
                : 'px-3.5 py-1.5 rounded-lg text-xs font-semibold text-gray-600 hover:text-gray-900 transition cursor-pointer';
        });
        renderSvmTable();
    };

    window.handleSvmImageUploaded = function (e) {
        const file = e.target.files?.[0];
        if (file) applySelectedPhotoFile(file);
    };

    window.resetSvmForm = function () {
        selectedPhotoFile = null;
        const fileEl = document.getElementById('svmFileInput');
        const camEl = document.getElementById('svmCameraInput');
        if (fileEl) fileEl.value = '';
        if (camEl) camEl.value = '';
        document.getElementById('svmCatatan').value = '';
        showFormError('');
        document.getElementById('svmUploadPreviewWrap').classList.add('hidden');
        document.getElementById('svmUploadIcon').classList.remove('hidden');
        document.getElementById('svmUploadTitle').textContent = 'Ambil atau Pilih Foto Daun';
        document.getElementById('svmFileNameLabel').textContent = 'JPG atau PNG • Maks. 5 MB';
        document.getElementById('svmTanggal').value = fmtDate(new Date().toISOString());
    };

    function setScanningState(isScanning) {
        const previewOverlay = document.getElementById('svmScanOverlay');
        const scanStateEl = document.getElementById('diagScanningState');
        const emptyEl = document.getElementById('diagEmptyState');
        const contentEl = document.getElementById('diagResultContent');
        const scanImg = document.getElementById('diagScanPreviewImg');
        const uploadImg = document.getElementById('svmUploadPreviewImg');

        if (isScanning) {
            if (scanImg && uploadImg?.src) {
                scanImg.src = uploadImg.src;
            }
            document.getElementById('diagMobileResultModal')?.classList.add('hidden');
            showMobileFab(false);
            previewOverlay?.classList.remove('hidden');
            emptyEl?.classList.add('hidden');
            contentEl?.classList.add('hidden');
            scanStateEl?.classList.remove('hidden');
            return;
        }

        previewOverlay?.classList.add('hidden');
        scanStateEl?.classList.add('hidden');
        if (activeDiagnosis) {
            emptyEl?.classList.add('hidden');
            contentEl?.classList.remove('hidden');
            if (mobileResultDismissed) {
                showMobileFab(true);
            }
        } else {
            emptyEl?.classList.remove('hidden');
            contentEl?.classList.add('hidden');
        }
    }

    window.handleRunSvm = async function (e) {
        e.preventDefault();
        showFormError('');

        const plantId = document.getElementById('svmBedeng').value;
        if (!plantId) {
            showFormError({ field: 'plant_id', label: 'Tanaman', message: 'Pilih tanaman terlebih dahulu.' });
            return;
        }

        if (!selectedPhotoFile) {
            showFormError({ field: 'file', label: 'Foto Daun', message: 'Ambil foto lewat kamera atau pilih foto daun selada terlebih dahulu.' });
            return;
        }

        const leafCheck = await validateLeafImageFile(selectedPhotoFile);
        if (!leafCheck.ok) {
            selectedPhotoFile = null;
            showFormError({ field: 'file', label: 'Foto Daun', message: leafCheck.reason });
            return;
        }

        const btn = document.getElementById('btnRunSvm');
        btn.disabled = true;
        btn.querySelector('span').textContent = 'Memindai Foto...';
        setScanningState(true);

        try {
            const form = new FormData();
            form.append('file', selectedPhotoFile);
            form.append('plant_id', plantId);
            form.append('plant_part', 'daun');
            form.append('sumber_data', 'upload_aplikasi');
            const catatan = document.getElementById('svmCatatan').value.trim();
            if (catatan) form.append('keterangan', catatan);

            const [res] = await Promise.all([
                apiRequest('/diagnosis/predict', {
                    method: 'POST',
                    body: form,
                }),
                new Promise(resolve => setTimeout(resolve, 1200)),
            ]);
            if (!res) return;

            if (res.ok && res.json?.data) {
                const detail = res.json.data;
                const diagClass = String(detail.kelas_diagnosis || '');
                const rejectedByModel = detail.is_lettuce === false
                    || detail.is_leaf === false
                    || detail.is_valid_plant === false
                    || /^(non_?lettuce|not_?lettuce|bukan_?selada|non_?leaf|invalid_?image|unknown)$/i.test(diagClass.trim());

                if (rejectedByModel) {
                    showFormError({
                        field: 'file',
                        label: 'Foto Daun',
                        message: 'Foto yang dikirim tidak dikenali sebagai daun selada sehingga proses diagnosis dibatalkan.',
                    });
                    return;
                }

                diagnosesData = [detail, ...diagnosesData.filter(d => Number(d.id) !== Number(detail.id))];
                mobileResultDismissed = false;
                renderResultPanel(detail, true);
                renderSvmTable();
                window.resetSvmForm();
                if (window.innerWidth < 1024) {
                    window.openMobileResultPopup(detail);
                }
            } else {
                showFormError(extractApiError(res.json, 'Gagal memproses diagnosis foto.'));
            }
        } catch (_) {
            showFormError('Tidak dapat terhubung ke layanan server. Silakan coba lagi.');
        } finally {
            setScanningState(false);
            btn.disabled = false;
            btn.querySelector('span').textContent = 'Periksa & Simpan';
        }
    };

    window.selectDiagnosisRow = function (id) {
        const item = diagnosesData.find(d => Number(d.id) === Number(id));
        if (!item) return;
        renderResultPanel(item);
        if (window.innerWidth < 1024) {
            window.openMobileResultPopup(item);
        }
    };

    function setupImageZoomViewport({ viewportId, imgId, pctId, zoomInId, zoomOutId, resetId }) {
        const viewport = document.getElementById(viewportId);
        const img = document.getElementById(imgId);
        const pctEl = document.getElementById(pctId);
        const zoomInBtn = document.getElementById(zoomInId);
        const zoomOutBtn = document.getElementById(zoomOutId);
        const resetBtn = document.getElementById(resetId);
        if (!viewport || !img) return null;

        const MIN_SCALE = 1;
        const MAX_SCALE = 4;
        let scale = 1;
        let panX = 0;
        let panY = 0;

        const pointers = new Map();
        let dragOriginX = 0;
        let dragOriginY = 0;
        let startPanX = 0;
        let startPanY = 0;
        let moved = false;
        let pinchStartDist = 0;
        let pinchStartScale = 1;
        let lastMidX = 0;
        let lastMidY = 0;
        let lastTapTime = 0;
        let windowBound = false;

        function clampPan(nextX, nextY, targetScale) {
            if (targetScale <= MIN_SCALE) return { x: 0, y: 0 };
            const maxX = Math.max(0, (viewport.clientWidth * (targetScale - 1)) / 2);
            const maxY = Math.max(0, (viewport.clientHeight * (targetScale - 1)) / 2);
            return {
                x: Math.min(Math.max(nextX, -maxX), maxX),
                y: Math.min(Math.max(nextY, -maxY), maxY),
            };
        }

        function updateUi(animate = false) {
            img.style.transition = animate ? 'transform 0.2s cubic-bezier(0.22, 1, 0.36, 1)' : 'none';
            img.style.transform = `translate3d(${panX}px, ${panY}px, 0) scale(${scale})`;

            if (pctEl) pctEl.textContent = `${Math.round(scale * 100)}%`;
            if (zoomOutBtn) zoomOutBtn.disabled = scale <= MIN_SCALE + 0.01;
            if (zoomInBtn) zoomInBtn.disabled = scale >= MAX_SCALE - 0.01;
            if (resetBtn) resetBtn.classList.toggle('hidden', scale <= MIN_SCALE + 0.01);

            const isDragging = pointers.size === 1 && scale > MIN_SCALE && moved;
            viewport.classList.toggle('cursor-zoom-in', scale <= MIN_SCALE + 0.01);
            viewport.classList.toggle('cursor-grab', scale > MIN_SCALE + 0.01 && !isDragging);
            viewport.classList.toggle('cursor-grabbing', isDragging);
        }

        function setZoomAtPoint(targetScale, localCenterX = 0, localCenterY = 0, animate = false) {
            const clampedScale = Math.min(Math.max(targetScale, MIN_SCALE), MAX_SCALE);
            if (clampedScale <= MIN_SCALE) {
                scale = 1;
                panX = 0;
                panY = 0;
                updateUi(animate);
                return;
            }
            const ratio = clampedScale / scale;
            const rawX = localCenterX - (localCenterX - panX) * ratio;
            const rawY = localCenterY - (localCenterY - panY) * ratio;
            const clamped = clampPan(rawX, rawY, clampedScale);
            scale = clampedScale;
            panX = clamped.x;
            panY = clamped.y;
            updateUi(animate);
        }

        function getLocalPoint(clientX, clientY) {
            const rect = viewport.getBoundingClientRect();
            return {
                x: clientX - rect.left - rect.width / 2,
                y: clientY - rect.top - rect.height / 2,
            };
        }

        function onWindowMove(e) {
            if (!viewport.isConnected) {
                pointers.clear();
                detachWindowListeners();
                return;
            }
            if (!pointers.has(e.pointerId)) return;
            pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });

            if (pointers.size === 2) {
                const pts = Array.from(pointers.values());
                const dist = Math.hypot(pts[1].x - pts[0].x, pts[1].y - pts[0].y);
                const midX = (pts[0].x + pts[1].x) / 2;
                const midY = (pts[0].y + pts[1].y) / 2;
                const pt = getLocalPoint(midX, midY);

                panX += midX - lastMidX;
                panY += midY - lastMidY;
                lastMidX = midX;
                lastMidY = midY;

                setZoomAtPoint(pinchStartScale * (dist / pinchStartDist), pt.x, pt.y, false);
                return;
            }

            if (pointers.size === 1 && scale > MIN_SCALE) {
                const dx = e.clientX - dragOriginX;
                const dy = e.clientY - dragOriginY;
                const threshold = e.pointerType === 'touch' ? 8 : 4;
                if (!moved && Math.hypot(dx, dy) > threshold) moved = true;
                if (moved) {
                    const clamped = clampPan(startPanX + dx, startPanY + dy, scale);
                    panX = clamped.x;
                    panY = clamped.y;
                    updateUi(false);
                }
            }
        }

        function releasePointer(e) {
            if (!viewport.isConnected) {
                pointers.clear();
                detachWindowListeners();
                return;
            }
            if (!pointers.has(e.pointerId)) return;
            pointers.delete(e.pointerId);

            if (pointers.size === 1) {
                const remaining = Array.from(pointers.values())[0];
                dragOriginX = remaining.x;
                dragOriginY = remaining.y;
                startPanX = panX;
                startPanY = panY;
                moved = true;
            } else if (pointers.size === 0) {
                detachWindowListeners();
                if (e.type === 'pointerup' && !moved) {
                    const now = Date.now();
                    if (now - lastTapTime < 280) {
                        const pt = getLocalPoint(e.clientX, e.clientY);
                        setZoomAtPoint(scale > 1.05 ? 1 : 2.2, pt.x, pt.y, true);
                        lastTapTime = 0;
                    } else {
                        lastTapTime = now;
                    }
                }
                moved = false;
            }
            updateUi(false);
        }

        function attachWindowListeners() {
            if (windowBound) return;
            windowBound = true;
            window.addEventListener('pointermove', onWindowMove);
            window.addEventListener('pointerup', releasePointer);
            window.addEventListener('pointercancel', releasePointer);
        }

        function detachWindowListeners() {
            if (!windowBound) return;
            windowBound = false;
            window.removeEventListener('pointermove', onWindowMove);
            window.removeEventListener('pointerup', releasePointer);
            window.removeEventListener('pointercancel', releasePointer);
        }

        zoomInBtn?.addEventListener('click', () => setZoomAtPoint(scale + 0.5, 0, 0, true));
        zoomOutBtn?.addEventListener('click', () => setZoomAtPoint(scale - 0.5, 0, 0, true));
        resetBtn?.addEventListener('click', () => setZoomAtPoint(1, 0, 0, true));

        viewport.addEventListener('wheel', e => {
            e.preventDefault();
            const pt = getLocalPoint(e.clientX, e.clientY);
            const delta = e.deltaY < 0 ? 0.28 : -0.28;
            setZoomAtPoint(scale + delta, pt.x, pt.y, false);
        }, { passive: false });

        viewport.addEventListener('pointerdown', e => {
            if (e.button !== undefined && e.button !== 0 && e.pointerType === 'mouse') return;
            pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
            attachWindowListeners();

            if (pointers.size === 1) {
                dragOriginX = e.clientX;
                dragOriginY = e.clientY;
                startPanX = panX;
                startPanY = panY;
                moved = false;
                updateUi(false);
            } else if (pointers.size === 2) {
                const pts = Array.from(pointers.values());
                pinchStartDist = Math.max(1, Math.hypot(pts[1].x - pts[0].x, pts[1].y - pts[0].y));
                pinchStartScale = scale;
                lastMidX = (pts[0].x + pts[1].x) / 2;
                lastMidY = (pts[0].y + pts[1].y) / 2;
                moved = true;
            }
        });

        updateUi(false);

        return {
            reset() {
                pointers.clear();
                detachWindowListeners();
                lastTapTime = 0;
                moved = false;
                setZoomAtPoint(1, 0, 0, false);
            },
        };
    }

    let mobileZoomCtrl = null;
    function ensureMobileZoom() {
        if (!mobileZoomCtrl) {
            mobileZoomCtrl = setupImageZoomViewport({
                viewportId: 'diagMobileZoomViewport',
                imgId: 'diagMobileImage',
                pctId: 'diagMobileZoomPct',
                zoomInId: 'btnMobileZoomIn',
                zoomOutId: 'btnMobileZoomOut',
                resetId: 'btnMobileZoomReset',
            });
        }
        return mobileZoomCtrl;
    }

    function showModalForItem(item) {
        if (!item) return;
        const fields = extractDiagnosisFields(item);
        document.getElementById('diagDetailTitle').textContent = `Detail Diagnosis (${fields.diagLabel})`;
        const stockSectionHtml = fields.stockInfo.hasItems
            ? `<div class="pt-3 border-t border-gray-200">
                    <span class="text-gray-700 font-bold block mb-2">Rekomendasi Barang</span>
                    <div class="bg-white rounded-xl border border-gray-100 divide-y divide-gray-100 overflow-hidden">${fields.stockInfo.html}</div>
               </div>`
            : '';

        document.getElementById('diagDetailBody').innerHTML = `
            <div id="diagDetailZoomViewport" style="touch-action: none;" class="relative rounded-xl overflow-hidden border border-gray-200 bg-gray-950 h-56 sm:h-64 select-none touch-none cursor-zoom-in">
                <img id="diagDetailZoomImg" src="${esc(fields.imageUrl)}" onerror="this.onerror=null;this.src='/images/beds/bed_a01.jpg';" alt="Foto Daun" draggable="false" class="w-full h-full object-contain origin-center will-change-transform pointer-events-none">
                <div class="absolute bottom-2.5 right-2.5 z-10 inline-flex items-center gap-1 px-1.5 py-1 rounded-full bg-gray-950/75 backdrop-blur-md border border-white/15 text-white shadow-lg" onpointerdown="event.stopPropagation()" onclick="event.stopPropagation()">
                    <button type="button" id="btnDetailZoomOut" class="w-8 h-8 sm:w-7 sm:h-7 rounded-full hover:bg-white/15 active:scale-90 flex items-center justify-center transition cursor-pointer touch-manipulation disabled:opacity-35 disabled:cursor-not-allowed" aria-label="Perkecil gambar" title="Perkecil (Zoom Out)">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 12h14"/></svg>
                    </button>
                    <span id="diagDetailZoomPct" class="min-w-[40px] text-center text-[11px] font-semibold tabular-nums select-none">100%</span>
                    <button type="button" id="btnDetailZoomIn" class="w-8 h-8 sm:w-7 sm:h-7 rounded-full hover:bg-white/15 active:scale-90 flex items-center justify-center transition cursor-pointer touch-manipulation disabled:opacity-35 disabled:cursor-not-allowed" aria-label="Perbesar gambar" title="Perbesar (Zoom In)">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                    </button>
                    <button type="button" id="btnDetailZoomReset" class="hidden px-2 h-8 sm:h-7 rounded-full hover:bg-white/15 active:scale-95 text-[10.5px] font-semibold text-emerald-300 transition cursor-pointer touch-manipulation" aria-label="Reset ukuran gambar" title="Reset Zoom">
                        Reset
                    </button>
                </div>
            </div>
            <div class="p-4 bg-gray-50 rounded-xl space-y-3">
                <div class="flex justify-between gap-2"><span class="text-gray-500">Tanaman:</span> <span class="font-bold text-gray-900 text-right">${esc(fields.plantName)}</span></div>
                <div class="flex justify-between gap-2"><span class="text-gray-500">Waktu Diagnosis:</span> <span class="font-medium text-gray-800 text-right">${esc(fields.metaText)}</span></div>
                <div class="flex justify-between gap-2 items-center"><span class="text-gray-500">Hasil Penyakit (AI):</span> <span class="font-bold text-emerald-700 text-right">${esc(fields.diagLabel)}${fields.diagConfText ? ' (' + esc(fields.diagConfText) + ')' : ''}</span></div>
                ${fields.diseaseWarning ? `<div class="rounded-xl bg-amber-50 border border-amber-200 px-3 py-2.5 text-[11.5px] text-amber-800 leading-relaxed"><span class="font-bold text-amber-900 block mb-0.5">Peringatan Verifikasi AI</span>${esc(fields.diseaseWarning)}</div>` : ''}
                <div class="pt-2 border-t border-gray-200"><span class="text-gray-500 block mb-1.5 font-semibold">Deteksi Kondisi Nutrisi:</span><div class="p-3 bg-white rounded-xl border border-gray-100">${fields.nutHtml}</div></div>
                <div class="pt-2 border-t border-gray-200"><span class="text-gray-500 block mb-1.5 font-semibold">Gejala &amp; Catatan:</span><div class="space-y-2">${fields.symptomsHtml}</div></div>
                <div class="pt-2 border-t border-gray-200"><span class="text-gray-500 block mb-1 font-semibold">Saran Penanganan:</span><div class="text-gray-800 leading-relaxed">${formatNumberedHtml(fields.recText, fields.recBadgeCls)}</div></div>
                ${stockSectionHtml}
            </div>`;
        document.getElementById('diagDetailModal').classList.remove('hidden');
        setupImageZoomViewport({
            viewportId: 'diagDetailZoomViewport',
            imgId: 'diagDetailZoomImg',
            pctId: 'diagDetailZoomPct',
            zoomInId: 'btnDetailZoomIn',
            zoomOutId: 'btnDetailZoomOut',
            resetId: 'btnDetailZoomReset',
        });
    }

    window.useDiagnosisStockItem = function (stockId, diagId) {
        const targetItem = diagnosesData.find(d => Number(d.id) === Number(diagId)) || activeDiagnosis;
        const recs = Array.isArray(targetItem?.stock_recommendations) ? targetItem.stock_recommendations : [];
        const rec = recs.find(r => Number(r.inventory_item_id) === Number(stockId));
        const plantName = targetItem ? formatPlantName(targetItem) : 'Tanaman';
        const diagLabel = targetItem ? formatDiagLabel(targetItem.kelas_diagnosis) : 'Diagnosis';

        if (typeof window.openUseStockModal !== 'function') return;
        window.openUseStockModal({
            stockId: Number(stockId),
            itemName: rec?.inventory_name || rec?.product_name || 'Barang Gudang',
            availableQty: Number(rec?.jumlah_stok ?? 1),
            unit: rec?.satuan || 'unit',
            note: `Penanganan ${diagLabel} pada ${plantName}`,
            onSuccess: (resData) => {
                const newQty = Number(resData?.sisa_stok ?? 0);
                const newLow = Boolean(resData?.is_low_stock);
                const updateRecs = item => {
                    if (!item || !Array.isArray(item.stock_recommendations)) return item;
                    return {
                        ...item,
                        stock_recommendations: item.stock_recommendations.map(r => {
                            if (Number(r.inventory_item_id) !== Number(stockId)) return r;
                            return {
                                ...r,
                                jumlah_stok: newQty,
                                available: newQty > 0,
                                is_low_stock: newLow,
                            };
                        }),
                    };
                };
                diagnosesData = diagnosesData.map(updateRecs);
                if (activeDiagnosis) {
                    activeDiagnosis = updateRecs(activeDiagnosis);
                    renderResultPanel(activeDiagnosis);
                }
                const detailModal = document.getElementById('diagDetailModal');
                if (detailModal && !detailModal.classList.contains('hidden')) {
                    const updatedTarget = diagnosesData.find(d => Number(d.id) === Number(targetItem?.id)) || activeDiagnosis;
                    if (updatedTarget) showModalForItem(updatedTarget);
                }
            },
        });
    };

    window.openActiveDiagnosisModal = function () {
        if (activeDiagnosis) showModalForItem(activeDiagnosis);
    };

    window.viewDiagnosisDetail = async function (id) {
        const existing = diagnosesData.find(d => Number(d.id) === Number(id));
        if (existing) renderResultPanel(existing);
        try {
            const res = await apiRequest(`/diagnosis/${id}`, { method: 'GET' });
            if (res?.ok && res.json?.data) {
                diagnosesData = diagnosesData.map(d => Number(d.id) === Number(id) ? res.json.data : d);
                renderResultPanel(res.json.data);
                showModalForItem(res.json.data);
                return;
            }
        } catch (_) {}
        if (existing) showModalForItem(existing);
    };

    window.closeDiagDetailModal = function () {
        document.getElementById('diagDetailModal').classList.add('hidden');
    };

    window.deleteSvmRow = function (id) {
        const item = diagnosesData.find(d => Number(d.id) === Number(id));
        const subject = item ? formatPlantName(item) : null;

        window.hidaraConfirmDelete({
            title: 'Hapus Riwayat Diagnosis?',
            prefix: 'Riwayat diagnosis ',
            subject,
            suffix: ' akan dihapus secara permanen dan tidak dapat dikembalikan.',
            onConfirm: async () => {
                try {
                    const res = await apiRequest(`/diagnosis/${id}`, { method: 'DELETE' });
                    if (!res) return;
                    if (res.ok) {
                        diagnosesData = diagnosesData.filter(d => Number(d.id) !== Number(id));
                        renderSvmTable();
                        renderResultPanel(diagnosesData[0] || null);
                    }
                } catch (_) {}
            },
        });
    };

    window.exportDiagnosisCsv = function () {
        const rows = [
            ['Tanggal', 'Tanaman', 'Hasil Penyakit', 'Confidence Penyakit', 'Kondisi Nutrisi', 'Status Nutrisi', 'Gejala', 'Rekomendasi Barang (Stok/Beli)', 'Petugas', 'Saran Penanganan'],
            ...diagnosesData.map(d => {
                const stockText = Array.isArray(d.stock_recommendations)
                    ? d.stock_recommendations.map(s => `${s.inventory_name || s.product_name} [${s.action_label}${s.available ? ': ' + formatStockQty(s.jumlah_stok) + ' ' + (s.satuan || '') : ''}]`).join('; ')
                    : '';
                const symText = [d.disease_symptoms, d.nutrition_symptoms].filter(Boolean).join(' | ');
                return [
                    d.tanggal_diagnosis || '',
                    formatPlantName(d),
                    formatDiagLabel(d.kelas_diagnosis),
                    d.confidence != null ? fmtPct(d.confidence) : '',
                    d.nutrition_result || d.nutrient_condition || '',
                    d.status_nutrisi || '',
                    symText || d.keterangan || '',
                    stockText,
                    d.diagnosed_by_nama || '',
                    d.rekomendasi || '',
                ];
            }),
        ];
        const csv = rows.map(r => r.map(v => `"${String(v ?? '').replace(/"/g, '""')}"`).join(',')).join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `diagnosis-kesehatan-hidara-${new Date().toISOString().slice(0, 10)}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    };

    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('svmTanggal').value = fmtDate(new Date().toISOString());
        document.getElementById('svmSearchInput')?.addEventListener('input', () => { currentPage = 1; renderSvmTable(); });
        document.getElementById('svmBedengFilter')?.addEventListener('change', () => { currentPage = 1; renderSvmTable(); });
        document.getElementById('svmStatusFilter')?.addEventListener('change', () => { currentPage = 1; renderSvmTable(); });
        document.getElementById('svmNutritionFilter')?.addEventListener('change', () => { currentPage = 1; renderSvmTable(); });
        document.getElementById('btnSvmPrev')?.addEventListener('click', () => { if (currentPage > 1) { currentPage--; renderSvmTable(); } });
        document.getElementById('btnSvmNext')?.addEventListener('click', () => {
            const totalPages = Math.ceil(getFilteredDiagnoses().length / perPage) || 1;
            if (currentPage < totalPages) { currentPage++; renderSvmTable(); }
        });

        const dropzone = document.getElementById('svmDropzone');
        if (dropzone) {
            ['dragenter', 'dragover'].forEach(evt => {
                dropzone.addEventListener(evt, ev => {
                    ev.preventDefault();
                    dropzone.classList.add('border-[#0e5f38]', 'bg-emerald-50/70');
                });
            });
            ['dragleave', 'drop'].forEach(evt => {
                dropzone.addEventListener(evt, ev => {
                    ev.preventDefault();
                    dropzone.classList.remove('border-[#0e5f38]', 'bg-emerald-50/70');
                });
            });
            dropzone.addEventListener('drop', ev => {
                const file = ev.dataTransfer?.files?.[0];
                if (file) applySelectedPhotoFile(file);
            });
        }

        document.addEventListener('keydown', ev => {
            if (ev.key !== 'Escape') return;
            if (!document.getElementById('diagCameraModal')?.classList.contains('hidden')) {
                window.closeCameraModal();
            }
            if (!document.getElementById('diagMobileResultModal')?.classList.contains('hidden')) {
                window.closeMobileResultPopup();
            }
            if (!document.getElementById('diagDetailModal')?.classList.contains('hidden')) {
                window.closeDiagDetailModal();
            }
        });
        window.addEventListener('pagehide', stopCameraStream);

        initDraggableMobileFab();
        populatePlantSelects();
        renderSvmTable();
        renderResultPanel(activeDiagnosis);
        syncFromApi();
        window.addEventListener('pageshow', ev => {
            if (ev.persisted) {
                syncFromApi();
            }
        });
    });
})();
</script>
@endpush
