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