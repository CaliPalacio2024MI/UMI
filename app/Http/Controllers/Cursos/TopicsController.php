<?php

namespace App\Http\Controllers\Cursos;

use Illuminate\Http\Request;
use App\Models\Cursos\Course;
use App\Models\Cursos\Topics;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Http\Controllers\Controller;
use App\Models\SubtopicTemplate;
use Illuminate\Support\Facades\Storage;
use App\Models\TopicTemplate;

use App\Support\NarrationSelection;

class TopicsController extends Controller
{
    /**
     * Valores permitidos para el personaje visual y la voz independiente.
     */

    public function create(Course $course): View
    {
        $topicTemplates = TopicTemplate::orderBy('title')->get();
        $courseTopics = Topics::where('course_id', $course->id)->orderBy('title')->get();
        $subtopicTemplates = SubtopicTemplate::orderBy('title')->get();

        $course->load([
            'topics' => function ($query) {
                $query->orderBy('order');
            },
            'topics.activities',
            'topics.subtopics',
        ]);

        $formActions = route('topics.store');

        return view('layouts.Cursos.topic.create', [
            'course' => $course,
            'formActions' => $formActions,
            'topicTemplates' => $topicTemplates,
            'courseTopics' => $courseTopics,
            'subtopicTemplates' => $subtopicTemplates,
        ]);
    }

    /** Guardar un tema nuevo o agregar temas seleccionados desde la biblioteca. */
    public function store(Request $request): RedirectResponse
    {
        if ($request->input('selection_mode') === 'topic_templates') {
            $request->validate([
                'course_id' => 'required|exists:courses,id',
                'topic_templates' => 'required|array|min:1',
                'topic_templates.*' => 'integer|exists:topic_templates,id',
            ]);

            foreach ($request->topic_templates as $templateId) {
                $template = TopicTemplate::findOrFail($templateId);
                $maxOrder = Topics::where('course_id', $request->course_id)->max('order');
                $order = $maxOrder !== null ? $maxOrder + 1 : 0;

                $narration = NarrationSelection::fromModel($template);
                Topics::create([
                    'course_id' => $request->course_id,
                    'title' => $template->title,
                    'description' => $template->description,
                    'file_path' => $template->file_path,
                    'turtle_voice' => $template->turtle_voice ?? 2,
                    'show_turtle' => $narration['instructors'] !== ['none'],
                    'instructor' => $narration['instructor'],
                    'voice' => $narration['voice'],
                    'instructors' => $narration['instructors'],
                    'voices' => $narration['voices'],
                    'order' => $order,
                ]);
            }

            return back()->with('success', 'Temas agregados desde la biblioteca');
        }

        $validatedData = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'file' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf,doc,docx,ppt,pptx,mp4,mov,avi,wmv|max:163840',
            'video_segments' => 'nullable|array',
            'video_segments.*.start' => 'required_with:video_segments|string',
            'video_segments.*.end' => 'required_with:video_segments|string',
            'video_segments.*.turtle' => 'required_with:video_segments|integer|in:0,1',
        ]);
        $validatedData = array_merge($validatedData, NarrationSelection::validateRequest($request));

        if ($request->hasFile('file')) {
            $validatedData['file_path'] = $request->file('file')->store('topic_files', 'public');
        }

        unset($validatedData['file']);

        // Se conservan los campos antiguos mientras se termina la transición.
        $validatedData['show_title'] = $request->has('show_title');
        $validatedData['show_turtle'] = $request->has('show_turtle');
        $validatedData['turtle_voice'] = $request->input('turtle_voice');
        $validatedData['video_segments'] = ($request->has('video_segments') && !empty($request->video_segments))
            ? array_values($request->video_segments)
            : null;

        $maxOrder = Topics::where('course_id', $validatedData['course_id'])->max('order');
        $validatedData['order'] = $maxOrder !== null ? $maxOrder + 1 : 0;

        Topics::create($validatedData);

        return back()->with('success', 'Tema creado exitosamente.');
    }

    /** Datos del tema para el formulario/modal de edición existente. */
    public function edit(Topics $topic)
    {
        return response()->json([
            'id' => $topic->id,
            'title' => $topic->title,
            'description' => $topic->description,
            'file_path' => $topic->file_path,
            'course_id' => $topic->course_id,
            'show_title' => $topic->show_title,
            'show_turtle' => $topic->show_turtle,
            'turtle_voice' => $topic->turtle_voice,
            'instructor' => $topic->instructor,
            'voice' => $topic->voice,
            'instructors' => NarrationSelection::fromModel($topic)['instructors'],
            'voices' => NarrationSelection::fromModel($topic)['voices'],
            'video_segments' => $topic->video_segments,
        ]);
    }

    public function update(Request $request, Topics $topic)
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

        $topic->title = $request->input('title');
        $topic->description = $request->input('description');
        $topic->show_title = $request->has('show_title');
        $topic->show_turtle = $request->has('show_turtle');
        $topic->turtle_voice = $request->input('turtle_voice');
        $topic->instructor = $narration['instructor'];
        $topic->voice = $narration['voice'];
        $topic->instructors = $narration['instructors'];
        $topic->voices = $narration['voices'];
        $topic->video_segments = ($request->has('video_segments') && !empty($request->video_segments))
            ? array_values($request->video_segments)
            : null;

        if ($request->hasFile('file_path')) {
            if ($topic->file_path) {
                Storage::disk('public')->delete($topic->file_path);
            }
            $topic->file_path = $request->file('file_path')->store('topic_files', 'public');
        }

        $topic->save();

        return redirect()->back()->with('success', 'Tema actualizado correctamente.');
    }

    public function updateOrder(Request $request)
    {
        $validated = $request->validate([
            'topics' => 'required|array',
            'topics.*.id' => 'required|integer|exists:topics,id',
            'topics.*.order' => 'required|integer',
        ]);

        foreach ($validated['topics'] as $topicData) {
            Topics::where('id', $topicData['id'])->update(['order' => $topicData['order']]);
        }

        return response()->json(['success' => true]);
    }

    public function destroy(Topics $topic)
    {
        $topic->delete();
        return back()->with('success', '¡Tema eliminado exitosamente!');
    }
}
