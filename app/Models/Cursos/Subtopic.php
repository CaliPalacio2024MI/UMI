<?php

namespace App\Models\Cursos;

use Illuminate\Database\Eloquent\Model;
use App\Models\Cursos\Completion;

class Subtopic extends Model
{
    protected $fillable = [
        'topic_id',
        'title',
        'description',
        'file_path',
        'order',
        'show_title',
        'show_turtle',
        'video_segments',
        'turtle_voice',
        'instructor',
        'voice',
        'instructors',
        'voices',
    ];

    protected $casts = [
        'instructors' => 'array',
        'voices' => 'array',
        'show_title' => 'boolean',
        'show_turtle' => 'boolean',
        'video_segments' => 'array',
    ];

    public function topic()
    {
        return $this->belongsTo(Topics::class, 'topic_id');
    }

    public function activities()
    {
        return $this->hasMany(Activities::class, 'subtopic_id');
    }

    public function completions()
    {
        return $this->morphMany(Completion::class, 'completable');
    }
}