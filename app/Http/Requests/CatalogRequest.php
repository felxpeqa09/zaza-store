<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CatalogRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'lote' => ['sometimes', 'integer', 'min:1', 'max:2147483647'],
        ];
    }
}
