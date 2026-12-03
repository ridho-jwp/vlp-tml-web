<?php

namespace App\Http\Requests;

use App\Models\M_User;
use Illuminate\Foundation\Http\FormRequest;

class IndexSjHrcReceiptRequest extends FormRequest
{
    private const MODULE_SLUG = 'input-penerimaan-sj-hrc-tml';

    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof M_User && $user->hasModuleAccess(self::MODULE_SLUG);
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'arrival_from' => ['nullable', 'date'],
            'arrival_to' => ['nullable', 'date', 'after_or_equal:arrival_from'],
        ];
    }
}
