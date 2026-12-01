<?php
// Jendela popup (modal) detail tiket. Isinya diisi oleh aset/app.js lewat AJAX.
?>
<dialog id="modal-tiket" class="modal">
    <div class="modal-isi">
        <button type="button" class="modal-tutup" data-tutup aria-label="Tutup">&times;</button>
        <h2 id="mt-judul">Detail tiket</h2>
        <p id="mt-meta" class="sub"></p>
        <p id="mt-deskripsi"></p>
        <p id="mt-foto"></p>
        <h3>Riwayat status</h3>
        <ol id="mt-riwayat" class="riwayat"></ol>
    </div>
</dialog>