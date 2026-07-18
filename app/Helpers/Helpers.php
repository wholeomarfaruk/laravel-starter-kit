<?php
//Helpers/Helpers.php
use App\Models\File;
use App\Models\Setting;
use Illuminate\Support\Carbon;

if (!function_exists('file_path')) {
    function file_path($id, $type = 'original')
    {
        $file = File::with('items')->find($id);

        if (!$file) {
            return null;
        }

        $item = $file->items->firstWhere('type', $type);

        return $item ? asset('storage/' . $item->path) : null;
    }
}

if (!function_exists('site_timezone')) {
    /**
     * The site's configured display timezone (falls back to config('app.timezone'), i.e. UTC storage).
     */
    function site_timezone(): string
    {
        $timezone = Setting::get('timezone', config('app.timezone'));

        return in_array($timezone, timezone_identifiers_list(), true) ? $timezone : config('app.timezone');
    }
}

if (!function_exists('local_time')) {
    /**
     * Convert a stored (UTC) datetime to the site's configured display timezone.
     * Storage/casting stays UTC; only this converts for display.
     */
    function local_time(\DateTimeInterface|string|null $date): ?Carbon
    {
        if ($date === null) {
            return null;
        }

        return Carbon::parse($date)->setTimezone(site_timezone());
    }
}
