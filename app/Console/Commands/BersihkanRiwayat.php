<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BersihkanRiwayat extends Command
{
    protected $signature = 'riwayat:bersihkan {--dry-run : Hanya hitung, jangan hapus}';

    protected $description = 'Hapus riwayat aktivitas yang sudah melewati masa simpan';

    public function handle(): int
    {
        // Pelayanan (uang/denda) disimpan lebih lama dari modul lain
        $pelayanan = now()->subMonths(12);
        $lainnya   = now()->subMonths(6);

        $q1 = DB::table('activity_logs')->where('modul', 'Pelayanan')->where('created_at', '<', $pelayanan);
        $q2 = DB::table('activity_logs')->where('modul', '!=', 'Pelayanan')->where('created_at', '<', $lainnya);

        if ($this->option('dry-run')) {
            $this->info('Akan dihapus: ' . ($q1->count() + $q2->count()) . ' baris (dry-run, tidak ada yang dihapus).');
            return self::SUCCESS;
        }

        $hapus = $q1->delete() + $q2->delete();
        $this->info("Riwayat dibersihkan: {$hapus} baris dihapus.");

        return self::SUCCESS;
    }
}