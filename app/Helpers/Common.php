<?php

namespace App\Helpers;

use Carbon\Carbon;
use App\Helpers\Common;

class Common
{
    /**
     * Global static method update info of live
     * 
     * @param $live 
     */
    public static function updateLiveInfo($live){
        //Render thumbnail of live
        $live->thumbnail = env('APP_URL') . '/uploads/thumbnails/' . $live->thumbnail;  
        $live->time_start= Common::parseTimeAgo($live->time_start); 
        return $live;
    }
    /**
     * Global static method update info of live
     * 
     * @param [String] $time
     * @return $string
     */
    public static function parseTimeAgo($time)
    {
        return Carbon::parse($time)->diffForHumans();
    }
}