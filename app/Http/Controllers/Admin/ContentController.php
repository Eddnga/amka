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
        $all = array_merge(...array_values(Content::FIELDS));
        $data = $request->validate(Content::rules($all), [], array_map(fn ($f) => strtolower($f[0]), $all));
        $save = [];
        foreach ($all as $key => [, $type]) {
            if ($type !== 'image') {
                if ($request->has($key)) {
                    $save[$key] = $data[$key] ?? '';
                }
            } elseif ($request->hasFile($key)) {
                $save[$key] = Media::replace($request->file($key), Content::get($key), 'shop');
            }
        }
        Content::set($save);

        return back()->with('status', 'Saved. The shop shows it now.');
    }
}
