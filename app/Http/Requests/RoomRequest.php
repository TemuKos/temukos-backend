<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class RoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'                   => 'required|string|max:255',
            'type'                   => 'required|in:putra,putri,campur',
            'price_per_month'        => 'required|numeric|min:0',
            'capacity'               => 'required|integer|min:1',
            'size'                   => 'nullable|string|max:50',
            'specific_facilities'    => 'nullable|array',
            'specific_facilities.*'  => 'string',
            'images'                 => 'nullable|array',
            'images.*'               => 'string',
            'status'                 => 'nullable|in:available,occupied,maintenance',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Validasi gagal.',
            'errors'  => $validator->errors(),
        ], 422));
    }
}
