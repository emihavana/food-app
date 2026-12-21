<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Food;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class FoodController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Foods/Index', [
            'foods' => Food::orderBy('category')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/Foods/Form', [
            'food' => null,
            'categories' => Food::CATEGORIES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('foods', 'public');
        } else {
            unset($data['image']);
        }

        Food::create($data);

        return to_route('admin.foods.index')->with('success', 'Food added.');
    }

    public function edit(Food $food)
    {
        return Inertia::render('Admin/Foods/Form', [
            'food' => $food,
            'categories' => Food::CATEGORIES,
        ]);
    }

    public function update(Request $request, Food $food)
    {
        $data = $request->validate($this->rules());

        if ($request->hasFile('image')) {
            if ($food->image) {
                Storage::disk('public')->delete($food->image);
            }
            $data['image'] = $request->file('image')->store('foods', 'public');
        } else {
            unset($data['image']); // keep the current picture
        }

        $food->update($data);

        return to_route('admin.foods.index')->with('success', 'Food updated.');
    }

    public function destroy(Food $food)
    {
        $food->delete(); // soft delete: past orders still show the item name

        return back()->with('success', 'Food deleted.');
    }

    /** Available <-> not available (e.g. sold out, or still being cooked). */
    public function toggle(Food $food)
    {
        $food->update(['is_available' => !$food->is_available]);

        return back();
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in(Food::CATEGORIES)],
            'price' => ['required', 'integer', 'min:1', 'max:100000'],
            'description' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_available' => ['boolean'],
        ];
    }
}
