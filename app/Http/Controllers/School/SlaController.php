<?php

namespace App\Http\Controllers\School;

use App\Domain\Tickets\Enums\TicketPriority;
use App\Http\Controllers\Controller;
use App\Models\BusinessHour;
use App\Models\Category;
use App\Models\SchoolHoliday;
use App\Models\SlaPolicy;
use App\Support\RolePermissions;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SlaController extends Controller
{
    public function index(Request $request, TenantContext $context): View
    {
        $this->authorizeManagement($request);

        return view('school.sla.index', [
            'school' => $context->tenant(),
            'policies' => SlaPolicy::query()->with('category')->orderBy('priority')->get(),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'priorities' => TicketPriority::cases(),
            'hours' => BusinessHour::query()->orderBy('weekday')->get()->keyBy('weekday'),
            'holidays' => SchoolHoliday::query()->orderBy('holiday_date')->get(),
        ]);
    }

    public function policy(Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $request->validate([
            'category_id' => ['required', Rule::exists('categories', 'id')->where('tenant_id', $context->id())],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'resolution_minutes' => ['required', 'integer', 'min:15', 'max:525600'],
        ]);
        SlaPolicy::query()->updateOrCreate(
            ['category_id' => $validated['category_id'], 'priority' => $validated['priority']],
            ['resolution_minutes' => $validated['resolution_minutes'], 'is_active' => true],
        );

        return back()->with('success', 'SLA policy saved.');
    }

    public function hours(Request $request): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $request->validate([
            'weekday' => ['required', 'integer', 'between:1,7'],
            'opens_at' => ['nullable', 'date_format:H:i'],
            'closes_at' => ['nullable', 'date_format:H:i', 'after:opens_at'],
            'is_closed' => ['nullable', 'boolean'],
        ]);
        BusinessHour::query()->updateOrCreate(['weekday' => $validated['weekday']], [
            'opens_at' => $request->boolean('is_closed') ? null : ($validated['opens_at'] ?? '09:00'),
            'closes_at' => $request->boolean('is_closed') ? null : ($validated['closes_at'] ?? '17:00'),
            'is_closed' => $request->boolean('is_closed'),
        ]);

        return back()->with('success', 'Business hours saved.');
    }

    public function holiday(Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $request->validate([
            'holiday_date' => ['required', 'date', Rule::unique('school_holidays')->where('tenant_id', $context->id())],
            'name' => ['required', 'string', 'max:120'],
        ]);
        SchoolHoliday::create($validated);

        return back()->with('success', 'Holiday added.');
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless(RolePermissions::allows($request->user()->role, 'settings.manage'), 403);
    }
}
