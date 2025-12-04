<?php

namespace App\Http\Requests\AiMetadata;

use Illuminate\Foundation\Http\FormRequest;

class StoreAiMetadataRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'project_id' => 'required|exists:projects,id',
            'tags_detected' => 'nullable|array',
            'skill_detected' => 'nullable|string|max:255',
            'feedback' => 'nullable|string',
            'thumbnail_url' => 'nullable|string|max:255',
        ];
    }
} 