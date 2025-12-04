<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'city' => 'nullable|string|max:255',
            'role' => 'required|in:TRAVAILLEUR,CLIENT,ADMIN',
            'main_skill' => 'nullable|string|max:255',
            'quality_score' => 'nullable|numeric',
            'quality_feedback' => 'nullable|string',
            'banned' => 'nullable|boolean',
            'ban_reason' => 'nullable|string',
            'verification_status' => 'nullable|in:not_requested,pending,rejected,approved',
            'phone' => 'nullable|string|max:20',
            'bio' => 'nullable|string|max:1000',
        ];
    }
} 