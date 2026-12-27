<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreTaskAttachmentRequest;
use App\Http\Resources\AttachmentResource;
use App\Models\Attachment;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskAttachmentController extends Controller
{
    public function index(Project $project, Task $task): AnonymousResourceCollection
    {
        return AttachmentResource::collection(
            $task->attachments()->latest()->get()
        );
    }

    public function store(StoreTaskAttachmentRequest $request, Project $project, Task $task): JsonResponse
    {
        $file = $request->file('file');
        $path = $file->store('attachments/'.$project->id, 'public');

        $attachment = $task->attachments()->create([
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
        ]);

        return (new AttachmentResource($attachment))
            ->response()
            ->setStatusCode(201);
    }

    public function download(Project $project, Task $task, Attachment $attachment): StreamedResponse
    {
        abort_unless(Storage::disk('public')->exists($attachment->file_path), 404);

        return Storage::disk('public')->download($attachment->file_path, $attachment->file_name);
    }

    public function destroy(Project $project, Task $task, Attachment $attachment): Response
    {
        Storage::disk('public')->delete($attachment->file_path);
        $attachment->delete();

        return response()->noContent();
    }
}
