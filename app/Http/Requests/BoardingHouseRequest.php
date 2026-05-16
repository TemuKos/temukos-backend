<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class BoardingHouseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'                => 'required|string|max:255',
            'description'         => 'nullable|string',
            'address'             => 'required|string',
            'city'                => 'required|string|max:100',
            'province'            => 'required|string|max:100',
            'postal_code'         => 'nullable|string|max:10',
            'latitude'            => 'nullable|numeric|between:-90,90',
            'longitude'           => 'nullable|numeric|between:-180,180',
            'general_facilities'  => 'nullable|array',
            'general_facilities.*'=> 'string',
            'rules'               => 'nullable|string',
            'near_location'       => 'nullable|array',
            'near_location.*'     => 'string',
            'electricity'         => 'nullable|string|in:included,excluded',
            'images'              => 'nullable|array',
            'images.*'            => 'string',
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
