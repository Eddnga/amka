<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function store(Request $request)
    {
        $data = $this->data($request);
        Category::create($data + ['slug' => Category::uniqueSlug($data['name'])]);

        return back()->with('status', "Category {$data['name']} added.");
    }

    public function update(Request $request, Category $category)
    {
        $category->update($this->data($request));

        return back()->with('status', 'Category saved.');
    }

    public function destroy(Category $category)
    {
        $category->delete();

        return back()->with('status', 'Category removed. Its products are still there, without a category.');
    }

    private function data(Request $request): array
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'sort' => ['nullable', 'integer', 'min:0', 'max:100000']]);

        return ['name' => $data['name'], 'sort' => $data['sort'] ?? 0];
    }
}
