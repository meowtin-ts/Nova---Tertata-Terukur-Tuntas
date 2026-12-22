<?php

if (!function_exists('format_localized_date')) {
    function format_localized_date($date, $locale = null)
    {
        if (!$date) return '-';
        
        $locale = $locale ?: app()->getLocale();
        
        try {
            $carbon = $date instanceof \Carbon\Carbon ? $date : \Carbon\Carbon::parse($date);
            
            if ($locale === 'en') {
                return $carbon->locale('en')->isoFormat('D MMM YYYY');
            }

            // Indonesian and Sundanese fallback to Indonesian date names.
            return $carbon->locale('id')->isoFormat('D MMM YYYY');
        } catch (\Exception $e) {
            return is_string($date) ? $date : '-';
        }
    }
}
