<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesEngagement;
use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Evidence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EvidenceController extends Controller
{
    use ResolvesEngagement;

    private const ALLOWED_MIMES = [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/csv',
        'text/plain',
        'image/png',
        'image/jpeg',
    ];

    public function index(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);

        $items = Evidence::query()
            ->with(['document.versions'])
            ->where('engagement_id', $eng->id)
            ->latest()
            ->paginate(50);

        return response()->json(['data' => $items]);
    }

    public function store(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string'],
            'category' => ['nullable', 'string', 'max:120'],
            'source' => ['nullable', 'string', 'max:255'],
            'collection_method' => ['nullable', 'string', 'max:120'],
            'confidentiality_level' => ['nullable', 'string', 'max:50'],
            'file' => ['required', 'file', 'max:20480'],
        ]);

        $file = $request->file('file');
        $mime = $file->getMimeType();
        abort_unless(in_array($mime, self::ALLOWED_MIMES, true), 422, 'File type not allowed.');

        $disk = $this->evidenceDisk();
        $path = $file->store("evidence/{$eng->client_id}/{$eng->id}", $disk);
        $hash = hash_file('sha256', $file->getRealPath());

        $document = Document::query()->create([
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'reference' => 'DOC-'.Str::upper(Str::random(6)),
            'name' => $file->getClientOriginalName(),
            'description' => $data['summary'] ?? null,
            'category' => $data['category'] ?? 'evidence',
            'source' => $data['source'] ?? null,
            'collection_method' => $data['collection_method'] ?? 'upload',
            'collection_date' => now()->toDateString(),
            'uploaded_by' => $request->user()->id,
            'confidentiality_level' => $data['confidentiality_level'] ?? 'confidential',
            'review_status' => 'pending',
        ]);

        DocumentVersion::query()->create([
            'document_id' => $document->id,
            'version_number' => 1,
            'disk' => $disk,
            'path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $mime,
            'size_bytes' => $file->getSize(),
            'file_hash' => $hash,
            'uploaded_by' => $request->user()->id,
        ]);

        $evidence = Evidence::query()->create([
            'document_id' => $document->id,
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'title' => $data['title'],
            'summary' => $data['summary'] ?? null,
            'status' => 'collected',
        ]);

        return response()->json(['data' => $evidence->load('document.versions')], 201);
    }

    public function download(Request $request, string $engagement, string $evidence): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $item = Evidence::query()->with('document.versions')->where('engagement_id', $eng->id)->findOrFail($evidence);
        $version = $item->document?->versions?->sortByDesc('version_number')->first();
        abort_unless($version, 404);

        $disk = Storage::disk($version->disk);
        if ($version->disk === 's3') {
            $url = $this->publicSignedUrl($disk->temporaryUrl($version->path, now()->addMinutes(10)));
        } else {
            $url = url('/api/v1/engagements/'.$eng->id.'/evidence/'.$item->id.'/file');
        }

        return response()->json([
            'data' => [
                'url' => $url,
                'expires_in_seconds' => 600,
                'filename' => $version->original_filename,
                'file_hash' => $version->file_hash,
                'disk' => $version->disk,
            ],
        ]);
    }

    public function stream(Request $request, string $engagement, string $evidence)
    {
        $eng = $this->engagement($request, $engagement);
        $item = Evidence::query()->with('document.versions')->where('engagement_id', $eng->id)->findOrFail($evidence);
        $version = $item->document?->versions?->sortByDesc('version_number')->firstOrFail();

        return Storage::disk($version->disk)->download($version->path, $version->original_filename);
    }

    private function evidenceDisk(): string
    {
        $disk = (string) config('filesystems.evidence_disk', 'local');

        if ($disk === 's3') {
            $key = config('filesystems.disks.s3.key');
            $bucket = config('filesystems.disks.s3.bucket');
            if (! $key || ! $bucket) {
                return 'local';
            }
        }

        return $disk;
    }

    private function publicSignedUrl(string $url): string
    {
        $public = rtrim((string) env('AWS_PUBLIC_URL', env('AWS_URL', '')), '/');
        $internal = rtrim((string) env('AWS_ENDPOINT', ''), '/');

        if ($public === '' || $internal === '' || $public === $internal) {
            return $url;
        }

        return str_replace($internal, $public, $url);
    }
}
