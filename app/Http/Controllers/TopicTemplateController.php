<?php

namespace App\Http\Controllers;

use App\Models\TopicTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

use App\Support\NarrationSelection;

class TopicTemplateController extends Controller
{

    public function index()
    {
        $templates = TopicTemplate::orderBy('title')->get();
        return view('templates.index', compact('templates'));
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
            $data['file_path'] = $request->file('file')->store('topic_files', 'public');
        }
        unset($data['file']);

        TopicTemplate::create($data);

        return redirect()->route('templates.index')->with('success', 'Tema añadido a la biblioteca correctamente.');
    }

    public function edit($id)
    {
        $template = TopicTemplate::findOrFail($id);
        $templates = TopicTemplate::orderBy('title')->get();
        return view('templates.edit', compact('template', 'templates'));
    }

    public function update(Request $request, $id)
    {
        $template = TopicTemplate::findOrFail($id);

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
            $data['file_path'] = $request->file('file')->store('topic_files', 'public');
        }
        unset($data['file']);

        $template->update($data);

        return redirect()->route('templates.index')->with('success', 'Tema actualizado correctamente.');
    }

    public function destroy($id)
    {
        $template = TopicTemplate::findOrFail($id);

        if ($template->file_path) {
            Storage::disk('public')->delete($template->file_path);
        }

        $template->delete();

        return redirect()->route('templates.index')->with('success', 'Tema eliminado de la biblioteca.');
    }

    public function create()
    {
        return view('templates.create');
    }
}
