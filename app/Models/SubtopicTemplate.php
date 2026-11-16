<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubtopicTemplate extends Model
{
    protected $fillable = [
        'title',
        'description',
        'file_path',
        'turtle_voice',
    ];
}