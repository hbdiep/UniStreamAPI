<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Push extends Model
{
    const STATUS_WAIT = 'wait';
    const STATUS_DONE = 'done';
    const STATUS_FAIL = 'fail';

    use HasFactory;

    protected $table = 'pushs';

    protected $fillable = [
        'title', 'content', 'status', 'user_id'
        
    ];
}
