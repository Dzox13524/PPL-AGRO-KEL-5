@props(['active' => 'tanaman'])

<aside id="mainSidebar"
       class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] bg-white border-r border-gray-100 flex flex-col justify-between shrink-0 h-full lg:h-screen lg:static lg:w-64 lg:translate-x-0 -translate-x-full transition-transform duration-300 ease-in-out select-none shadow-2xl lg:shadow-none">
    {{-- Top Section --}}
    <div class="p-6">
        {{-- Logo Brand & Mobile Close Button --}}
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div>
                    <h1 class="text-[17px] font-bold text-gray-900 tracking-tight leading-tight">Hidara</h1>
                    <p class="text-[9.5px] font-bold tracking-widest text-[#147a46] uppercase">SMART FARM</p>
                </div>
            </div>

            <button type="button"
                    id="sidebarCloseBtn"
                    class="lg:hidden p-2 text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-xl transition cursor-pointer"
                    aria-label="Tutup navigasi">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Navigation Menu --}}
        <nav class="mt-7 space-y-1">
            {{-- 1. Manajemen Tanaman --}}
            <a href="{{ route('karyawan.tanaman') }}"
               class="relative flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[13.5px] transition-all duration-150 {{ $active === 'tanaman' ? 'text-gray-900 font-semibold' : 'text-gray-500 hover:text-gray-900 hover:bg-gray-50 font-normal' }}">
                @if($active === 'tanaman')
                    <span class="absolute -left-6 top-1/2 -translate-y-1/2 w-1.5 h-8 rounded-r-full bg-[#147a46]" aria-hidden="true"></span>
                @endif
                <img src="/icons/icon_potted_plant.png" alt="Manajemen Tanaman" class="w-5 h-5 object-contain {{ $active === 'tanaman' ? '' : 'opacity-60' }}">
                <span>Manajemen Tanaman</span>
            </a>

            {{-- 2. Log Pertumbuhan --}}
            <a href="{{ route('karyawan.monitoring') }}"
               class="relative flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[13.5px] transition-all duration-150 {{ $active === 'monitoring' ? 'text-gray-900 font-semibold' : 'text-gray-500 hover:text-gray-900 hover:bg-gray-50 font-normal' }}">
                @if($active === 'monitoring')
                    <span class="absolute -left-6 top-1/2 -translate-y-1/2 w-1.5 h-8 rounded-r-full bg-[#147a46]" aria-hidden="true"></span>
                @endif
                <img src="/icons/icon_growth_plant.png" alt="Monitoring dan Log Pertumbuhan" class="w-5 h-5 object-contain {{ $active === 'monitoring' ? '' : 'opacity-60' }}">
                <span>Log Pertumbuhan</span>
            </a>

            {{-- 3. Diagnosis Penyakit --}}
            <a href="{{ route('karyawan.diagnosis') }}"
               class="relative flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[13.5px] transition-all duration-150 {{ $active === 'diagnosis' ? 'text-gray-900 font-semibold' : 'text-gray-500 hover:text-gray-900 hover:bg-gray-50 font-normal' }}">
                @if($active === 'diagnosis')
                    <span class="absolute -left-6 top-1/2 -translate-y-1/2 w-1.5 h-8 rounded-r-full bg-[#147a46]" aria-hidden="true"></span>
                @endif
                <img src="/icons/icon_diagnosis.png" alt="Diagnosis Penyakit" class="w-5 h-5 object-contain {{ $active === 'diagnosis' ? '' : 'opacity-60' }}">
                <span>Diagnosis Penyakit</span>
            </a>
        </nav>
    </div>

    {{-- Bottom Section --}}
    <div class="p-4 space-y-2.5">
        <button type="button"
                data-pwa-install
                class="hidden w-full bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-[#147a46] rounded-xl p-3 items-center gap-2.5 text-[12.5px] font-semibold transition cursor-pointer active:scale-98">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3"/>
            </svg>
            <span>Install Aplikasi</span>
        </button>

        {{-- Logout Button / Link --}}
        <form method="POST" action="/logout" id="logoutFormKaryawan">
            @csrf
            <button type="button"
                    onclick="if (window.hidaraConfirmLogout) { window.hidaraConfirmLogout('logoutFormKaryawan'); }"
                    class="w-full bg-[#fff5f5] hover:bg-[#ffe3e3] border border-[#fed7d7] text-[#c53030] rounded-xl p-3 flex items-center justify-between text-[12.5px] font-medium transition cursor-pointer active:scale-98">
                <div class="flex items-center gap-2.5">
                    <img src="/icons/icon_logout.png" alt="Logout" class="w-4 h-4 object-contain" style="filter: invert(24%) sepia(82%) saturate(2250%) hue-rotate(342deg) brightness(85%) contrast(93%);">
                    <span>Logout</span>
                </div>
            </button>
        </form>
    </div>
</aside>
