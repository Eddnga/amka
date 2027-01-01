<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    private const RULES = ['name' => ['required', 'string', 'max:160'], 'phone' => ['nullable', 'string', 'max:40'], 'email' => ['nullable', 'email', 'max:160'], 'notes' => ['nullable', 'string', 'max:500']];

    public function store(Request $request)
    {
        $s = Supplier::create($request->validate(self::RULES));

        return back()->with('status', "{$s->name} added.");
    }

    public function update(Request $request, Supplier $supplier)
    {
        $supplier->update($request->validate(self::RULES));

        return back()->with('status', 'Supplier saved.');
    }
}
