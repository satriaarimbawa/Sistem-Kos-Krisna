// Helper ekspor kuitansi (#receipt-capture-*) menjadi gambar PNG/JPG dan Web Share API (WhatsApp).
(function () {
    async function renderReceiptCanvas(captureId) {
        if (typeof html2canvas !== 'function') {
            alert('Pustaka html2canvas belum selesai dimuat. Pastikan koneksi internet aktif.');
            return null;
        }
        await document.fonts.ready;
        const target = document.getElementById(captureId);
        if (!target) return null;
        return html2canvas(target, { scale: 2, backgroundColor: '#ffffff', useCORS: true });
    }

    function downloadCanvas(canvas, filename, mime, ext) {
        const link = document.createElement('a');
        link.download = filename.replace(/\.(png|jpg)$/i, '') + '.' + ext;
        link.href = canvas.toDataURL(mime, 0.95);
        link.click();
    }

    window.unduhKuitansi = async function (captureId, filename, ext) {
        const canvas = await renderReceiptCanvas(captureId);
        if (!canvas) return;
        const mime = ext === 'jpg' ? 'image/jpeg' : 'image/png';
        downloadCanvas(canvas, filename, mime, ext);
    };

    window.bagikanKuitansiWa = async function (captureId, filename, captionWa) {
        const canvas = await renderReceiptCanvas(captureId);
        if (!canvas) return;
        canvas.toBlob(async (blob) => {
            if (!blob) return;
            const file = new File([blob], filename.replace(/\.(png|jpg)$/i, '') + '.png', { type: 'image/png' });
            if (navigator.canShare && navigator.canShare({ files: [file] })) {
                try {
                    await navigator.share({ files: [file], title: filename, text: captionWa });
                    return;
                } catch (e) {
                    // User membatalkan share atau browser menolak.
                }
            }
            downloadCanvas(canvas, filename, 'image/png', 'png');
            alert('Perangkat/browser ini tidak mendukung lampiran file langsung. Gambar sudah diunduh — silakan lampirkan lewat tombol "Buka Chat WA".');
        }, 'image/png');
    };
})();
