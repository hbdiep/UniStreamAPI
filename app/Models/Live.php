<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Live extends Model
{
    use HasFactory;

    protected $table = 'lives';

    protected $fillable = [
        'stream_id', 'title', 'thumbnail',
        'time_start', 'time_end', 'stream_url',
        'stream_key', 'watch_url', 'embed_url'
    ];

    public function streamer()
    {
        return $this->hasOne('\App\MOdels\User', 'id', 'streamer_id');
    }
}
