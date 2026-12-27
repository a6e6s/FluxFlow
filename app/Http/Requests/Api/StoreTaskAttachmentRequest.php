<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class StoreTaskAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $this->user() !== null
            && $project instanceof Project
            && $project->user_id === $this->user()->getAuthIdentifier();
    }

    public function rules(): array
    {
        return [
            // Same per-file limit as the web UI (TaskDetails / CreateTaskModal).
            'file' => ['required', 'file', 'max:10240'],
        ];
    }
}
