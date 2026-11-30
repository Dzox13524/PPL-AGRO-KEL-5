{{-- Shared Modal Pemakaian Barang Gudang untuk Karyawan (Bilangan Bulat, Auto Username Akun Aktif) --}}
<div id="useStockModal" class="fixed inset-0 z-[70] hidden" role="dialog" aria-modal="true" aria-labelledby="useStockModalTitle">
    <div class="fixed inset-0 bg-black/45 backdrop-blur-xs transition-opacity" onclick="window.closeUseStockModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto p-4 flex items-center justify-center">
        <div class="relative bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-gray-100 text-left space-y-4">
            <div class="flex items-start justify-between gap-3 pb-3 border-b border-gray-100">
                <div>
                    <h3 id="useStockModalTitle" class="text-base font-bold text-gray-900">Pakai Barang Gudang</h3>
                    <p class="text-[11.5px] text-gray-500 mt-0.5">Stok berkurang dalam bilangan bulat &amp; tercatat otomatis dengan username akun aktif.</p>
                </div>
                <button type="button" onclick="window.closeUseStockModal()" class="text-gray-400 hover:text-gray-700 p-1.5 rounded-lg transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div id="useStockError" class="hidden rounded-xl bg-rose-50 border border-rose-200 text-rose-700 px-3.5 py-2.5 text-xs font-medium"></div>

            <form id="useStockForm" class="space-y-4">
                <div>
                    <label for="useStockItemSelect" class="block text-xs font-semibold text-gray-700 mb-1.5">
                        Barang Gudang <span class="text-rose-500">*</span>
                    </label>
                    <select id="useStockItemSelect"
                            class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                        <option value="">Memuat daftar barang tersedia...</option>
                    </select>
                    <div id="useStockAvailWrap" class="hidden mt-1.5 flex items-center justify-between text-[11px] text-gray-500">
                        <span>Stok tersedia saat ini:</span>
                        <span id="useStockAvailText" class="font-bold text-emerald-700">-</span>
                    </div>
                </div>

                <div>
                    <label for="useStockQty" class="block text-xs font-semibold text-gray-700 mb-1.5">
                        Jumlah Dipakai <span class="text-rose-500">*</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <button type="button" id="btnUseStockMinus"
                                class="w-10 h-10 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 text-gray-700 font-bold text-base transition cursor-pointer shrink-0">-</button>
                        <div class="relative flex-1">
                            <input type="number"
                                   id="useStockQty"
                                   min="1"
                                   step="1"
                                   inputmode="numeric"
                                   value="1"
                                   required
                                   class="w-full px-3.5 py-2.5 pr-16 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm font-bold text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38]">
                            <span id="useStockUnitBadge" class="absolute inset-y-0 right-3 flex items-center text-[11px] font-semibold text-gray-500 pointer-events-none">unit</span>
                        </div>
                        <button type="button" id="btnUseStockPlus"
                                class="w-10 h-10 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 text-gray-700 font-bold text-base transition cursor-pointer shrink-0">+</button>
                    </div>
                    <p class="text-[11px] text-gray-400 mt-1">Masukkan bilangan bulat positif (contoh: 1, 10, 50).</p>
                </div>

                <div>
                    <label for="useStockNote" class="block text-xs font-semibold text-gray-700 mb-1.5">
                        Keterangan Pemakaian
                    </label>
                    <textarea id="useStockNote"
                              rows="2"
                              maxlength="500"
                              placeholder="Contoh: Pengisian tandon A / perawatan harian"
                              class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#0e5f38]/20 focus:border-[#0e5f38] resize-none"></textarea>
                </div>

                <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="window.closeUseStockModal()" class="px-4 py-2 rounded-xl text-xs font-semibold text-gray-600 hover:bg-gray-100 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmitUseStock" class="px-4 py-2 rounded-xl bg-[#0e5f38] hover:bg-[#0b4e2e] text-white text-xs font-semibold transition cursor-pointer shadow-xs disabled:opacity-60 disabled:cursor-not-allowed">
                        Catat Pemakaian
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Toast Konfirmasi Pemakaian Barang --}}
<div id="useStockToast" class="hidden fixed bottom-5 right-5 z-[80] max-w-sm bg-gray-900 text-white text-xs font-medium px-4 py-3 rounded-xl shadow-xl border border-white/10"></div>

