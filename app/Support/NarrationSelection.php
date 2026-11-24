<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Normaliza y valida dos listas independientes: personajes y voces.
 * La posición 1 de personajes corresponde a la posición 1 de voces,
 * y la posición 2 a la posición 2. No se asocian por género ni por identidad.
 */
class NarrationSelection
{
    public const INSTRUCTORS = ['toby', 'meli', 'instructor_male', 'instructor_female', 'none'];
    public const VOICES = ['toby', 'meli', 'male', 'female', 'none'];

    public static function validateRequest(Request $request): array
    {
        // Compatibilidad con formularios antiguos que enviaban un solo valor.
        $rawInstructors = $request->input('instructors');
        $rawVoices = $request->input('voices');

        if (!is_array($rawInstructors)) {
            $rawInstructors = [$request->input('instructor', 'none') ?: 'none'];
        }
        if (!is_array($rawVoices)) {
            $rawVoices = [$request->input('voice', 'none') ?: 'none'];
        }

        $rawInstructors = array_values(array_filter($rawInstructors, fn ($value) => $value !== null && $value !== ''));
        $rawVoices = array_values(array_filter($rawVoices, fn ($value) => $value !== null && $value !== ''));

        $validated = validator(
            ['instructors' => $rawInstructors, 'voices' => $rawVoices],
            [
                'instructors' => 'required|array|min:1|max:2',
                'instructors.*' => 'required|string|distinct|in:' . implode(',', self::INSTRUCTORS),
                'voices' => 'required|array|min:1|max:2',
                'voices.*' => 'required|string|distinct|in:' . implode(',', self::VOICES),
            ],
            [
                'instructors.required' => 'Selecciona un instructor o “Sin instructor”.',
                'instructors.min' => 'Selecciona al menos una opción de instructor.',
                'instructors.max' => 'Puedes seleccionar como máximo dos instructores.',
                'voices.required' => 'Selecciona una voz o “Sin voz”.',
                'voices.min' => 'Selecciona al menos una opción de voz.',
                'voices.max' => 'Puedes seleccionar como máximo dos voces.',
            ]
        )->validate();

        $instructors = array_values($validated['instructors']);
        $voices = array_values($validated['voices']);

        if (in_array('none', $instructors, true) && count($instructors) > 1) {
            throw ValidationException::withMessages([
                'instructors' => '“Sin instructor” es una opción exclusiva; no se combina con personajes.',
            ]);
        }

        if (in_array('none', $voices, true) && count($voices) > 1) {
            throw ValidationException::withMessages([
                'voices' => '“Sin voz” es una opción exclusiva; no se combina con otras voces.',
            ]);
        }

        $hasVisibleInstructors = $instructors !== ['none'];
        $hasAudibleVoices = $voices !== ['none'];

        if (!$hasAudibleVoices && $hasVisibleInstructors) {
            throw ValidationException::withMessages([
                'voices' => '“Sin voz” requiere seleccionar también “Sin instructor”.',
            ]);
        }

        if ($hasVisibleInstructors && count($instructors) !== count($voices)) {
            throw ValidationException::withMessages([
                'voices' => 'Selecciona el mismo número de voces que de instructores.',
            ]);
        }

        return [
            'instructors' => $instructors,
            'voices' => $voices,
            // Se mantienen los campos singulares por compatibilidad con código existente.
            'instructor' => $instructors[0] ?? 'none',
            'voice' => $voices[0] ?? 'none',
        ];
    }

    /** Recupera arrays nuevos o normaliza registros que solo guardaban un valor. */
    public static function fromModel($model): array
    {
        $attributes = method_exists($model, 'getAttributes') ? $model->getAttributes() : [];
        $hasShowTurtle = array_key_exists('show_turtle', $attributes);
        $legacyEnabled = !$hasShowTurtle || (bool) ($model->show_turtle ?? false);
        $legacyMode = isset($model->turtle_voice) ? (int) $model->turtle_voice : null;

        $legacyInstructors = ['none'];
        $legacyVoices = ['none'];
        if ($legacyMode !== null) {
            if ($legacyMode === 0) {
                $legacyVoices = ['toby'];
                if ($legacyEnabled) $legacyInstructors = ['toby'];
            } elseif ($legacyMode === 1) {
                $legacyVoices = ['meli'];
                if ($legacyEnabled) $legacyInstructors = ['meli'];
            } else {
                $legacyVoices = ['toby', 'meli'];
                if ($legacyEnabled) $legacyInstructors = ['toby', 'meli'];
            }
        }

        $storedInstructors = $model->instructors ?? null;
        $storedVoices = $model->voices ?? null;

        $instructors = is_array($storedInstructors) && count($storedInstructors)
            ? array_values($storedInstructors)
            : (!empty($model->instructor) ? [$model->instructor] : $legacyInstructors);

        $voices = is_array($storedVoices) && count($storedVoices)
            ? array_values($storedVoices)
            : (!empty($model->voice) ? [$model->voice] : $legacyVoices);

        if (!$instructors) $instructors = ['none'];
        if (!$voices) $voices = ['none'];

        return [
            'instructors' => $instructors,
            'voices' => $voices,
            'instructor' => $instructors[0] ?? 'none',
            'voice' => $voices[0] ?? 'none',
        ];
    }
}
