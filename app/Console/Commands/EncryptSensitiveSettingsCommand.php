<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;

/**
 * Mengenkripsi ulang nilai plaintext lama pada tabel settings untuk kunci sensitif
 * (whatsapp_api_token, midtrans_server_key, fcm_credentials, smtp_password, dan type=encrypted)
 * menjadi format terenkripsi AES-256 berprefiks `enc:`. Aman dijalankan berulang (idempoten).
 */
class EncryptSensitiveSettingsCommand extends Command
{
    protected $signature = 'security:encrypt-sensitive-settings
        {--dry-run : Tampilkan daftar kunci plaintext yang terdeteksi tanpa mengubah database}';

    protected $description = 'Enkripsi ulang pengaturan sensitif plaintext lama di tabel settings dengan AES-256 (prefiks enc:).';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $candidates = Setting::query()
            ->where(function ($query): void {
                $query->whereIn('key', Setting::encryptedKeys())
                    ->orWhere('type', 'encrypted');
            })
            ->orderBy('key')
            ->get();

        $plaintextRows = $candidates->filter(function (Setting $setting): bool {
            return is_string($setting->value)
                && $setting->value !== ''
                && ! Setting::isEncryptedValue($setting->value);
        })->values();

        if ($plaintextRows->isEmpty()) {
            $this->info('Seluruh pengaturan sensitif di tabel settings sudah terenkripsi (atau kosong). Tidak ada yang diubah.');

            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->warn("Mode dry-run: ditemukan {$plaintextRows->count()} pengaturan sensitif yang masih plaintext:");
            foreach ($plaintextRows as $setting) {
                $this->line(" - {$setting->key} (group: {$setting->group})");
            }

            return self::SUCCESS;
        }

        $encryptedCount = 0;
        foreach ($plaintextRows as $setting) {
            Setting::set(
                $setting->key,
                (string) $setting->value,
                $setting->group ?: 'general',
                'encrypted'
            );
            $encryptedCount++;
            $this->line(" [ENCRYPTED] {$setting->key}");
        }

        $this->info("Selesai: {$encryptedCount} pengaturan sensitif berhasil dienkripsi dengan AES-256 (prefiks enc:).");

        return self::SUCCESS;
    }
}