@push('scripts')
<script>
(function () {
    'use strict';

    const configuredBeApiUrl = @json(config('services.backend.url'));
    const apiHost = window.location.hostname === '127.0.0.1' ? '127.0.0.1' : 'localhost';
    const BE_API_URL = (configuredBeApiUrl || `http://${apiHost}:8000/api/v1`).replace(/\/+$/, '');

    let availableStocks = [];
    let currentOnSuccess = null;
    let toastTimer = null;

    function getCookie(name) {
        const prefix = `${name}=`;
        const row = document.cookie.split('; ').find(r => r.startsWith(prefix));
        return row ? decodeURIComponent(row.slice(prefix.length)) : '';
    }

    function showError(msg) {
        const el = document.getElementById('useStockError');
        if (!el) return;
        if (!msg) {
            el.classList.add('hidden');
            el.textContent = '';
            return;
        }
        el.textContent = msg;
        el.classList.remove('hidden');
    }

    function showToast(msg) {
        const el = document.getElementById('useStockToast');
        if (!el) return;
        el.textContent = msg;
        el.classList.remove('hidden');
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.classList.add('hidden'), 4500);
    }

    function getMaxWholeQty(item) {
        const raw = Number(item?.jumlah_stok || 0);
        return Number.isFinite(raw) ? Math.max(0, Math.floor(raw)) : 0;
    }

    function updateSelectedStockMeta() {
        const sel = document.getElementById('useStockItemSelect');
        const availWrap = document.getElementById('useStockAvailWrap');
        const availText = document.getElementById('useStockAvailText');
        const unitBadge = document.getElementById('useStockUnitBadge');
        const qtyInput = document.getElementById('useStockQty');
        const submitBtn = document.getElementById('btnSubmitUseStock');
        if (!sel || !qtyInput) return;

        const selected = availableStocks.find(s => Number(s.id) === Number(sel.value));
        if (!selected) {
            availWrap?.classList.add('hidden');
            if (unitBadge) unitBadge.textContent = 'unit';
            qtyInput.removeAttribute('max');
            if (submitBtn) submitBtn.disabled = true;
            return;
        }

        const maxWhole = getMaxWholeQty(selected);
        const unit = selected.satuan || 'unit';
        availWrap?.classList.remove('hidden');
        if (availText) availText.textContent = `${maxWhole} ${unit}`;
        if (unitBadge) unitBadge.textContent = unit;
        if (maxWhole >= 1) {
            qtyInput.max = String(maxWhole);
            const cur = parseInt(qtyInput.value || '1', 10);
            if (!Number.isFinite(cur) || cur < 1) qtyInput.value = '1';
            else if (cur > maxWhole) qtyInput.value = String(maxWhole);
            if (submitBtn) submitBtn.disabled = false;
        } else {
            qtyInput.max = '0';
            qtyInput.value = '0';
            if (submitBtn) submitBtn.disabled = true;
        }
    }

    function renderSelectOptions(preferredId) {
        const sel = document.getElementById('useStockItemSelect');
        if (!sel) return;

        const usable = availableStocks.filter(s => getMaxWholeQty(s) >= 1);
        if (usable.length === 0) {
            sel.innerHTML = '<option value="">Tidak ada stok barang yang tersedia (minimal 1)</option>';
            updateSelectedStockMeta();
            return;
        }

        sel.innerHTML = usable.map(s => {
            const maxWhole = getMaxWholeQty(s);
            const unit = s.satuan || 'unit';
            return `<option value="${Number(s.id)}">${String(s.nama_barang || 'Barang').replace(/</g, '&lt;')} (${maxWhole} ${String(unit).replace(/</g, '&lt;')})</option>`;
        }).join('');

        if (preferredId && usable.some(s => Number(s.id) === Number(preferredId))) {
            sel.value = String(preferredId);
        } else {
            sel.value = String(usable[0].id);
        }
        updateSelectedStockMeta();
    }

    async function loadAvailableStocks(preferredId) {
        const token = getCookie('hidara_token');
        if (!token) {
            window.location.href = '/login';
            return;
        }
        try {
            const res = await fetch(`${BE_API_URL}/stocks/available?per_page=100`, {
                headers: { 'Accept': 'application/json', 'Authorization': `Bearer ${token}` },
            });
            if (res.status === 401) {
                window.location.href = '/login';
                return;
            }
            const json = await res.json().catch(() => ({}));
            if (res.ok && Array.isArray(json?.data)) {
                availableStocks = json.data;
            }
        } catch (_) {
            // Keep existing fallback items if offline
        }
        renderSelectOptions(preferredId);
    }

    window.openUseStockModal = async function (opts = {}) {
        showError('');
        currentOnSuccess = typeof opts.onSuccess === 'function' ? opts.onSuccess : null;

        const modal = document.getElementById('useStockModal');
        const qtyInput = document.getElementById('useStockQty');
        const noteInput = document.getElementById('useStockNote');
        if (!modal || !qtyInput || !noteInput) return;

        qtyInput.value = String(Math.max(1, parseInt(opts.defaultQty ?? 1, 10) || 1));
        noteInput.value = opts.note ? String(opts.note) : '';

        if (opts.stockId && opts.itemName) {
            const existingIdx = availableStocks.findIndex(s => Number(s.id) === Number(opts.stockId));
            const fallbackObj = {
                id: Number(opts.stockId),
                nama_barang: opts.itemName,
                jumlah_stok: Number(opts.availableQty ?? 1),
                satuan: opts.unit || 'unit',
            };
            if (existingIdx >= 0) availableStocks[existingIdx] = fallbackObj;
            else availableStocks.unshift(fallbackObj);
            renderSelectOptions(opts.stockId);
        } else {
            const sel = document.getElementById('useStockItemSelect');
            if (sel) sel.innerHTML = '<option value="">Memuat daftar barang tersedia...</option>';
            updateSelectedStockMeta();
        }

        modal.classList.remove('hidden');
        await loadAvailableStocks(opts.stockId || null);
        qtyInput.focus();
    };

    window.closeUseStockModal = function () {
        document.getElementById('useStockModal')?.classList.add('hidden');
        showError('');
    };

    document.addEventListener('DOMContentLoaded', () => {
        const sel = document.getElementById('useStockItemSelect');
        const qtyInput = document.getElementById('useStockQty');
        const minusBtn = document.getElementById('btnUseStockMinus');
        const plusBtn = document.getElementById('btnUseStockPlus');
        const form = document.getElementById('useStockForm');
        const submitBtn = document.getElementById('btnSubmitUseStock');

        sel?.addEventListener('change', () => {
            showError('');
            updateSelectedStockMeta();
        });

        minusBtn?.addEventListener('click', () => {
            const cur = parseInt(qtyInput?.value || '1', 10) || 1;
            if (qtyInput) qtyInput.value = String(Math.max(1, cur - 1));
        });

        plusBtn?.addEventListener('click', () => {
            const cur = parseInt(qtyInput?.value || '1', 10) || 0;
            const selected = availableStocks.find(s => Number(s.id) === Number(sel?.value));
            const maxWhole = selected ? getMaxWholeQty(selected) : 999999;
            if (qtyInput) qtyInput.value = String(Math.min(Math.max(1, maxWhole), cur + 1));
        });

        form?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            showError('');

            const stockId = Number(sel?.value);
            const selected = availableStocks.find(s => Number(s.id) === stockId);
            if (!selected) {
                showError('Pilih barang gudang yang tersedia terlebih dahulu.');
                return;
            }

            const rawQty = String(qtyInput?.value || '').trim();
            const qty = Number(rawQty);
            if (!/^\d+$/.test(rawQty) || !Number.isInteger(qty) || qty < 1) {
                showError('Jumlah pemakaian harus bilangan bulat minimal 1 (tanpa koma/desimal).');
                qtyInput?.focus();
                return;
            }

            const maxWhole = getMaxWholeQty(selected);
            if (qty > maxWhole) {
                showError(`Jumlah melebihi sisa stok tersedia (${maxWhole} ${selected.satuan || 'unit'}).`);
                qtyInput?.focus();
                return;
            }

            const token = getCookie('hidara_token');
            if (!token) {
                window.location.href = '/login';
                return;
            }

            const note = String(document.getElementById('useStockNote')?.value || '').trim();
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Menyimpan...';
            }

            try {
                const res = await fetch(`${BE_API_URL}/stocks/${stockId}/use`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`,
                    },
                    body: JSON.stringify({
                        jumlah: qty,
                        keterangan: note || null,
                    }),
                });

                if (res.status === 401) {
                    window.location.href = '/login';
                    return;
                }

                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const errMsg = json?.message || (Array.isArray(json?.errors) ? json.errors.map(e => e.msg || e.message).join(', ') : null) || 'Gagal mencatat pemakaian stok.';
                    showError(errMsg);
                    return;
                }

                const data = json?.data || {};
                const sisaWhole = Math.max(0, Math.floor(Number(data.sisa_stok ?? (maxWhole - qty))));
                availableStocks = availableStocks.map(s => Number(s.id) === stockId ? { ...s, jumlah_stok: data.sisa_stok ?? sisaWhole } : s);

                window.closeUseStockModal();
                const actor = data.recorded_by_nama ? ` (${data.recorded_by_nama})` : '';
                showToast(`Berhasil memakai ${qty} ${data.satuan || selected.satuan || ''} ${data.nama_barang || selected.nama_barang}${actor}. Sisa stok: ${sisaWhole} ${data.satuan || selected.satuan || ''}.`);

                if (currentOnSuccess) {
                    currentOnSuccess(data);
                }
            } catch (_) {
                showError('Tidak dapat terhubung ke server backend.');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Catat Pemakaian';
                }
            }
        });

        document.addEventListener('keydown', (ev) => {
            if (ev.key === 'Escape' && !document.getElementById('useStockModal')?.classList.contains('hidden')) {
                window.closeUseStockModal();
            }
        });
    });
})();
</script>
@endpush
