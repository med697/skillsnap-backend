<?php

namespace App\Http\Requests\Interaction;

use Illuminate\Foundation\Http\FormRequest;

class StoreInteractionRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'client_id' => 'required|exists:users,id',
            'worker_id' => 'required|exists:users,id',
            'type' => 'required|in:view,favorite,contact',
        ];
    }
} 