<?php

namespace Tests\Feature;

use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Enums\TicketStatus;
use App\Domain\Tickets\Enums\TicketType;
use App\Models\Category;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketAttachmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_participant_can_upload_and_download_a_private_attachment(): void
    {
        Storage::fake('local');
        [$tenant, $requester, $unrelated, $ticket] = $this->records();
        $this->withSession([Auth::guard()->getName() => $requester->id]);

        $this->post(route('school.tickets.attachments.store', [$tenant->slug, $ticket->public_id]), [
            'attachment' => UploadedFile::fake()->create('supporting-document.pdf', 250, 'application/pdf'),
        ])->assertRedirect();

        $attachment = app(TenantContext::class)->run($tenant, fn (): TicketAttachment => TicketAttachment::firstOrFail());
        Storage::disk('local')->assertExists($attachment->path);
        $this->assertStringStartsWith("tenants/{$tenant->id}/tickets/{$ticket->public_id}/", $attachment->path);
        $this->get(route('school.tickets.attachments.download', [$tenant->slug, $attachment->public_id]))
            ->assertOk()
            ->assertDownload('supporting-document.pdf');
    }

    public function test_unrelated_user_cannot_download_a_known_attachment(): void
    {
        Storage::fake('local');
        [$tenant, $requester, $unrelated, $ticket] = $this->records();
        $attachment = $this->attachment($tenant, $requester, $ticket);
        $this->withSession([Auth::guard()->getName() => $unrelated->id]);

        $this->get(route('school.tickets.attachments.download', [$tenant->slug, $attachment->public_id]))
            ->assertForbidden();
    }

    public function test_executable_uploads_are_rejected(): void
    {
        Storage::fake('local');
        [$tenant, $requester, $unrelated, $ticket] = $this->records();
        $this->withSession([Auth::guard()->getName() => $requester->id]);

        $this->post(route('school.tickets.attachments.store', [$tenant->slug, $ticket->public_id]), [
            'attachment' => UploadedFile::fake()->create('malware.exe', 10, 'application/x-msdownload'),
        ])->assertSessionHasErrors('attachment');
        $this->assertDatabaseCount('ticket_attachments', 0);
    }

    public function test_eicar_signature_is_quarantined_and_deleted(): void
    {
        Storage::fake('local');
        [$tenant, $requester, $unrelated, $ticket] = $this->records();
        $this->withSession([Auth::guard()->getName() => $requester->id]);
        $content = "%PDF-1.4\nX5O!P%@AP[4\\PZX54(P^)7CC)7}\$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!\$H+H*";

        $this->post(route('school.tickets.attachments.store', [$tenant->slug, $ticket->public_id]), [
            'attachment' => UploadedFile::fake()->createWithContent('evidence.pdf', $content),
        ])->assertSessionHasErrors('attachment');

        $attachment = app(TenantContext::class)->run($tenant, fn () => TicketAttachment::firstOrFail());
        $this->assertSame('rejected', $attachment->scan_status);
        Storage::disk('local')->assertMissing($attachment->path);
    }

    private function attachment(Tenant $tenant, User $requester, Ticket $ticket): TicketAttachment
    {
        return app(TenantContext::class)->run($tenant, function () use ($tenant, $requester, $ticket): TicketAttachment {
            $path = "tenants/{$tenant->id}/tickets/{$ticket->public_id}/test.pdf";
            Storage::disk('local')->put($path, 'private document');

            return $ticket->attachments()->create([
                'uploaded_by_id' => $requester->id,
                'disk' => 'local',
                'path' => $path,
                'original_name' => 'test.pdf',
                'mime_type' => 'application/pdf',
                'size' => 16,
                'scan_status' => 'clean',
            ]);
        });
    }

    private function records(): array
    {
        $tenant = Tenant::create(['name' => 'Greenfield', 'slug' => 'greenfield']);

        return app(TenantContext::class)->run($tenant, function () use ($tenant): array {
            $requester = User::factory()->create(['role' => 'parent']);
            $unrelated = User::factory()->create(['role' => 'teacher']);
            $category = Category::create(['name' => 'Welfare', 'slug' => 'welfare', 'type' => TicketType::Grievance]);
            $ticket = Ticket::create([
                'type' => TicketType::Grievance,
                'category_id' => $category->id,
                'requester_id' => $requester->id,
                'subject' => 'A documented concern',
                'description' => 'This ticket verifies private attachment storage.',
                'priority' => TicketPriority::High,
                'status' => TicketStatus::New,
            ]);

            return [$tenant, $requester, $unrelated, $ticket];
        });
    }
}
