// Helper format angka Rupiah ribuan (titik) untuk semua input harga (.js-rupiah).
// Saat form di-submit, titik otomatis dihapus agar backend Laravel menerima angka murni.
(function () {
    function formatRibuan(value) {
        const digits = String(value ?? '').replace(/\D+/g, '');
        if (!digits) return '';
        return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function parseRupiah(value) {
        const digits = String(value ?? '').replace(/\D+/g, '');
        return digits ? parseInt(digits, 10) : 0;
    }

    window.formatRupiahInput = formatRibuan;
    window.parseRupiah = parseRupiah;

    function attachListeners(root) {
        root.querySelectorAll('input.js-rupiah').forEach((input) => {
            if (input.dataset.rupiahReady) return;
            input.dataset.rupiahReady = '1';

            if (input.value !== '') {
                input.value = formatRibuan(input.value);
            }

            input.addEventListener('input', () => {
                input.value = formatRibuan(input.value);
            });
        });

        root.querySelectorAll('form').forEach((form) => {
            if (form.dataset.rupiahSubmitReady) return;
            form.dataset.rupiahSubmitReady = '1';

            form.addEventListener('submit', () => {
                form.querySelectorAll('input.js-rupiah').forEach((input) => {
                    input.value = String(input.value ?? '').replace(/\D+/g, '');
                });
            });
        });
    }

    document.addEventListener('DOMContentLoaded', () => attachListeners(document));
    document.addEventListener('shown.bs.modal', (e) => attachListeners(e.target));
})();
