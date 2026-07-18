<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Support\RolePermissions;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request, TenantContext $context): View
    {
        $this->authorizeManagement($request);

        return view('school.students.index', [
            'school' => $context->tenant(),
            'students' => Student::query()->with(['schoolClass.academicYear', 'guardians'])
                ->when($request->filled('search'), fn ($query) => $query->where(fn ($nested) => $nested->where('name', 'like', '%'.$request->string('search').'%')->orWhere('admission_number', 'like', '%'.$request->string('search').'%')))
                ->latest()->paginate(20)->withQueryString(),
            'years' => AcademicYear::query()->orderByDesc('starts_on')->get(),
            'classes' => SchoolClass::query()->with('academicYear')->where('is_active', true)->orderBy('name')->get(),
            'guardians' => User::query()->where('role', 'parent')->where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function storeYear(Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:30', Rule::unique('academic_years')->where('tenant_id', $context->id())],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'is_current' => ['nullable', 'boolean'],
        ]);
        if ($request->boolean('is_current')) {
            AcademicYear::query()->update(['is_current' => false]);
        }
        AcademicYear::create([...$validated, 'is_current' => $request->boolean('is_current')]);

        return back()->with('success', 'Academic year created.');
    }

    public function storeClass(Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $request->validate([
            'academic_year_id' => ['required', Rule::exists('academic_years', 'id')->where('tenant_id', $context->id())],
            'name' => ['required', 'string', 'max:60'],
            'section' => ['nullable', 'string', 'max:30'],
        ]);
        SchoolClass::create($validated);

        return back()->with('success', 'Class created.');
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $request->validate([
            'admission_number' => ['required', 'string', 'max:80', Rule::unique('students')->where('tenant_id', $context->id())],
            'name' => ['required', 'string', 'max:150'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'school_class_id' => ['nullable', Rule::exists('school_classes', 'id')->where('tenant_id', $context->id())],
        ]);
        Student::create($validated);

        return back()->with('success', 'Student created.');
    }

    public function linkGuardian(Request $request, TenantContext $context, string $school, int $student): RedirectResponse
    {
        $this->authorizeManagement($request);
        $record = Student::query()->findOrFail($student);
        $validated = $request->validate([
            'guardian_id' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query->where('tenant_id', $context->id())->where('role', 'parent')->where('status', 'active'))],
            'relationship' => ['required', Rule::in(['mother', 'father', 'guardian', 'other'])],
            'is_primary' => ['nullable', 'boolean'],
        ]);
        $record->guardians()->syncWithoutDetaching([
            $validated['guardian_id'] => [
                'tenant_id' => $context->id(),
                'relationship' => $validated['relationship'],
                'is_primary' => $request->boolean('is_primary'),
                'can_submit_tickets' => true,
            ],
        ]);

        return back()->with('success', 'Guardian linked to student.');
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless(RolePermissions::allows($request->user()->role, 'users.manage'), 403);
    }
}
