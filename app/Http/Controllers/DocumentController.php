<?php

namespace App\Http\Controllers;

use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\OrganizationalRegistrationDocument;
use App\Models\Tawi;
use App\Services\DocumentService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(private readonly DocumentService $documents)
    {
    }

    public function store(Request $request, string $unitType, int $unitId): RedirectResponse
    {
        $unit = $this->resolveUnit($unitType, $unitId);
        $this->authorize('uploadDocument', $unit);

        $data = $request->validate([
            'document' => ['required', 'file', 'mimes:'.config('kmt.document_mimes'), 'max:'.config('kmt.document_max_kb')],
            'document_type' => ['required', Rule::in(array_keys(config('kmt.document_types')))],
            'title' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [], ['document' => 'hati', 'document_type' => 'aina ya hati']);

        $this->documents->store($unit, $request->file('document'), $data, $request->user());

        return back()->with('success', 'Hati imepakiwa.');
    }

    public function view(OrganizationalRegistrationDocument $document): BinaryFileResponse
    {
        $unit = $document->documentable;
        abort_if($unit === null, 404);
        $this->authorize('view', $unit);

        abort_unless(Storage::disk(DocumentService::DISK)->exists($document->file_path), 404, 'Faili halipatikani.');

        return response()->file(Storage::disk(DocumentService::DISK)->path($document->file_path), [
            'Content-Type' => $document->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.addslashes($document->original_name).'"',
        ]);
    }

    public function download(OrganizationalRegistrationDocument $document): StreamedResponse
    {
        $unit = $document->documentable;
        abort_if($unit === null, 404);
        $this->authorize('view', $unit);

        abort_unless(Storage::disk(DocumentService::DISK)->exists($document->file_path), 404, 'Faili halipatikani.');

        return Storage::disk(DocumentService::DISK)->download($document->file_path, $document->original_name);
    }

    public function destroy(Request $request, OrganizationalRegistrationDocument $document): RedirectResponse
    {
        $unit = $document->documentable;
        abort_if($unit === null, 404);
        $this->authorize('removeDocument', $unit);

        $this->documents->remove($document, $request->user());

        return back()->with('success', 'Hati imeondolewa (kumbukumbu yake imehifadhiwa kwenye historia).');
    }

    private function resolveUnit(string $type, int $id): Model
    {
        return match ($type) {
            'diocese' => Diocese::query()->findOrFail($id),
            'jimbo' => Jimbo::query()->findOrFail($id),
            'tawi' => Tawi::query()->with('jimbo')->findOrFail($id),
            default => abort(404),
        };
    }
}
