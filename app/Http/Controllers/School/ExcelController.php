<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Ticket;
use App\Models\User;
use App\Support\RolePermissions;
use App\Tenancy\TenantContext;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExcelController extends Controller
{
    private const STUDENT_HEADERS = ['admission_number', 'student_name', 'date_of_birth', 'academic_year', 'class', 'section', 'guardian_email', 'relationship', 'is_primary'];

    public function studentTemplate(Request $request): BinaryFileResponse
    {
        $this->authorizeManagement($request);
        $book = $this->workbook('Student Import Template', self::STUDENT_HEADERS);
        $sheet = $book->getActiveSheet();
        $sheet->fromArray(['GF-1001', 'Aarav Sharma', '2015-08-14', '2026-27', 'Grade 5', 'A', 'parent@example.com', 'mother', 'yes'], null, 'A2');
        $sheet->getStyle('C2')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $notes = $book->createSheet()->setTitle('Instructions');
        $notes->fromArray([
            ['SchoolCare Student Import Instructions'],
            ['Required', 'admission_number, student_name, academic_year and class'],
            ['Existing data', 'Academic year, class/section and guardian email must already exist in SchoolCare.'],
            ['Relationship', 'mother, father, guardian or other'],
            ['Primary guardian', 'Use yes or no'],
            ['Safety', 'The entire import is rejected if any row is invalid.'],
        ]);
        $this->styleInstructions($notes);

        return $this->download($book, 'schoolcare-student-import-template.xlsx');
    }

    public function importStudents(Request $request, TenantContext $context)
    {
        $this->authorizeManagement($request);
        $validated = $request->validate(['workbook' => ['required', 'file', 'max:5120', 'mimes:xlsx,xls']]);
        $reader = IOFactory::createReaderForFile($validated['workbook']->getRealPath());
        $reader->setReadDataOnly(true);
        $rows = $reader->load($validated['workbook']->getRealPath())->getActiveSheet()->toArray(null, true, true, false);
        $headers = array_map(fn ($value) => strtolower(trim((string) $value)), array_shift($rows) ?? []);
        if (array_slice($headers, 0, count(self::STUDENT_HEADERS)) !== self::STUDENT_HEADERS) {
            throw ValidationException::withMessages(['workbook' => 'The workbook columns do not match the SchoolCare student template.']);
        }
        if (count($rows) > 1000) {
            throw ValidationException::withMessages(['workbook' => 'A maximum of 1,000 student rows can be imported at once.']);
        }

        $prepared = [];
        $errors = [];
        foreach ($rows as $index => $row) {
            if (collect($row)->filter(fn ($value) => $value !== null && $value !== '')->isEmpty()) {
                continue;
            }
            $data = array_combine(self::STUDENT_HEADERS, array_pad(array_slice($row, 0, count(self::STUDENT_HEADERS)), count(self::STUDENT_HEADERS), null));
            $line = $index + 2;
            $class = SchoolClass::query()->where('name', trim((string) $data['class']))
                ->where(fn ($query) => blank($data['section']) ? $query->whereNull('section') : $query->where('section', trim((string) $data['section'])))
                ->whereHas('academicYear', fn ($query) => $query->where('name', trim((string) $data['academic_year'])))->first();
            $guardian = blank($data['guardian_email']) ? null : User::query()->where('role', 'parent')->where('email', strtolower(trim((string) $data['guardian_email'])))->first();
            $relationship = strtolower(trim((string) ($data['relationship'] ?: 'guardian')));
            $dateOfBirth = blank($data['date_of_birth']) ? null : (is_numeric($data['date_of_birth']) ? ExcelDate::excelToDateTimeObject((float) $data['date_of_birth'])->format('Y-m-d') : trim((string) $data['date_of_birth']));
            if (blank($data['admission_number']) || blank($data['student_name'])) {
                $errors[] = "Row {$line}: admission number and student name are required.";
            }
            $parsedDate = $dateOfBirth ? DateTimeImmutable::createFromFormat('!Y-m-d', $dateOfBirth) : null;
            if ($dateOfBirth && (! $parsedDate || $parsedDate->format('Y-m-d') !== $dateOfBirth)) {
                $errors[] = "Row {$line}: date of birth must be a valid Excel date or YYYY-MM-DD.";
            }
            if (! $class) {
                $errors[] = "Row {$line}: academic year, class or section was not found.";
            }
            if (filled($data['guardian_email']) && ! $guardian) {
                $errors[] = "Row {$line}: guardian email is not an active parent account.";
            }
            if (! in_array($relationship, ['mother', 'father', 'guardian', 'other'], true)) {
                $errors[] = "Row {$line}: invalid guardian relationship.";
            }
            $prepared[] = compact('data', 'class', 'guardian', 'relationship', 'dateOfBirth');
        }
        if ($errors) {
            throw ValidationException::withMessages(['workbook' => array_slice($errors, 0, 20)]);
        }

        DB::transaction(function () use ($prepared, $context): void {
            foreach ($prepared as $item) {
                $data = $item['data'];
                $student = Student::query()->updateOrCreate(['admission_number' => trim((string) $data['admission_number'])], [
                    'name' => trim((string) $data['student_name']),
                    'date_of_birth' => $item['dateOfBirth'],
                    'school_class_id' => $item['class']->id,
                    'status' => 'active',
                ]);
                if ($item['guardian']) {
                    $student->guardians()->syncWithoutDetaching([$item['guardian']->id => [
                        'tenant_id' => $context->id(),
                        'relationship' => $item['relationship'],
                        'is_primary' => in_array(strtolower(trim((string) $data['is_primary'])), ['yes', '1', 'true'], true),
                        'can_submit_tickets' => true,
                    ]]);
                }
            }
        });
        $this->log($request, 'students.excel_imported', ['rows' => count($prepared)]);

        return back()->with('success', count($prepared).' student rows imported successfully.');
    }

    public function exportStudents(Request $request): BinaryFileResponse
    {
        $this->authorizeManagement($request);
        $book = $this->workbook('Students', ['Admission Number', 'Student Name', 'Date of Birth', 'Academic Year', 'Class', 'Section', 'Status', 'Guardians']);
        $rows = Student::query()->with(['schoolClass.academicYear', 'guardians'])->orderBy('name')->get()->map(fn (Student $student) => [
            $student->admission_number, $student->name, $student->date_of_birth?->format('Y-m-d'), $student->schoolClass?->academicYear?->name,
            $student->schoolClass?->name, $student->schoolClass?->section, $student->status,
            $student->guardians->map(fn ($guardian) => $guardian->name.' <'.$guardian->email.'> ('.$guardian->pivot->relationship.')')->join('; '),
        ])->all();
        $this->writeRows($book, $rows);
        $this->log($request, 'students.excel_exported', ['rows' => count($rows)]);

        return $this->download($book, 'schoolcare-students-'.now()->format('Y-m-d').'.xlsx');
    }

    public function exportTickets(Request $request): BinaryFileResponse
    {
        abort_unless(RolePermissions::allows($request->user()->role, 'reports.view'), 403);
        $book = $this->workbook('Tickets', ['Ticket Number', 'Created At', 'Type', 'Category', 'Priority', 'Status', 'Requester', 'Student', 'Assignee', 'Due At', 'Resolved At', 'Confidential']);
        $rows = Ticket::query()->visibleTo($request->user())->with(['category', 'requester', 'student', 'assignee'])->latest()->get()->map(fn (Ticket $ticket) => [
            $ticket->ticket_number, $ticket->created_at->format('Y-m-d H:i'), $ticket->type->value, $ticket->category->name,
            $ticket->priority->value, $ticket->status->value, $ticket->requester->name, $ticket->student?->name,
            $ticket->assignee?->name, $ticket->due_at?->format('Y-m-d H:i'), $ticket->resolved_at?->format('Y-m-d H:i'), $ticket->is_confidential ? 'Yes' : 'No',
        ])->all();
        $this->writeRows($book, $rows);
        $this->log($request, 'tickets.excel_exported', ['rows' => count($rows)]);

        return $this->download($book, 'schoolcare-tickets-'.now()->format('Y-m-d').'.xlsx');
    }

    private function workbook(string $title, array $headers): Spreadsheet
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle(mb_substr($title, 0, 31));
        $sheet->fromArray($headers, null, 'A1');
        $last = $sheet->getHighestColumn();
        $sheet->getStyle("A1:{$last}1")->applyFromArray(['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']], 'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);
        $sheet->freezePane('A2')->setAutoFilter("A1:{$last}1")->setShowGridlines(false);
        foreach (range('A', $last) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return $book;
    }

    private function writeRows(Spreadsheet $book, array $rows): void
    {
        if ($rows) {
            $book->getActiveSheet()->fromArray($rows, null, 'A2');
        }
    }

    private function styleInstructions($sheet): void
    {
        $sheet->getStyle('A1:B1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('4F46E5');
        $sheet->getColumnDimension('A')->setWidth(24);
        $sheet->getColumnDimension('B')->setWidth(90);
        $sheet->setShowGridlines(false);
    }

    private function download(Spreadsheet $book, string $filename): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'schoolcare-xlsx-');
        (new Xlsx($book))->save($path);
        $book->disconnectWorksheets();

        return response()->download($path, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend(true);
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless(RolePermissions::allows($request->user()->role, 'users.manage'), 403);
    }

    private function log(Request $request, string $action, array $metadata): void
    {
        ActivityLog::create(['actor_id' => $request->user()->id, 'action' => $action, 'metadata' => $metadata, 'ip_address' => $request->ip()]);
    }
}
