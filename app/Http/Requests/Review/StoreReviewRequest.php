<?php

namespace App\Http\Requests\Review;

use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'content' => 'required|string',
            'rating' => 'required|integer|min:1|max:5',
            'client_id' => 'required|exists:users,id',
            'user_id' => 'required|exists:users,id',
        ];
    }
} 