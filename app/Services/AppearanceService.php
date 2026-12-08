<?php

namespace App\Services;

use App\Models\AppearanceSetting;
use App\Support\SafeCssSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class AppearanceService
{
    /**
     * Get the active appearance settings, or instantiate with defaults.
     */
    public function getSettings(): AppearanceSetting
    {
        $settings = Cache::get('appearance_settings');

        if ($settings instanceof AppearanceSetting) {
            return $settings;
        }

        // Cache is empty, corrupt, or contains an incomplete class due to serialization issues.
        Cache::forget('appearance_settings');

        $settings = AppearanceSetting::first();

        if (! $settings) {
            $settings = AppearanceSetting::create([
                'app_name' => 'Sistem Terpadu SMA ISA 1',
                'logo_path' => null,
                'logo_dark_path' => null,
                'favicon_path' => null,
                'primary_color' => '#3b82f6',
                'secondary_color' => '#8b5cf6',
                'accent_color' => '#06b6d4',
                'sidebar_color' => '#0f172a',
                'font_family' => 'Inter',
                'custom_css' => null,
                'login_background_path' => null,
                'footer_text' => '© '.now()->year.' '.school_name(),
            ]);
        }

        Cache::forever('appearance_settings', $settings);

        return $settings;
    }

    /**
     * Get the list of premium Google Fonts available for selection.
     */
    public function getAvailableFonts(): array
    {
        return [
            'Inter' => 'Inter (Modern & Clean)',
            'Poppins' => 'Poppins (Soft & Friendly)',
            'Roboto' => 'Roboto (Sharp & Standard)',
            'Outfit' => 'Outfit (Sophisticated & Modern)',
            'Plus Jakarta Sans' => 'Plus Jakarta Sans (Sleek & Professional)',
            'Montserrat' => 'Montserrat (Bold & Elegant)',
            'Playfair Display' => 'Playfair Display (Classic Serif)',
        ];
    }

    /**
     * Generate dynamic CSS variable injection based on setting state.
     */
    public function generateCssVariables(AppearanceSetting $setting): string
    {
        // Fallback checks
        $primary = preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', (string) $setting->primary_color) ? $setting->primary_color : '#3b82f6';
        $secondary = preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', (string) $setting->secondary_color) ? $setting->secondary_color : '#8b5cf6';
        $accent = preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', (string) $setting->accent_color) ? $setting->accent_color : '#06b6d4';
        $sidebar = preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', (string) $setting->sidebar_color) ? $setting->sidebar_color : '#0f172a';
        $font = SafeCssSanitizer::cleanFontFamily($setting->font_family);

        $css = "
        :root {
            --color-primary: {$primary};
            --color-secondary: {$secondary};
            --color-accent: {$accent};
            --color-sidebar: {$sidebar};
            --font-family: '{$font}', sans-serif;
        }
        ";

        $cleanCustomCss = SafeCssSanitizer::clean($setting->custom_css);
        if ($cleanCustomCss !== '') {
            $css .= "\n/* Kustom CSS Tambahan */\n".$cleanCustomCss;
        }

        return $css;
    }

    /**
     * Save/Update the appearance settings with optional image file uploads.
     */
    public function saveSettings(array $data): void
    {
        $settings = $this->getSettings();

        $updateData = [];

        // Handle text/config fields
        $fields = [
            'app_name', 'primary_color', 'secondary_color',
            'accent_color', 'sidebar_color', 'font_family',
            'custom_css', 'footer_text',
        ];

        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                if ($field === 'custom_css') {
                    $cleanedCss = SafeCssSanitizer::clean($data[$field]);
                    $updateData[$field] = $cleanedCss !== '' ? $cleanedCss : null;
                } elseif ($field === 'font_family') {
                    $updateData[$field] = SafeCssSanitizer::cleanFontFamily($data[$field]);
                } else {
                    $updateData[$field] = $data[$field];
                }
            }
        }

        // Handle Logo Uploads
        $uploadFields = ['logo', 'logo_dark', 'favicon', 'login_background'];
        foreach ($uploadFields as $uf) {
            $key = $uf.'_path';
            if (isset($data[$uf]) && $data[$uf] instanceof UploadedFile) {
                // Delete old file if exists
                if ($settings->$key) {
                    Storage::disk('public')->delete($settings->$key);
                }
                // Store new file
                $updateData[$key] = $data[$uf]->store('uploads/appearance', 'public');
            }
        }

        $settings->update($updateData);
        Cache::forget('appearance_settings');
        Cache::forget('appearance_css_variables');
    }

    /**
     * Reset appearance settings to factory defaults and delete old uploads.
     */
    public function resetToDefault(): void
    {
        $settings = AppearanceSetting::first();
        if ($settings) {
            $uploadFields = ['logo_path', 'logo_dark_path', 'favicon_path', 'login_background_path'];
            foreach ($uploadFields as $key) {
                if ($settings->$key) {
                    Storage::disk('public')->delete($settings->$key);
                }
            }
            $settings->delete();
        }

        Cache::forget('appearance_settings');
        Cache::forget('appearance_css_variables');

        // Re-initialize with defaults
        $this->getSettings();
    }
}
