<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PerpustakaanSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $t = ['created_at' => $now, 'updated_at' => $now];

        DB::table('roles')->insertOrIgnore([
            ['id' => 1, 'nama_role' => 'admin'],
            ['id' => 2, 'nama_role' => 'petugas'],
            ['id' => 3, 'nama_role' => 'anggota'],
        ]);

        $pw = Hash::make('password');
        DB::table('users')->insertOrIgnore([
            ['id' => 1, 'nama_lengkap' => 'Admin Perpustakaan',   'email' => 'admin@perpustakaan.test',   'password' => $pw, 'role_id' => 1, 'status' => 'active'] + $t,
            ['id' => 2, 'nama_lengkap' => 'Petugas Perpustakaan', 'email' => 'petugas@perpustakaan.test', 'password' => $pw, 'role_id' => 2, 'status' => 'active'] + $t,
            ['id' => 3, 'nama_lengkap' => 'Rifat',                'email' => 'rifat@perpustakaan.test',   'password' => $pw, 'role_id' => 3, 'status' => 'active'] + $t,
        ]);

        $penerbit = [
            10 => 'Gramedia Pustaka Utama',
            11 => 'Bentang Pustaka',
            12 => 'Erlangga',
            13 => 'Mizan Publishing',
            14 => 'Informatika',
            15 => 'Andi Publisher',
            16 => 'Deepublish',
            17 => 'Elex Media Komputindo',
            18 => 'Penerbit Buku Kompas',
            19 => 'Agromedia Pustaka',
        ];
        foreach ($penerbit as $id => $nama) {
            DB::table('publishers')->insertOrIgnore(['id' => $id, 'nama_penerbit' => $nama] + $t);
        }

        foreach ([1 => 'Andrea Hirata', 2 => 'Tere Liye', 3 => 'Robert C. Martin'] as $id => $nama) {
            DB::table('authors')->insertOrIgnore(['id' => $id, 'nama_penulis' => $nama] + $t);
        }

        foreach ([1 => 'Pemrograman', 2 => 'Teknologi', 3 => 'Novel', 4 => 'Sejarah', 5 => 'Pendidikan'] as $id => $nama) {
            DB::table('categories')->insertOrIgnore(['id' => $id, 'nama_kategori' => $nama] + $t);
        }

        DB::table('bookshelves')->insertOrIgnore([
            ['id' => 1, 'kode_rak' => 'RAK-NOV-01', 'nama_rak' => 'Rak Novel A',       'keterangan' => 'Rak untuk buku cerita dan novel'] + $t,
            ['id' => 2, 'kode_rak' => 'RAK-PRO-01', 'nama_rak' => 'Rak Pemrograman A', 'keterangan' => 'Rak untuk buku pemrograman'] + $t,
            ['id' => 3, 'kode_rak' => 'RAK-TEK-01', 'nama_rak' => 'Rak Teknologi A',   'keterangan' => 'Rak untuk buku teknologi'] + $t,
            ['id' => 4, 'kode_rak' => 'RAK-SEJ-01', 'nama_rak' => 'Rak Sejarah A',     'keterangan' => 'Rak untuk buku sejarah'] + $t,
        ]);

        $buku = [
            [9,  '9786022916623', 'Laskar Pelangi', 'Novel yang menceritakan perjuangan dan persahabatan sekelompok anak dalam mengejar pendidikan.', 2005, 'Edisi Pertama', 'Indonesia', 529, 'laskar-pelangi.jpg', 10],
            [10, '9786020326581', 'Sang Pemimpi', 'Novel yang menceritakan perjalanan dan impian tiga sahabat dalam meraih masa depan.', 2006, 'Edisi Pertama', 'Indonesia', 292, 'sang-pemimpi.jpg', 10],
            [11, '9786020385939', 'Bumi', 'Novel yang menceritakan petualangan menuju dunia paralel.', 2014, 'Edisi Pertama', 'Indonesia', 440, 'bumi.jpg', 11],
            [12, '9786020331615', 'Hujan', 'Novel yang mengangkat kisah kehidupan, kehilangan, persahabatan, dan perjalanan waktu.', 2016, 'Edisi Pertama', 'Indonesia', 320, 'hujan.jpg', 11],
            [13, '9780132350884', 'Clean Code', 'Buku mengenai prinsip dan praktik menulis kode perangkat lunak yang bersih dan mudah dipelihara.', 2008, '1st Edition', 'English', 464, 'clean-code.jpg', 14],
            [14, '9780134494166', 'Clean Architecture', 'Buku yang membahas prinsip arsitektur perangkat lunak dan cara merancang sistem yang mudah dikembangkan.', 2017, '1st Edition', 'English', 432, 'clean-architecture.jpg', 14],
            [15, '9786024123456', 'Pengantar Teknologi Informasi', 'Buku pengantar mengenai perkembangan teknologi informasi dan penerapannya dalam kehidupan sehari-hari.', 2022, 'Edisi Kedua', 'Indonesia', 280, 'pengantar-ti.jpg', 15],
            [16, '9786025123457', 'Sejarah Indonesia Modern', 'Buku yang membahas berbagai peristiwa penting dalam perkembangan sejarah Indonesia.', 2021, 'Edisi Pertama', 'Indonesia', 350, 'sejarah-indonesia.jpg', 18],
        ];
        foreach ($buku as [$id, $isbn, $judul, $desk, $thn, $edisi, $bhs, $hal, $cover, $pub]) {
            DB::table('books')->insertOrIgnore([
                'id' => $id,
                'isbn' => $isbn,
                'judul' => $judul,
                'deskripsi' => $desk,
                'tahun_terbit' => $thn,
                'edisi' => $edisi,
                'bahasa' => $bhs,
                'jumlah_halaman' => $hal,
                'cover' => $cover,
                'publisher_id' => $pub,
                'total_stok' => 0,
                'stok_tersedia' => 0,
            ] + $t);
        }

        // Penulis per buku (buku 15 dan 16 belum punya penulis)
        foreach ([[9, 1], [10, 1], [11, 2], [12, 2], [13, 3], [14, 3]] as [$b, $a]) {
            DB::table('book_authors')->insert(['book_id' => $b, 'author_id' => $a]);
        }

        // Kategori per buku
        foreach ([[13, 1], [14, 1], [15, 2], [9, 3], [10, 3], [11, 3], [12, 3], [16, 4]] as [$b, $c]) {
            DB::table('book_categories')->insert(['book_id' => $b, 'category_id' => $c]);
        }

        // Eksemplar: [book_id, rak, awalan, jumlah]
        foreach (
            [
                [9, 1, 'LP', 3],
                [10, 1, 'SP', 2],
                [11, 1, 'BM', 2],
                [12, 1, 'HJ', 2],
                [13, 2, 'CC', 3],
                [14, 2, 'CA', 2],
                [15, 3, 'PTI', 2],
                [16, 4, 'SIM', 2],
            ] as [$bookId, $rak, $awalan, $jumlah]
        ) {
            for ($i = 1; $i <= $jumlah; $i++) {
                DB::table('book_copies')->insert([
                    'book_id' => $bookId,
                    'bookshelf_id' => $rak,
                    'kode_barcode' => $awalan . '-' . str_pad($i, 3, '0', STR_PAD_LEFT),
                    'kondisi' => 'bagus',
                    'status' => 'tersedia',
                ] + $t);
            }
        }

        // Stok dihitung dari eksemplar
        DB::statement("UPDATE books b SET
            total_stok = (SELECT COUNT(*) FROM book_copies c WHERE c.book_id = b.id),
            stok_tersedia = (SELECT COUNT(*) FROM book_copies c WHERE c.book_id = b.id AND c.status = 'tersedia')");

        DB::table('book_files')->insertOrIgnore([
            ['id' => 1, 'book_id' => 9,  'nama_file' => 'Laskar Pelangi.pdf', 'file_path' => 'books/laskar-pelangi.pdf', 'format' => 'pdf',  'ukuran_file' => 5242880, 'lokasi_berkas' => 'Penyimpanan lokal'] + $t,
            ['id' => 2, 'book_id' => 13, 'nama_file' => 'Clean Code.pdf',     'file_path' => 'books/clean-code.pdf',     'format' => 'pdf',  'ukuran_file' => 7340032, 'lokasi_berkas' => 'Penyimpanan lokal'] + $t,
            ['id' => 3, 'book_id' => 13, 'nama_file' => 'Clean Code.epub',    'file_path' => 'books/clean-code.epub',    'format' => 'epub', 'ukuran_file' => 2097152, 'lokasi_berkas' => 'Penyimpanan lokal'] + $t,
        ]);

        DB::table('members')->insertOrIgnore([
            'id' => 1,
            'user_id' => 3,
            'nomor_kartu_anggota' => 'AGT001',
            'no_telepon' => '081234567890',
            'alamat' => 'Metro, Lampung',
            'maksimal_peminjaman' => 5,
        ] + $t);

        DB::table('loan_settings')->insertOrIgnore([
            'id' => 1,
            'lama_pinjam_hari' => 7,
            'denda_per_hari' => 1000,
            'status' => 'active',
        ] + $t);

        DB::table('online_readings')->insertOrIgnore([
            ['id' => 1, 'member_id' => 1, 'book_file_id' => 2, 'waktu_mulai' => '2026-09-30 10:00:00', 'waktu_selesai' => '2026-09-30 10:30:00', 'halaman_terakhir' => 45, 'durasi_detik' => 1800] + $t,
            ['id' => 2, 'member_id' => 1, 'book_file_id' => 1, 'waktu_mulai' => '2026-09-30 11:00:00', 'waktu_selesai' => '2026-09-30 11:20:00', 'halaman_terakhir' => 32, 'durasi_detik' => 1200] + $t,
            ['id' => 3, 'member_id' => 1, 'book_file_id' => 2, 'waktu_mulai' => '2026-09-30 14:00:00', 'waktu_selesai' => '2026-09-30 14:45:00', 'halaman_terakhir' => 78, 'durasi_detik' => 2700] + $t,
        ]);

        DB::table('reading_histories')->insertOrIgnore([
            ['id' => 1, 'member_id' => 1, 'book_id' => 13, 'waktu_mulai' => '2026-09-28 10:10:00', 'waktu_selesai' => '2026-09-28 10:35:00', 'durasi_detik' => 1500, 'halaman_terakhir' => 45] + $t,
            ['id' => 2, 'member_id' => 1, 'book_id' => 9,  'waktu_mulai' => '2026-09-28 11:00:00', 'waktu_selesai' => '2026-09-28 11:20:00', 'durasi_detik' => 1200, 'halaman_terakhir' => 32] + $t,
            ['id' => 3, 'member_id' => 1, 'book_id' => 13, 'waktu_mulai' => '2026-09-28 14:00:00', 'waktu_selesai' => '2026-09-28 14:30:00', 'durasi_detik' => 1800, 'halaman_terakhir' => 78] + $t,
        ]);
    }
}
