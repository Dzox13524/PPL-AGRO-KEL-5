<div id="hidaraDeleteModal"
     class="hidara-logout-modal fixed inset-0 z-[100] hidden items-center justify-center p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="hidaraDeleteTitle"
     aria-describedby="hidaraDeleteDesc">
    {{-- Backdrop --}}
    <div id="hidaraDeleteBackdrop"
         class="hidara-logout-backdrop fixed inset-0 bg-slate-900/45 backdrop-blur-xs cursor-pointer"
         aria-hidden="true"></div>

    {{-- Modal Card --}}
    <div id="hidaraDeleteCard"
         class="hidara-logout-card relative w-full max-w-[360px] bg-white rounded-3xl shadow-2xl shadow-slate-900/15 border border-gray-100 p-6 text-center overflow-hidden">
        {{-- Close (X) Button --}}
        <button type="button"
                id="hidaraDeleteCloseBtn"
                class="absolute top-4 right-4 w-8 h-8 rounded-full text-gray-400 hover:text-gray-700 hover:bg-gray-100 inline-flex items-center justify-center transition cursor-pointer active:scale-95"
                aria-label="Tutup konfirmasi hapus">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 6L6 18M6 6l12 12"/>
            </svg>
        </button>

        {{-- Modern Icon Badge --}}
        <div class="mx-auto w-14 h-14 rounded-2xl bg-rose-50 border border-rose-100/80 ring-8 ring-rose-50/50 flex items-center justify-center">
            <svg class="w-6 h-6 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 6h18"/>
                <path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/>
                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                <line x1="10" y1="11" x2="10" y2="17"/>
                <line x1="14" y1="11" x2="14" y2="17"/>
            </svg>
        </div>

        {{-- Title & Description --}}
        <h2 id="hidaraDeleteTitle" class="mt-4 text-[17px] font-bold text-gray-900 tracking-tight">
            Hapus Data?
        </h2>
        <p id="hidaraDeleteDesc" class="mt-1.5 text-[13px] leading-relaxed text-gray-500">
            Data yang dipilih akan dihapus secara permanen dan tidak dapat dikembalikan.
        </p>

        {{-- Action Buttons --}}
        <div class="mt-6 grid grid-cols-2 gap-2.5">
            <button type="button"
                    id="hidaraDeleteCancelBtn"
                    class="w-full px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200/80 text-gray-700 text-[13px] font-semibold transition cursor-pointer active:scale-[0.98] disabled:opacity-60 disabled:cursor-not-allowed">
                Batal
            </button>
            <button type="button"
                    id="hidaraDeleteConfirmBtn"
                    class="w-full px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-[13px] font-semibold shadow-sm shadow-rose-600/25 transition cursor-pointer active:scale-[0.98] inline-flex items-center justify-center gap-2 disabled:opacity-75 disabled:cursor-not-allowed">
                <svg id="hidaraDeleteSpinner" class="hidden w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-85" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                </svg>
                <span id="hidaraDeleteConfirmText">Ya, Hapus</span>
            </button>
        </div>
    </div>
</div>