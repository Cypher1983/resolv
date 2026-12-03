<?php

namespace App\Services\ConsulteazeImport;

use App\Models\TicketAttachment;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Copies the source's uploaded files (tickets/{reference}/ and reply_tickets/{ticket id}/)
 * and the screenshots pasted inline into descriptions and replies into our attachment storage.
 */
class AttachmentImporter implements ImportStep
{
    /** Matches what our own upload forms accept; the source also holds uploaded web shells. */
    private const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'jpg', 'jpeg', 'png', 'webp'];

    private const IMAGE_EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp', 'image/bmp' => 'bmp'];

    private int $count = 0;

    public function run(ImportContext $context): int
    {
        if ($context->filesPath === '') {
            $context->warn('No --files path given: uploaded files were skipped, inline images were kept.');
        }

        foreach ($context->source->table('tickets')->orderBy('id')->get() as $source) {
            $ticketId = $context->tickets[$source->id];
            $owner = ['ticket_id' => $ticketId, 'ticket_reply_id' => null, 'uploaded_by' => $context->ticketRequesters[$source->id]['user_id']];

            $this->copyUploads($context, "tickets/{$source->ticket_id}", $source->attachments, $owner, $source->created_at);
            $this->storeInlineImages($context, $source->description, $owner, $source->created_at);
        }

        foreach ($context->source->table('conversions')->orderBy('id')->get() as $source) {
            $reply = $context->replies[$source->id] ?? null;

            if (! $reply) {
                continue;
            }

            $owner = ['ticket_id' => $context->tickets[$source->ticket_id], 'ticket_reply_id' => $reply['id'], 'uploaded_by' => $reply['user_id']];

            $this->copyUploads($context, "reply_tickets/{$source->ticket_id}", $source->attachments, $owner, $source->created_at);
            $this->storeInlineImages($context, $source->description, $owner, $source->created_at);
        }

        return $this->count;
    }

    private function copyUploads(ImportContext $context, string $folder, ?string $names, array $owner, ?string $createdAt): void
    {
        if ($context->filesPath === '') {
            return;
        }

        foreach (json_decode((string) $names, true) ?: [] as $name) {
            $file = "{$context->filesPath}/{$folder}/{$name}";

            if (! in_array(Str::lower(pathinfo($name, PATHINFO_EXTENSION)), self::ALLOWED_EXTENSIONS, true)) {
                $context->warn("Attachment type not allowed, skipped: {$folder}/{$name}");

                continue;
            }

            if (! is_file($file)) {
                $context->warn("Attachment not found, skipped: {$folder}/{$name}");

                continue;
            }

            $this->store($context, file_get_contents($file), $name, $owner, $createdAt);
        }
    }

    private function storeInlineImages(ImportContext $context, ?string $html, array $owner, ?string $createdAt): void
    {
        preg_match_all('/<img\b[^>]*\bsrc=["\']data:(image\/[a-z0-9.+-]+);base64,([^"\']+)["\']/i', (string) $html, $matches, PREG_SET_ORDER);

        foreach ($matches as $index => [, $mime, $data]) {
            $bytes = base64_decode($data, true);

            if ($bytes === false) {
                continue;
            }

            $extension = self::IMAGE_EXTENSIONS[Str::lower($mime)] ?? 'png';
            $this->store($context, $bytes, 'inline-image-'.($index + 1).".{$extension}", $owner, $createdAt);
        }
    }

    private function store(ImportContext $context, string $bytes, string $name, array $owner, ?string $createdAt): void
    {
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $path = "ticket-attachments/{$owner['ticket_id']}/".Str::random(40).($extension ? ".{$extension}" : '');

        Storage::disk('local')->put($path, $bytes);

        $attachment = new TicketAttachment;
        $attachment->timestamps = false;
        $attachment->forceFill($owner + [
            'original_name' => Str::limit($name, 250),
            'path' => $path,
            'mime_type' => (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: null,
            'size' => strlen($bytes),
            'created_at' => $createdAt ?? $context->now,
            'updated_at' => $createdAt ?? $context->now,
        ])->save();

        $this->count++;
    }
}
