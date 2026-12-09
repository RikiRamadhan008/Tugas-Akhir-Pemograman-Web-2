

(function () {
    'use strict';

    function formatRupiah(amount) {
        const num = Number(amount) || 0;
        const abs = Math.round(Math.abs(num));
        const formatted = abs.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return (num < 0 ? '-Rp ' : 'Rp ') + formatted;
    }

    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const closeBtn = document.getElementById('sidebarCloseBtn');

    function openSidebar() {
        if (sidebar) sidebar.classList.add('open');
        if (backdrop) backdrop.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('open');
        if (backdrop) backdrop.classList.remove('show');
        document.body.style.overflow = '';
    }

    if (toggleBtn) toggleBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = document.getElementById(targetId);
            if (!input) return;
            const icon = btn.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                if (icon) {
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                }
            } else {
                input.type = 'password';
                if (icon) {
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                }
            }
        });
    });

    document.querySelectorAll('[data-toggle-password-checkbox]').forEach(function (cb) {
        cb.addEventListener('change', function () {
            cb.getAttribute('data-toggle-password-checkbox').split(',').forEach(function (id) {
                const input = document.getElementById(id.trim());
                if (input) input.type = cb.checked ? 'text' : 'password';
            });
        });
    });

    const deleteModalEl = document.getElementById('deleteConfirmModal');
    if (deleteModalEl) {
        deleteModalEl.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const actionUrl = trigger.getAttribute('data-delete-url') || '';
            const itemId = trigger.getAttribute('data-delete-id') || '';
            const itemLabel = trigger.getAttribute('data-delete-label') || 'data ini';
            const idFieldName = trigger.getAttribute('data-delete-field') || 'id';

            const form = deleteModalEl.querySelector('#deleteConfirmForm');
            const idInput = deleteModalEl.querySelector('#deleteConfirmId');
            const labelEl = deleteModalEl.querySelector('#deleteConfirmLabel');

            if (form) form.setAttribute('action', actionUrl);
            if (idInput) {
                idInput.setAttribute('name', idFieldName);
                idInput.value = itemId;
            }
            if (labelEl) labelEl.textContent = itemLabel;
        });
    }


    const trxForm = document.getElementById('transaksiForm');
    if (trxForm) {
        const jenisSelect = document.getElementById('jenis_laundry');
        const beratInput = document.getElementById('berat');
        const hargaInput = document.getElementById('harga_per_kg');
        const totalDisplay = document.getElementById('total_harga_display');
        const totalHidden = document.getElementById('total_harga');
        const tglMasukInput = document.getElementById('tanggal_masuk');
        const tglSelesaiInput = document.getElementById('tanggal_selesai');

        function hitungTotalTransaksi() {
            const berat = parseFloat(beratInput ? beratInput.value : '0') || 0;
            const harga = parseFloat(hargaInput ? hargaInput.value : '0') || 0;
            const total = Math.max(0, Math.round(berat * harga));
            if (totalDisplay) totalDisplay.value = formatRupiah(total);
            if (totalHidden) totalHidden.value = total;
        }

        if (jenisSelect) {
            jenisSelect.addEventListener('change', function () {
                const selectedOption = jenisSelect.options[jenisSelect.selectedIndex];
                const defaultHarga = selectedOption ? selectedOption.getAttribute('data-harga') : '';
                if (defaultHarga && hargaInput && !hargaInput.readOnly) {
                    hargaInput.value = defaultHarga;
                }
                if (trxForm.getAttribute('data-mode') === 'create' && tglMasukInput && tglSelesaiInput && tglMasukInput.value) {
                    const baseDate = new Date(tglMasukInput.value + 'T00:00:00');
                    const addDays = jenisSelect.value === 'Express' ? 0 : 2;
                    baseDate.setDate(baseDate.getDate() + addDays);
                    const y = baseDate.getFullYear();
                    const m = String(baseDate.getMonth() + 1).padStart(2, '0');
                    const d = String(baseDate.getDate()).padStart(2, '0');
                    tglSelesaiInput.value = `${y}-${m}-${d}`;
                }

                hitungTotalTransaksi();
            });
        }

        if (beratInput) beratInput.addEventListener('input', hitungTotalTransaksi);
        if (hargaInput) hargaInput.addEventListener('input', hitungTotalTransaksi);

        if (tglMasukInput && tglSelesaiInput) {
            tglMasukInput.addEventListener('change', function () {
                tglSelesaiInput.min = tglMasukInput.value;
                if (tglSelesaiInput.value && tglSelesaiInput.value < tglMasukInput.value) {
                    tglSelesaiInput.value = tglMasukInput.value;
                }
            });
        }

        trxForm.addEventListener('reset', function () {
            setTimeout(hitungTotalTransaksi, 0);
        });

        hitungTotalTransaksi();
    }

    const payForm = document.getElementById('pembayaranForm');
    if (payForm) {
        const trxSelect = document.getElementById('id_transaksi_select');
        const kodeDisplay = document.getElementById('pay_kode_transaksi');
        const pelangganDisplay = document.getElementById('pay_nama_pelanggan');
        const tagihanDisplay = document.getElementById('pay_total_tagihan_display');
        const tagihanRaw = document.getElementById('pay_total_tagihan');
        const uangBayarInput = document.getElementById('uang_bayar');
        const kembalianDisplay = document.getElementById('pay_kembalian_display');
        const payWarning = document.getElementById('pay_kurang_warning');
        const submitBtn = document.getElementById('btnSubmitPembayaran');
        const quickExactBtn = document.getElementById('btnUangPas');

        function syncSelectedTransaction() {
            if (!trxSelect) return;
            const opt = trxSelect.options[trxSelect.selectedIndex];
            if (!opt || !opt.value) {
                if (kodeDisplay) kodeDisplay.value = '';
                if (pelangganDisplay) pelangganDisplay.value = '';
                if (tagihanDisplay) tagihanDisplay.value = formatRupiah(0);
                if (tagihanRaw) tagihanRaw.value = '0';
                hitungKembalian();
                return;
            }

            const kode = opt.getAttribute('data-kode') || '';
            const pelanggan = opt.getAttribute('data-pelanggan') || '';
            const total = parseFloat(opt.getAttribute('data-total') || '0') || 0;

            if (kodeDisplay) kodeDisplay.value = kode;
            if (pelangganDisplay) pelangganDisplay.value = pelanggan;
            if (tagihanDisplay) tagihanDisplay.value = formatRupiah(total);
            if (tagihanRaw) tagihanRaw.value = String(total);
            if (uangBayarInput) uangBayarInput.min = String(total);

            hitungKembalian();
        }

        function hitungKembalian() {
            const total = parseFloat(tagihanRaw ? tagihanRaw.value : '0') || 0;
            const bayar = parseFloat(uangBayarInput ? uangBayarInput.value : '0') || 0;
            const hasTrx = trxSelect ? trxSelect.value !== '' : total > 0;
            const kembalian = bayar - total;

            if (!hasTrx) {
                if (kembalianDisplay) kembalianDisplay.value = formatRupiah(0);
                if (payWarning) payWarning.classList.add('d-none');
                if (submitBtn) submitBtn.disabled = true;
                return;
            }

            if (bayar === 0 && uangBayarInput && uangBayarInput.value === '') {
                if (kembalianDisplay) kembalianDisplay.value = formatRupiah(0);
                if (payWarning) payWarning.classList.add('d-none');
                if (submitBtn) submitBtn.disabled = false;
                return;
            }

            if (kembalian < 0) {
                if (kembalianDisplay) kembalianDisplay.value = 'Kurang ' + formatRupiah(Math.abs(kembalian));
                if (payWarning) {
                    payWarning.textContent = 'Uang pembayaran kurang ' + formatRupiah(Math.abs(kembalian)) + ' dari total tagihan.';
                    payWarning.classList.remove('d-none');
                }
                if (submitBtn) submitBtn.disabled = true;
            } else {
                if (kembalianDisplay) kembalianDisplay.value = formatRupiah(kembalian);
                if (payWarning) payWarning.classList.add('d-none');
                if (submitBtn) submitBtn.disabled = false;
            }
        }

        if (trxSelect) {
            trxSelect.addEventListener('change', syncSelectedTransaction);
        }
        if (uangBayarInput) {
            uangBayarInput.addEventListener('input', hitungKembalian);
        }
        if (quickExactBtn) {
            quickExactBtn.addEventListener('click', function () {
                const total = parseFloat(tagihanRaw ? tagihanRaw.value : '0') || 0;
                if (total > 0 && uangBayarInput) {
                    uangBayarInput.value = String(Math.round(total));
                    hitungKembalian();
                }
            });
        }

        payForm.addEventListener('reset', function () {
            setTimeout(function () {
                syncSelectedTransaction();
            }, 0);
        });

        syncSelectedTransaction();
    }

    const receiptModalEl = document.getElementById('receiptModal');
    if (receiptModalEl) {
        receiptModalEl.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            if (!btn) return;
            const fields = ['kode', 'pelanggan', 'jenis', 'berat', 'tagihan', 'bayar', 'kembalian', 'tanggal'];
            fields.forEach(function (f) {
                const target = receiptModalEl.querySelector('[data-receipt="' + f + '"]');
                if (target) target.textContent = btn.getAttribute('data-' + f) || '-';
            });
        });
    }

    /**
     * 7. Jam Real-time Footer
     */
    const clockEl = document.getElementById('liveFooterClock');
    if (clockEl) {
        const hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const bulan = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        function updateFooterClock() {
            const now = new Date();
            const d = String(now.getDate()).padStart(2, '0');
            const h = String(now.getHours()).padStart(2, '0');
            const m = String(now.getMinutes()).padStart(2, '0');
            const s = String(now.getSeconds()).padStart(2, '0');
            clockEl.textContent = `${hari[now.getDay()]}, ${d} ${bulan[now.getMonth()]} ${now.getFullYear()} ${h}:${m}:${s}`;
        }
        updateFooterClock();
        setInterval(updateFooterClock, 1000);
    }
})();
