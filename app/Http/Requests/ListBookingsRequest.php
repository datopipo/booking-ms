<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListBookingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'uid' => 'required_without:room_id|string|max:255',
            'room_id' => 'required_without:uid|integer|min:1',
        ];
    }
}
