<?php

namespace App\Http\Controllers\Cursos;

use Illuminate\Http\Request;
use App\Models\Cursos\Subtopic;
use App\Models\Cursos\Topics;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use App\Models\SubtopicTemplate;

class SubtopicsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Topics $topic)
    {
        $course = $topic->course;
        return view('course.topic.create', [
            'topic' => $topic,
            'course' => $course,
            'type' => 'subtopic',
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Guardar subtemas desde biblioteca
        if ($request->has('subtopic_templates') && count($request->subtopic_templates) > 0) {
            foreach ($request->subtopic_templates as $templateId) {
                $template = SubtopicTemplate::find($templateId);

                $maxOrder = Subtopic::where('topic_id', $request->topic_id)->max('order');
                $order = $maxOrder !== null ? $maxOrder + 1 : 0;

                Subtopic::create([
                    'topic_id' => $request->topic_id,
                    'title' => $template->title,
                    'description' => $template->description,
                    'file_path' => $template->file_path,
                    'order' => $order,
                    'show_title' => true,
                    'show_turtle' => true,
                    'turtle_voice' => $template->turtle_voice ?? 2,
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

        $topic = Topics::findOrFail($validatedData['topic_id']);

        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('subtopic', 'public');
            $validatedData['file_path'] = $path;
            unset($validatedData['file']);
        }

        $validatedData['show_title'] = $request->has('show_title');
        $validatedData['show_turtle'] = $request->has('show_turtle');
        $validatedData['turtle_voice'] = $request->input('turtle_voice', null);

        if ($request->has('video_segments')) {
            $validatedData['video_segments'] = $request->video_segments;
        }

        if (!isset($validatedData['order'])) {
            $maxOrder = Subtopic::where('topic_id', $topic->id)->max('order');
            $validatedData['order'] = $maxOrder !== null ? $maxOrder + 1 : 0;
        }

        $topic->subtopics()->create($validatedData);

        return back()->with('success', 'Subtema creado exitosamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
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

        // Actualizar campos básicos
        $subtopic->title = $request->title;
        $subtopic->description = $request->description;
        $subtopic->show_title = $request->has('show_title');
        $subtopic->show_turtle = $request->has('show_turtle');
        $subtopic->turtle_voice = $request->input('turtle_voice', null);

        // Guardar segmentos de video
        if ($request->has('video_segments')) {
            $subtopic->video_segments = $request->video_segments;
        } else {
            $subtopic->video_segments = null;
        }

        // Manejar archivo si se subió uno nuevo
        if ($request->hasFile('file_path')) {
            if ($subtopic->file_path) {
                Storage::disk('public')->delete($subtopic->file_path);
            }
            $subtopic->file_path = $request->file('file_path')->store('subtopic_files', 'public');
        }

        $subtopic->save();

        return redirect()->back()->with('success', 'Subtema actualizado correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Subtopic $subtopic)
    {
        if ($subtopic->file_path) {
            Storage::disk('public')->delete($subtopic->file_path);
        }

        $subtopic->delete();

        return back()->with('success', '¡Subtema eliminado exitosamente!');
    }
}