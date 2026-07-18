<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ExcelImportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_principal_can_download_student_template_and_export(): void
    {
        [$tenant, $principal] = $this->records();
        $this->withSession([Auth::guard()->getName() => $principal->id]);

        $this->get(route('school.excel.students.template', $tenant->slug))->assertOk()->assertDownload('schoolcare-student-import-template.xlsx');
        $this->get(route('school.excel.students.export', $tenant->slug))->assertOk();
    }

    public function test_valid_workbook_imports_student_and_guardian_relationship_atomically(): void
    {
        [$tenant, $principal, $parent] = $this->records();
        $this->withSession([Auth::guard()->getName() => $principal->id]);
        $file = $this->workbook([
            ['admission_number', 'student_name', 'date_of_birth', 'academic_year', 'class', 'section', 'guardian_email', 'relationship', 'is_primary'],
            ['GF-1001', 'Aarav Sharma', '2015-08-14', '2026-27', 'Grade 5', 'A', $parent->email, 'mother', 'yes'],
        ]);

        $this->post(route('school.excel.students.import', $tenant->slug), ['workbook' => $file])->assertRedirect();
        $this->assertDatabaseHas('students', ['tenant_id' => $tenant->id, 'admission_number' => 'GF-1001', 'name' => 'Aarav Sharma']);
        $this->assertDatabaseHas('guardian_student', ['tenant_id' => $tenant->id, 'guardian_id' => $parent->id, 'relationship' => 'mother', 'is_primary' => true]);
        $this->assertDatabaseHas('activity_logs', ['tenant_id' => $tenant->id, 'action' => 'students.excel_imported']);
    }

    public function test_invalid_row_rejects_the_entire_import(): void
    {
        [$tenant, $principal] = $this->records();
        $this->withSession([Auth::guard()->getName() => $principal->id]);
        $file = $this->workbook([
            ['admission_number', 'student_name', 'date_of_birth', 'academic_year', 'class', 'section', 'guardian_email', 'relationship', 'is_primary'],
            ['GF-1001', 'Valid Student', '', '2026-27', 'Grade 5', 'A', '', 'guardian', 'no'],
            ['GF-1002', 'Invalid Student', '', '2026-27', 'Missing Grade', 'A', '', 'guardian', 'no'],
        ]);

        $this->post(route('school.excel.students.import', $tenant->slug), ['workbook' => $file])->assertSessionHasErrors('workbook');
        $this->assertDatabaseCount('students', 0);
    }

    private function records(): array
    {
        $tenant = Tenant::create(['name' => 'Greenfield', 'slug' => 'greenfield']);

        return app(TenantContext::class)->run($tenant, function () use ($tenant): array {
            $principal = User::factory()->create(['role' => 'principal']);
            $parent = User::factory()->create(['role' => 'parent']);
            $year = AcademicYear::create(['name' => '2026-27', 'starts_on' => '2026-04-01', 'ends_on' => '2027-03-31', 'is_current' => true]);
            SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Grade 5', 'section' => 'A']);

            return [$tenant, $principal, $parent];
        });
    }

    private function workbook(array $rows): UploadedFile
    {
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray($rows);
        $path = tempnam(sys_get_temp_dir(), 'schoolcare-test-').'.xlsx';
        (new Xlsx($book))->save($path);
        $book->disconnectWorksheets();

        return new UploadedFile($path, 'students.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
