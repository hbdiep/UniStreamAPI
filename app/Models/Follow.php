<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Follow extends Model
{
    //define global var for this model
    const FOLLOWED = 1;
    const NOT_FOLLOW = 0;
    const OWNER = 2;

    use HasFactory;
    
    protected $table = 'follows';

    protected $fillable = [
        'user_id', 'follow_id'
        
    ];
}
