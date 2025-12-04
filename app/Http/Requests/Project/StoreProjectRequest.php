<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjectRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'media_url' => 'required|string|max:255',
            'tags' => 'nullable|array',
            'detected_skill' => 'nullable|string|max:255',
            'user_id' => 'required|exists:users,id',
            'project_quality_score' => 'nullable|numeric',
        ];
    }
} 