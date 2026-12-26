<?php

use App\Models\Setting;
use Carbon\Carbon;

if (! function_exists('wib')) {
    /**
     * Format a date/time for display in Asia/Jakarta with locale-aware month names.
     *
     * Example (id locale): "06 Oktober 2026 19:00 WIB".
     */
    function wib(mixed $value, string $format = 'd F Y H:i', bool $suffix = true): string
    {
        if (blank($value)) {
            return '—';
        }

        try {
            $dt = $value instanceof DateTimeInterface
                ? Carbon::parse($value)
                : Carbon::parse((string) $value);
        } catch (Throwable) {
            return '—';
        }

        $out = $dt->translatedFormat($format);

        return $suffix ? $out.' WIB' : $out;
    }
}

if (! function_exists('brand_name')) {
    function brand_name(): string
    {
        try {
            $value = Setting::get('site_name');
        } catch (Throwable) {
            $value = null;
        }

        return trim((string) ($value ?: config('app.name', 'HelpDesk AI'))) ?: 'HelpDesk AI';
    }
}

if (! function_exists('brand_primary_color')) {
    function brand_primary_color(): string
    {
        try {
            $value = (string) Setting::get('brand_primary_color', '#066fd1');
        } catch (Throwable) {
            $value = '#066fd1';
        }

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : '#066fd1';
    }
}

if (! function_exists('brand_logo_url')) {
    function brand_logo_url(): ?string
    {
        try {
            $value = trim((string) Setting::get('brand_logo_url', ''));
        } catch (Throwable) {
            $value = '';
        }

        return $value !== '' ? $value : null;
    }
}

if (! function_exists('brand_tagline')) {
    function brand_tagline(): string
    {
        try {
            return trim((string) Setting::get('brand_tagline', ''));
        } catch (Throwable) {
            return '';
        }
    }
}

if (! function_exists('brand_footer_text')) {
    function brand_footer_text(): string
    {
        try {
            return trim((string) Setting::get('brand_footer_text', ''));
        } catch (Throwable) {
            return '';
        }
    }
}
