<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\{Content, Media};
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function edit() { return view('admin.content', ['fields' => Content::FIELDS]); }

    public function update(Request $request)
    {
        $rules = [];
        $names = [];
        foreach (Content::FIELDS as $fields) {
            foreach ($fields as $key => [$label, $type]) {
                $rules[$key] = match ($type) {
                    'image' => Media::RULE,
                    'url' => ['nullable', 'url:http,https', 'max:500'],
                    'email' => ['nullable', 'email', 'max:160'],
                    'text' => ['nullable', 'string', 'max:300'],
                    default => ['nullable', 'string', 'max:5000'],
                };
                $names[$key] = strtolower($label);
            }
        }
        $data = $request->validate($rules, [], $names);
        $save = [];
        foreach (Content::FIELDS as $fields) {
            foreach ($fields as $key => [, $type]) {
                if ($type !== 'image') {
                    if ($request->has($key)) {
                        $save[$key] = $data[$key] ?? '';
                    }
                } elseif ($request->hasFile($key)) {
                    $save[$key] = Media::replace($request->file($key), Content::get($key), 'shop');
                }
            }
        }
        Content::set($save);

        return back()->with('status', 'Saved. The shop shows it now.');
    }
}
