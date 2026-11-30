document.addEventListener('DOMContentLoaded', function () {
    // Pratinjau & validasi gambar sisi klien (JPG/PNG, Max 2MB)
    const fileInputs = document.querySelectorAll('.js-image-input');
    fileInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            const previewId = this.getAttribute('data-preview');
            const errorId = this.getAttribute('data-error');
            const nameId = this.getAttribute('data-filename');
            const previewEl = document.getElementById(previewId);
            const errorEl = document.getElementById(errorId);
            const nameEl = document.getElementById(nameId);

            if (errorEl) errorEl.textContent = '';
            if (nameEl) nameEl.textContent = '';

            const file = this.files[0];
            if (!file) return;

            const validTypes = ['image/jpeg', 'image/png'];
            const maxSize = 2 * 1024 * 1024; // 2 MB

            if (!validTypes.includes(file.type)) {
                if (errorEl) errorEl.textContent = 'Format berkas harus JPG atau PNG.';
                this.value = '';
                if (previewEl) previewEl.classList.add('d-none');
                return;
            }

            if (file.size > maxSize) {
                if (errorEl) errorEl.textContent = 'Ukuran foto tidak boleh lebih dari 2 MB.';
                this.value = '';
                if (previewEl) previewEl.classList.add('d-none');
                return;
            }

            if (nameEl) nameEl.textContent = 'Berkas dipilih: ' + file.name;

            if (previewEl) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    previewEl.src = e.target.result;
                    previewEl.classList.remove('d-none');
                };
                reader.readAsDataURL(file);
            }
        });
    });

    // Hitung karakter preferensi tukar (Maks 255 karakter - FR-32)
    const prefInput = document.getElementById('preferensi_tukar');
    const prefCounter = document.getElementById('pref_counter');
    if (prefInput && prefCounter) {
        prefInput.addEventListener('input', function () {
            prefCounter.textContent = this.value.length + '/255 karakter';
        });
    }
});
