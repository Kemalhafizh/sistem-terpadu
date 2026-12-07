<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group', 'type'];

    private const ENCRYPTED_KEYS = [
        'whatsapp_api_token',
        'midtrans_server_key',
        'fcm_credentials',
        'smtp_password',
    ];

    private const ENCRYPTED_PREFIX = 'enc:';

    /**
     * Daftar kunci pengaturan sensitif yang wajib tersimpan terenkripsi at-rest.
     *
     * @return list<string>
     */
    public static function encryptedKeys(): array
    {
        return self::ENCRYPTED_KEYS;
    }

    public static function isEncryptedValue(mixed $value): bool
    {
        return is_string($value) && str_starts_with($value, self::ENCRYPTED_PREFIX);
    }

    public static function get($key, $default = null)
    {
        $raw = Cache::rememberForever("setting_{$key}", function () use ($key) {
            $setting = self::where('key', $key)->first();

            return $setting ? $setting->value : null;
        });

        if ($raw === null) {
            return $default;
        }

        if (is_string($raw) && str_starts_with($raw, self::ENCRYPTED_PREFIX)) {
            try {
                return Crypt::decryptString(substr($raw, strlen(self::ENCRYPTED_PREFIX)));
            } catch (\Throwable) {
                return $default;
            }
        }

        return $raw;
    }

    public static function set($key, $value, $group = 'general', $type = 'text')
    {
        $storedValue = $value;
        if (
            (in_array((string) $key, self::ENCRYPTED_KEYS, true) || $type === 'encrypted')
            && is_string($value)
            && $value !== ''
            && ! str_starts_with($value, self::ENCRYPTED_PREFIX)
        ) {
            $storedValue = self::ENCRYPTED_PREFIX.Crypt::encryptString($value);
            $type = 'encrypted';
        }

        $setting = self::updateOrCreate(
            ['key' => $key],
            ['value' => $storedValue, 'group' => $group, 'type' => $type]
        );

        Cache::forget("setting_{$key}");
        Cache::forget('settings_all');

        return $setting;
    }
}
