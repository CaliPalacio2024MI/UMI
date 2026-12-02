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
        'instructor',
        'voice',
        'instructors',
        'voices',
    ];

    protected $casts = [
        'instructors' => 'array',
        'voices' => 'array',
    ];
}