<?php

namespace App\Http\Controllers\Cursos;

use Illuminate\Http\Request;
use App\Models\Cursos\Subtopic;
use App\Models\Cursos\Topics;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use App\Models\SubtopicTemplate;

use App\Support\NarrationSelection;

class SubtopicsController extends Controller
{

    public function index()
    {
        // La ruta resource existe, pero el proyecto no utiliza actualmente este listado.
    }

    public function create(Topics $topic)
    {
        $course = $topic->course;

        return view('course.topic.create', [
            'topic' => $topic,
            'course' => $course,
            'type' => 'subtopic',
        ]);
    }

    public function store(Request $request)
    {
        if ($request->has('subtopic_templates') && count($request->subtopic_templates) > 0) {
            $request->validate([
                'topic_id' => 'required|exists:topics,id',
                'subtopic_templates' => 'required|array',
                'subtopic_templates.*' => 'integer|exists:subtopic_templates,id',
            ]);

            foreach ($request->subtopic_templates as $templateId) {
                $template = SubtopicTemplate::findOrFail($templateId);
                $maxOrder = Subtopic::where('topic_id', $request->topic_id)->max('order');
                $order = $maxOrder !== null ? $maxOrder + 1 : 0;

                $narration = NarrationSelection::fromModel($template);
                Subtopic::create([
                    'topic_id' => $request->topic_id,
                    'title' => $template->title,
                    'description' => $template->description,
                    'file_path' => $template->file_path,
                    'order' => $order,
                    'show_title' => true,
                    'show_turtle' => $narration['instructors'] !== ['none'],
                    'turtle_voice' => $template->turtle_voice ?? 2,
                    'instructor' => $narration['instructor'],
                    'voice' => $narration['voice'],
                    'instructors' => $narration['instructors'],
                    'voices' => $narration['voices'],
                ]);
            }

            return back()->with('success', 'Subtemas agregados desde la biblioteca.');
        }

        $validatedData = $request->validate([
            'topic_id' => 'required|exists:topics,id',
            'title' => 'required|string|max:150',
            'description' => 'nullable|string',
            'file_path' => 'nullable|file|mimes:pdf,doc,docx,pptx,mp4,mov,avi,wmv|max:51200',
            'order' => 'nullable|integer',
            'video_segments' => 'nullable|array',
            'video_segments.*.start' => 'required_with:video_segments|string',
            'video_segments.*.end' => 'required_with:video_segments|string',
            'video_segments.*.turtle' => 'required_with:video_segments|integer|in:0,1',
        ]);
        $validatedData = array_merge($validatedData, NarrationSelection::validateRequest($request));

        $topic = Topics::findOrFail($validatedData['topic_id']);

        if ($request->hasFile('file')) {
            $validatedData['file_path'] = $request->file('file')->store('subtopic', 'public');
        }
        unset($validatedData['file']);

        $validatedData['show_title'] = $request->has('show_title');
        $validatedData['show_turtle'] = $request->has('show_turtle');
        $validatedData['turtle_voice'] = $request->input('turtle_voice');

        if ($request->has('video_segments') && !empty($request->video_segments)) {
            $validatedData['video_segments'] = array_values($request->video_segments);
        } else {
            $validatedData['video_segments'] = null;
        }

        if (!isset($validatedData['order'])) {
            $maxOrder = Subtopic::where('topic_id', $topic->id)->max('order');
            $validatedData['order'] = $maxOrder !== null ? $maxOrder + 1 : 0;
        }

        $topic->subtopics()->create($validatedData);

        return back()->with('success', 'Subtema creado exitosamente.');
    }

    public function show(string $id)
    {
        // La ruta resource existe, pero el proyecto no utiliza actualmente este método.
    }

    public function edit(string $id)
    {
        // La edición visual de subtemas requiere una vista/flujo adicional; no se altera aquí.
    }

    public function update(Request $request, Subtopic $subtopic)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'file_path' => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,mp4,mov,avi,wmv|max:163840',
            'video_segments' => 'nullable|array',
            'video_segments.*.start' => 'required_with:video_segments|string',
            'video_segments.*.end' => 'required_with:video_segments|string',
            'video_segments.*.turtle' => 'required_with:video_segments|integer|in:0,1',
        ]);
        $narration = NarrationSelection::validateRequest($request);

        $subtopic->title = $request->title;
        $subtopic->description = $request->description;
        $subtopic->show_title = $request->has('show_title');
        $subtopic->show_turtle = $request->has('show_turtle');
        $subtopic->turtle_voice = $request->input('turtle_voice');
        $subtopic->instructor = $narration['instructor'];
        $subtopic->voice = $narration['voice'];
        $subtopic->instructors = $narration['instructors'];
        $subtopic->voices = $narration['voices'];

        $subtopic->video_segments = ($request->has('video_segments') && !empty($request->video_segments))
            ? array_values($request->video_segments)
            : null;

        if ($request->hasFile('file_path')) {
            if ($subtopic->file_path) {
                Storage::disk('public')->delete($subtopic->file_path);
            }
            $subtopic->file_path = $request->file('file_path')->store('subtopic_files', 'public');
        }

        $subtopic->save();

        return redirect()->back()->with('success', 'Subtema actualizado correctamente.');
    }

    public function destroy(Subtopic $subtopic)
    {
        if ($subtopic->file_path) {
            Storage::disk('public')->delete($subtopic->file_path);
        }

        $subtopic->delete();

        return back()->with('success', '¡Subtema eliminado exitosamente!');
    }
}
