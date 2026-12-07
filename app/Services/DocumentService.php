<?php

namespace App\Services;

use App\Models\OrganizationalRegistrationDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;

/**
 * Official registration documents are stored on the private "local" disk and
 * are only downloadable through an authorized controller action.
 */
class DocumentService
{
    public const DISK = 'local';

    public function __construct(private readonly OrganizationActivity $activity)
    {
    }

    /** @param array{document_type?: string|null, title?: string|null, description?: string|null} $meta */
    public function store(Model $unit, UploadedFile $file, array $meta, User $user): OrganizationalRegistrationDocument
    {
        $path = $file->store("organizational-documents/{$unit->unitType()}/{$unit->getKey()}", self::DISK);

        /** @var OrganizationalRegistrationDocument $document */
        $document = $unit->documents()->create([
            'document_type' => $meta['document_type'] ?? 'other',
            'title' => ($meta['title'] ?? null) ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'size' => (int) $file->getSize(),
            'description' => $meta['description'] ?? null,
            'uploaded_by' => $user->id,
        ]);

        $this->activity->record($unit, 'document_uploaded',
            "Hati \"{$document->title}\" ({$document->typeLabel()}) imepakiwa kwa {$unit->unitLabel()} {$unit->name}.",
            [], ['document_id' => $document->id, 'title' => $document->title, 'document_type' => $document->document_type]);

        return $document;
    }

    /** Soft-deletes the record; the file itself is retained for historical integrity. */
    public function remove(OrganizationalRegistrationDocument $document, User $user): void
    {
        $unit = $document->documentable;

        $document->forceFill(['deleted_by' => $user->id])->save();
        $document->delete();

        $this->activity->record($unit, 'document_removed',
            "Hati \"{$document->title}\" imeondolewa kwenye {$unit->unitLabel()} {$unit->name}.",
            ['document_id' => $document->id, 'title' => $document->title], []);
    }
}
