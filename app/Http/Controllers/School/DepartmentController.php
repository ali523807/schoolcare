<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Department;
use App\Support\RolePermissions;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function index(Request $request, TenantContext $context): View
    {
        abort_unless(RolePermissions::allows($request->user()->role, 'users.manage'), 403);

        return view('school.departments.index', ['school' => $context->tenant(), 'departments' => Department::withCount('users')->orderBy('name')->get(), 'categories' => Category::with('department')->orderBy('name')->get()]);
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        abort_unless(RolePermissions::allows($request->user()->role, 'users.manage'), 403);
        $validated = $request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('departments')->where('tenant_id', $context->id())]]);
        Department::create(['name' => $validated['name'], 'slug' => Str::slug($validated['name'])]);

        return back()->with('success', 'Department created.');
    }

    public function routing(Request $request, TenantContext $context): RedirectResponse
    {
        abort_unless(RolePermissions::allows($request->user()->role, 'users.manage'), 403);
        $validated = $request->validate(['category_id' => ['required', Rule::exists('categories', 'id')->where('tenant_id', $context->id())], 'department_id' => ['nullable', Rule::exists('departments', 'id')->where('tenant_id', $context->id())]]);
        Category::query()->findOrFail($validated['category_id'])->update(['department_id' => $validated['department_id'] ?? null]);

        return back()->with('success', 'Category routing updated.');
    }
}
