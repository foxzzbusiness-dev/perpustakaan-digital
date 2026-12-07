<x-auth-shell nama="Pembaca" judul="Selamat Datang di Perpustakaan Digital"
    sub="Masuk untuk melanjutkan perjalanan membaca dan menemukan inspirasi baru." badge="Ruang baca pribadi"
    headline="Dunia pengetahuan,<br>dalam genggamanmu."
    deskripsi="Temukan buku pilihan, simpan bacaan favorit, dan baca kapan pun kamu mau." :aksi="route('anggota.login.store')"
    bukan="Belum ingin masuk?" :koleksi="$koleksi" :aksi="route('anggota.login.store')" :daftar="route('anggota.register')" bukan="Belum ingin masuk?" />
