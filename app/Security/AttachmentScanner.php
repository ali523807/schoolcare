<?php

namespace App\Security;

use App\Models\TicketAttachment;
use Illuminate\Support\Facades\Storage;

class AttachmentScanner
{
    public function scan(TicketAttachment $attachment): void
    {
        $stream = Storage::disk($attachment->disk)->readStream($attachment->path);
        if ($stream === false) {
            $this->finish($attachment, 'failed', 'Stored file could not be read.');

            return;
        }
        $sample = fread($stream, 1048576) ?: '';
        fclose($stream);

        if (str_contains($sample, 'EICAR-STANDARD-ANTIVIRUS-TEST-FILE') || str_starts_with($sample, 'MZ')) {
            Storage::disk($attachment->disk)->delete($attachment->path);
            $this->finish($attachment, 'rejected', 'File failed the quarantine safety scan.');

            return;
        }

        $this->finish($attachment, 'clean', 'Basic signature and executable-header scan passed.');
    }

    private function finish(TicketAttachment $attachment, string $status, string $message): void
    {
        $attachment->update(['scan_status' => $status, 'scanned_at' => now(), 'scan_message' => $message]);
    }
}
