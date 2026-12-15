<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DirectoryController extends Controller
{
    public function categories()
    {
        return view('admin.categories', ['categories' => Category::withCount('events', 'children')->orderBy('name')->get()]);
    }

    public function saveCategory(Request $request, ?Category $category = null)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80', Rule::unique('categories')->ignore($category?->id)], 'parent_id' => 'nullable|integer|exists:categories,id']);
        DB::transaction(function () use ($category, $data) {
            $parents = Category::lockForUpdate()->pluck('parent_id', 'id');
            $seen = $category ? [$category->id] : [];
            for ($id = $data['parent_id'] ?? null; $id; $id = $parents[$id] ?? null) {
                if (in_array($id, $seen)) {
                    throw ValidationException::withMessages(['parent_id' => 'Категория не может быть вложена в себя.']);
                }
                $seen[] = $id;
            }
            $category ??= new Category;
            $category->fill($data)->save();
            Event::withTrashed()->where('category_id', $category->id)->update(['category' => $category->name]);
        });

        return back()->with('status', 'Категория сохранена.');
    }

    public function deleteCategory(Category $category)
    {
        if ($category->events()->withTrashed()->exists() || $category->children()->exists()) {
            return back()->withErrors(['category' => 'Категория используется в событиях или содержит подкатегории.']);
        }
        $category->delete();

        return back()->with('status', 'Категория удалена.');
    }

    public function venues()
    {
        return view('admin.venues', ['venues' => Venue::with('seatingCharts')->withCount('events')->orderBy('name')->paginate(20)]);
    }

    public function saveVenue(Request $request, ?Venue $venue = null)
    {
        $data = $request->validate(['name' => 'required|string|max:160', 'address' => 'required|string|max:255', 'city' => 'nullable|string|max:100', 'latitude' => 'nullable|numeric|between:-90,90', 'longitude' => 'nullable|numeric|between:-180,180']);
        ($venue ?? new Venue)->fill($data)->save();

        return back()->with('status', 'Площадка сохранена.');
    }

    public function deleteVenue(Venue $venue)
    {
        if ($venue->events()->withTrashed()->exists() || $venue->seatingCharts()->exists()) {
            return back()->withErrors(['venue' => 'Площадка связана с событиями или схемами.']);
        }
        $venue->delete();

        return back()->with('status', 'Площадка удалена.');
    }

    public function users(Request $request)
    {
        $q = $request->string('q')->trim()->value();

        return view('admin.users', ['users' => User::withCount('ticketOrders', 'organizedEvents')->when($q, fn ($b) => $b->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%"))->latest('id')->paginate(25)->withQueryString(), 'roles' => UserRole::options()]);
    }

    public function role(Request $request, User $user)
    {
        $data = $request->validate(['role' => ['required', Rule::enum(UserRole::class)]]);
        if ($user->is($request->user())) {
            return back()->withErrors(['role' => 'Нельзя изменить собственную роль.']);
        }
        $user->update($data);

        return back()->with('status','Роль обновлена.');
    }
}
