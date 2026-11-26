<?php

if (!function_exists('ordinal')) {
    /**
     * Convert an integer to its ordinal string representation.
     * e.g. 1 => '1st', 2 => '2nd', 3 => '3rd', 4 => '4th'
     */
    function ordinal(int $n): string
    {
        $suffix = ['th', 'st', 'nd', 'rd'];
        $v = $n % 100;
        return $n . ($suffix[($v - 20) % 10] ?? $suffix[$v] ?? $suffix[0]);
    }
}

if (!function_exists('formatHoursMinutes')) {
    /**
     * Format decimal hours into human-readable hours and minutes.
     * e.g. 4.17 => "4 hrs and 10 mins", 4.0 => "4 hrs", 0.5 => "30 mins"
     */
    function formatHoursMinutes($hours): string
    {
        $totalMinutes = (int) round(max(0, (float) ($hours ?? 0)) * 60);
        if ($totalMinutes === 0) {
            return '0 hrs';
        }

        $h = intdiv($totalMinutes, 60);
        $m = $totalMinutes % 60;

        $parts = [];
        if ($h > 0) {
            $parts[] = $h . ' ' . ($h === 1 ? 'hr' : 'hrs');
        }
        if ($m > 0) {
            $parts[] = $m . ' ' . ($m === 1 ? 'min' : 'mins');
        }

        return implode(' and ', $parts);
    }
}
