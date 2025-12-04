<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'media_url' => 'sometimes|required|string|max:255',
            'tags' => 'nullable|array',
            'detected_skill' => 'nullable|string|max:255',
            'user_id' => 'sometimes|required|exists:users,id',
            'project_quality_score' => 'nullable|numeric',
        ];
    }
} 