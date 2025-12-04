<?php

namespace App\Http\Requests\AiMetadata;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAiMetadataRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'project_id' => 'sometimes|required|exists:projects,id',
            'tags_detected' => 'nullable|array',
            'skill_detected' => 'nullable|string|max:255',
            'feedback' => 'nullable|string',
            'thumbnail_url' => 'nullable|string|max:255',
        ];
    }
} 