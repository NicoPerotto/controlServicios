<?php

namespace App\Filament\User\Services;

class Helpers
{
    public static function isMobile(){
        return 1 === preg_match('/(android|webos|iphone|ipad|ipod|blackberry|iemobile|opera mini)/i', request()->userAgent());
    }

}