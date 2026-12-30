{{-- Popup "QR Identitas". Tombol pemicu: data-bs-toggle="modal" data-bs-target="#seQrModal" data-qr-name data-qr-number. --}}
<div class="modal fade" id="seQrModal" tabindex="-1" aria-labelledby="seQrTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content" style="border-radius:18px;overflow:hidden">
            <div class="modal-header">
                <h5 class="modal-title" id="seQrTitle">QR Identitas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center">
                <img src="data:," alt="QR Identitas" class="img-fluid mb-2" style="max-width:240px;background:#fff">
                <div class="fw-semibold" data-qr-field="name"></div>
                <div class="text-muted small" data-qr-field="number"></div>
            </div>
            <div class="modal-footer">
                <a class="btn btn-success" href="#" data-qr-download>Unduh QR</a>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    const modal = document.getElementById('seQrModal');
    // Dipindah ke body: kartu layout memakai backdrop-filter yang mengurung posisi modal.
    document.body.appendChild(modal);
    modal.addEventListener('show.bs.modal', function (event) {
        const link = event.relatedTarget;
        modal.querySelector('img').src = link.href;
        modal.querySelector('[data-qr-field="name"]').textContent = link.dataset.qrName;
        modal.querySelector('[data-qr-field="number"]').textContent = link.dataset.qrNumber;
        const download = modal.querySelector('[data-qr-download]');
        download.href = link.href;
        download.download = 'qr-' + link.dataset.qrNumber + '.svg';
    });
})();
</script>
