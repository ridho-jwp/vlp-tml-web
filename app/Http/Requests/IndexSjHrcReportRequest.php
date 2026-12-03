<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IndexSjHrcReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasModuleAccess('laporan-penerimaan-sj-hrc') ?? false;
    }

    public function rules(): array
    {
        return [
            'mode' => ['nullable', 'in:batch,receipt'],
            'search' => ['nullable', 'string', 'max:100'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'arrival_from' => ['nullable', 'date'],
            'arrival_to' => ['nullable', 'date', 'after_or_equal:arrival_from'],
        ];
    }
}
