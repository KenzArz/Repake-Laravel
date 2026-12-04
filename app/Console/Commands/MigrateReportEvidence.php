<?php

namespace App\Console\Commands;

use App\Models\Report;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Pindahkan bukti laporan lama ke disk privat.
 *
 * Sebelum perbaikan keamanan, bukti laporan disimpan di disk `public`
 * sehingga bisa dibuka siapa saja yang menebak URL-nya. Upload baru sudah
 * memakai disk `local`, tetapi berkas lama perlu dipindahkan agar tidak
 * tetap terbuka. Path di kolom `reports.bukti` tidak berubah karena kedua
 * disk memakai struktur direktori yang sama (`reports/...`).
 */
class MigrateReportEvidence extends Command
{
    protected $signature = 'reports:migrate-evidence
                            {--dry-run : Tampilkan berkas yang akan dipindahkan tanpa mengubah apa pun}';

    protected $description = 'Pindahkan bukti laporan lama dari disk publik ke disk privat';

    public function handle(): int
    {
        $paths = Report::query()
            ->whereNotNull('bukti')
            ->where('bukti', '!=', '')
            ->distinct()
            ->pluck('bukti');

        $local = Storage::disk('local');
        $public = Storage::disk('public');
        $dryRun = (bool) $this->option('dry-run');

        $moved = 0;
        $alreadyPrivate = 0;
        $missing = 0;

        foreach ($paths as $path) {
            $path = (string) $path;

            if ($local->exists($path)) {
                $alreadyPrivate++;

                continue;
            }

            if ($public->exists($path)) {
                $this->line(($dryRun ? 'Akan memindahkan' : 'Memindahkan')." dari disk publik: {$path}");

                if (! $dryRun && ! $this->moveFromDisk($public, $local, $path)) {
                    $this->components->error("Gagal memindahkan: {$path}");
                    $missing++;

                    continue;
                }

                $moved++;

                continue;
            }

            // Instalasi lama (Laravel < 11) menyimpan disk `local` di
            // storage/app, bukan storage/app/private.
            $legacy = storage_path('app/'.$path);

            if (File::exists($legacy)) {
                $this->line(($dryRun ? 'Akan memindahkan' : 'Memindahkan')." dari disk lokal lama: {$path}");

                if (! $dryRun) {
                    $target = storage_path('app/private/'.$path);
                    File::ensureDirectoryExists(dirname($target));

                    if (! File::move($legacy, $target)) {
                        $this->components->error("Gagal memindahkan: {$path}");
                        $missing++;

                        continue;
                    }
                }

                $moved++;

                continue;
            }

            $missing++;
        }

        $summary = "{$moved} dipindahkan, {$alreadyPrivate} sudah privat, {$missing} tidak ditemukan.";

        $this->components->info(($dryRun ? 'Simulasi selesai: ' : 'Selesai: ').$summary);

        return self::SUCCESS;
    }

    /**
     * Salin aliran berkas agar tidak memuat gambar besar ke memori, lalu
     * hapus sumbernya setelah tujuan benar-benar tertulis.
     */
    private function moveFromDisk(Filesystem $source, Filesystem $target, string $path): bool
    {
        $stream = $source->readStream($path);

        if ($stream === null) {
            return false;
        }

        $written = $target->writeStream($path, $stream);
        fclose($stream);

        if (! $written) {
            return false;
        }

        $source->delete($path);

        return true;
    }
}
