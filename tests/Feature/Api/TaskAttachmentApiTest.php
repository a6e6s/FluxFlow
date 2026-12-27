<?php

declare(strict_types=1);

use App\Models\Attachment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withToken;

function attachmentApiSetup(): array
{
    Storage::fake('public');
    $user = User::factory()->create();
    withToken($user->generateApiKey());
    $project = Project::factory()->for($user)->create();
    $task = Task::factory()->for($project)->create();

    return [$user, $project, $task];
}

test('a user can upload list download and delete task attachments through the api', function (): void {
    [, $project, $task] = attachmentApiSetup();

    $response = postJson(route('api.v1.projects.tasks.attachments.store', [$project, $task], false), [
        'file' => UploadedFile::fake()->image('photo.webp', 100, 80),
    ])->assertCreated()
        ->assertJsonPath('data.file_name', 'photo.webp')
        ->assertJsonPath('data.task_id', $task->id)
        ->assertJsonPath('data.is_image', true);

    $attachmentId = $response->json('data.id');
    $attachment = Attachment::findOrFail($attachmentId);
    Storage::disk('public')->assertExists($attachment->file_path);
    expect($attachment->file_path)->toStartWith('attachments/'.$project->id.'/');

    getJson(route('api.v1.projects.tasks.attachments.index', [$project, $task], false))
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $attachmentId);

    $this->get(route('api.v1.projects.tasks.attachments.download', [$project, $task, $attachmentId], false))
        ->assertOk()->assertDownload('photo.webp');

    deleteJson(route('api.v1.projects.tasks.attachments.destroy', [$project, $task, $attachmentId], false))
        ->assertNoContent();
    Storage::disk('public')->assertMissing($attachment->file_path);
    expect(Attachment::find($attachmentId))->toBeNull();
});

test('attachment upload validates file presence and size', function (): void {
    [, $project, $task] = attachmentApiSetup();
    $url = route('api.v1.projects.tasks.attachments.store', [$project, $task], false);

    postJson($url, [])->assertUnprocessable()->assertJsonValidationErrors(['file']);
    postJson($url, ['file' => UploadedFile::fake()->create('big.bin', 10241)])
        ->assertUnprocessable()->assertJsonValidationErrors(['file']);
});

test('attachments are scoped to the owning user project and task', function (): void {
    [, $project, $task] = attachmentApiSetup();
    $otherProject = Project::factory()->create();
    $otherTask = Task::factory()->for($otherProject)->create();
    $foreign = $otherTask->attachments()->create([
        'file_path' => 'attachments/'.$otherProject->id.'/foreign.txt',
        'file_name' => 'foreign.txt',
        'file_size' => 3,
    ]);
    Storage::disk('public')->put($foreign->file_path, 'abc');

    getJson(route('api.v1.projects.tasks.attachments.index', [$otherProject, $otherTask], false))->assertNotFound();
    deleteJson(route('api.v1.projects.tasks.attachments.destroy', [$project, $task, $foreign->id], false))
        ->assertNotFound()->assertJsonPath('message', 'Attachment not found.');
    Storage::disk('public')->assertExists($foreign->file_path);
});

test('attachment endpoints require an api key', function (): void {
    $project = Project::factory()->create();
    $task = Task::factory()->for($project)->create();

    getJson(route('api.v1.projects.tasks.attachments.index', [$project, $task], false))->assertUnauthorized();
});
