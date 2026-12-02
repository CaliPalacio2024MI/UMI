<?php

namespace App\Models\Cursos;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Group;
use App\Models\User;
use App\Models\Attendance;
// Course está en este mismo namespace (App\Models\Cursos\Course)

class CourseSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'session_number',
        'date',
        'start_time',
        'end_time',
        'attendance_enabled',
        'qr_token',
        'instructor_name'
    ];

    protected $casts = [
        'session_number' => 'integer',
    ];

    /** Sesión del curso (1..N) o null si es un horario extra. */
    public function esSesion(): bool
    {
        return ! is_null($this->session_number);
    }

    /** ¿Ya tiene fecha y horas? (las sesiones se crean vacías) */
    public function tieneHorario(): bool
    {
        return ! empty($this->date) && ! empty($this->start_time) && ! empty($this->end_time);
    }

    /** "Sesión 2" o la fecha y hora del horario. */
    public function etiqueta(): string
    {
        $partes = [];
        if ($this->esSesion()) {
            $partes[] = 'Sesión ' . $this->session_number;
        }
        if ($this->tieneHorario()) {
            $partes[] = \Carbon\Carbon::parse($this->date)->format('d/m/Y') . ' · '
                . \Carbon\Carbon::parse($this->start_time)->format('H:i') . ' - '
                . \Carbon\Carbon::parse($this->end_time)->format('H:i');
        } elseif ($this->esSesion()) {
            $partes[] = 'Sin información';
        }
        return implode(' · ', $partes);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }
    public function groups()
    {
    return $this->belongsToMany(
        Group::class,
        'group_session',
        'course_session_id',
        'group_id'
    );
    }

}
