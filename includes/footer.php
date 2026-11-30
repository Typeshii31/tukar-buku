</main>

<!-- Modal Bantuan (SRS 5.1.4) -->
<div class="modal fade" id="modalBantuan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-info-circle text-success me-2"></i>Panduan Singkat TukarBuku</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <ol class="ps-3 mb-0">
                    <li class="mb-2"><strong>Daftar & Verifikasi KTM:</strong> Buat akun mahasiswa dengan mengunggah foto KTM (JPG/PNG maks 2 MB). Tunggu persetujuan Admin.</li>
                    <li class="mb-2"><strong>Telusuri Katalog:</strong> Cari buku berdasarkan judul atau filter kategori. Periksa kondisi buku dan catatan <em>"Ingin Ditukar Dengan"</em>.</li>
                    <li class="mb-2"><strong>Pasang Buku:</strong> Mahasiswa terverifikasi dapat mengunggah foto buku bekas miliknya beserta buku imbalan yang diinginkan.</li>
                    <li class="mb-0"><strong>Negosiasi WhatsApp & COD Kampus:</strong> Klik <em>Hubungi via WhatsApp</em> pada rincian buku, sepakati pertukaran, dan lakukan serah terima di area publik kampus (kantin/perpustakaan).</li>
                </ol>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-tb-primary btn-sm" data-bs-dismiss="modal">Mengerti</button>
            </div>
        </div>
    </div>
</div>

<footer>
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 text-muted small">
        <div>
            <strong class="text-dark">TukarBuku</strong> &mdash; Solusi cerdas berbagi literatur perkuliahan tanpa harus membeli buku baru.
        </div>
        <div>
            &copy; 2026 Tim Pengembang TukarBuku &bull; Universitas Gunadarma
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $basePath ?>assets/js/app.js"></script>
</body>
</html>
