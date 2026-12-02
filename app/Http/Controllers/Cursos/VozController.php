<?php

namespace App\Http\Controllers\Cursos;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Voz de las tortuguitas (Toby y Mely).
 * La llave de ElevenLabs vive en el .env (ELEVENLABS_API_KEY), ya no en el código de la vista.
 * Si no hay llave o el servicio falla, responde 204 y la página usa la voz del navegador.
 * Cuando tengan el modelo de voz propio, aquí es donde se conecta.
 */
class VozController extends Controller
{
    public function hablar(Request $request)
    {
        $data = $request->validate([
            'text'  => 'required|string|max:5000',
            'voice' => 'nullable|integer|in:0,1',
        ]);

        $key = config('services.elevenlabs.key');
        if (! $key) {
            return response()->noContent();
        }

        $voces = config('services.elevenlabs.voices', []);
        $voiceId = $voces[(int) ($data['voice'] ?? 0)] ?? ($voces[0] ?? null);
        if (! $voiceId) {
            return response()->noContent();
        }

        try {
            $res = Http::timeout(30)
                ->withHeaders(['xi-api-key' => $key, 'Accept' => 'audio/mpeg'])
                ->post("https://api.elevenlabs.io/v1/text-to-speech/{$voiceId}", [
                    'text'           => $data['text'],
                    'model_id'       => config('services.elevenlabs.model', 'eleven_multilingual_v2'),
                    'voice_settings' => ['stability' => 0.5, 'similarity_boost' => 0.75],
                ]);

            if (! $res->successful()) {
                Log::warning('Voz tortuguitas: ElevenLabs respondió ' . $res->status(), ['body' => mb_substr($res->body(), 0, 300)]);
                return response()->noContent();
            }

            return response($res->body(), 200, ['Content-Type' => 'audio/mpeg']);
        } catch (\Throwable $e) {
            Log::warning('Voz tortuguitas: ' . $e->getMessage());
            return response()->noContent();
        }
    }
}
