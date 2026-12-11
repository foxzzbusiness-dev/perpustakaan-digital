import Swal from 'sweetalert2';

window.Swal = Swal;

// Konfirmasi untuk semua form yang punya atribut data-konfirmasi
document.addEventListener('submit', (e) => {
    const form = e.target.closest('form[data-konfirmasi]');
    if (!form) return;

    e.preventDefault();

    Swal.fire({
        title: form.dataset.judul || 'Yakin ingin menghapus?',
        text: form.dataset.pesan || 'Tindakan ini tidak dapat dibatalkan.',
        icon: form.dataset.ikon || 'warning',
        showCancelButton: true,
        confirmButtonText: form.dataset.tombol || 'Ya, hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748B',
        reverseButtons: true,
        focusCancel: true,
    }).then((hasil) => {
        if (hasil.isConfirmed) {
            form.submit(); // submit native, tidak memicu event ini lagi
        }
    });
});

// Cegah klik ganda: kunci tombol submit setelah form dikirim
document.addEventListener('submit', (e) => {
    const form = e.target;

    // Lewati form pencarian/filter (GET) dan form yang dibatalkan (mis. menunggu konfirmasi SweetAlert)
    if (e.defaultPrevented || form.method.toLowerCase() === 'get') return;

    // Request kedua dari form yang sama diblokir
    if (form.dataset.terkirim === '1') {
        e.preventDefault();
        return;
    }
    form.dataset.terkirim = '1';

    // Dikunci setelah event selesai supaya nilai tombol tetap ikut terkirim
    setTimeout(() => {
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((b) => {
            b.disabled = true;
            b.classList.add('opacity-60', 'cursor-not-allowed');
        });
    }, 0);
});

// Kalau pengguna menekan tombol Back dan form tampil lagi dari cache, buka kuncinya
window.addEventListener('pageshow', (e) => {
    if (!e.persisted) return;
    document.querySelectorAll('form[data-terkirim]').forEach((form) => {
        delete form.dataset.terkirim;
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((b) => {
            b.disabled = false;
            b.classList.remove('opacity-60', 'cursor-not-allowed');
        });
    });
});