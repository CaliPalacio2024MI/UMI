<?php

namespace App\Http\Controllers;

use App\Models\SubtopicTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

use App\Support\NarrationSelection;

class SubtopicTemplateController extends Controller
{

    public function index()
    {
        $templates = SubtopicTemplate::orderBy('title')->get();
        return view('subtopics_template.index', compact('templates'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'file' => 'nullable|file|mimes:pdf,mp4,doc,docx|max:204800',
            'turtle_voice' => 'nullable|integer|in:0,1,2',
        ]);
        $data = array_merge($data, NarrationSelection::validateRequest($request));
        $data['turtle_voice'] = $request->input('turtle_voice', 2);

        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store('subtopic_files', 'public');
        }
        unset($data['file']);

        SubtopicTemplate::create($data);

        return redirect()->route('subtopics_template.index')->with('success', 'Subtema añadido a la biblioteca correctamente.');
    }

    public function edit($id)
    {
        $template = SubtopicTemplate::findOrFail($id);
        $templates = SubtopicTemplate::orderBy('title')->get();
        return view('subtopics_template.edit', compact('template', 'templates'));
    }

    public function update(Request $request, $id)
    {
        $template = SubtopicTemplate::findOrFail($id);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'file' => 'nullable|file|mimes:pdf,mp4,doc,docx|max:204800',
            'turtle_voice' => 'nullable|integer|in:0,1,2',
        ]);
        $data = array_merge($data, NarrationSelection::validateRequest($request));
        $data['turtle_voice'] = $request->input('turtle_voice', 2);

        if ($request->hasFile('file')) {
            if ($template->file_path) {
                Storage::disk('public')->delete($template->file_path);
            }
            $data['file_path'] = $request->file('file')->store('subtopic_files', 'public');
        }
        unset($data['file']);

        $template->update($data);

        return redirect()->route('subtopics_template.index')->with('success', 'Subtema actualizado correctamente.');
    }

    public function destroy($id)
    {
        $template = SubtopicTemplate::findOrFail($id);

        if ($template->file_path) {
            Storage::disk('public')->delete($template->file_path);
        }

        $template->delete();

        return redirect()->route('subtopics_template.index')->with('success', 'Subtema eliminado de la biblioteca.');
    }
}
