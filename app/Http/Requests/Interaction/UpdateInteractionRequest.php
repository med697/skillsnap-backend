<?php

namespace App\Http\Requests\Interaction;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInteractionRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'client_id' => 'sometimes|required|exists:users,id',
            'worker_id' => 'sometimes|required|exists:users,id',
            'type' => 'sometimes|required|in:view,favorite,contact',
        ];
    }
} 