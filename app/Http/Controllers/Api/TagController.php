<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TagController extends Controller
{
    public function index()
    {
        return Tag::withCount('tasks')->orderBy('name')->get();
    }

    public function store(Request $request)
    {
        return response()->json(Tag::create($this->validateTag($request)), 201);
    }

    public function show(Tag $tag)
    {
        return $tag->loadCount('tasks');
    }

    public function update(Request $request, Tag $tag)
    {
        $tag->update($this->validateTag($request, $tag));
        return $tag;
    }

    public function destroy(Tag $tag)
    {
        $tag->delete();
        return response()->noContent();
    }

    private function validateTag(Request $request, ?Tag $tag = null): array
    {
        $required = $tag ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'max:60', Rule::unique('tags', 'name')->ignore($tag)],
            'color' => ['nullable', 'string', 'max:7'],
        ]);
    }
}
