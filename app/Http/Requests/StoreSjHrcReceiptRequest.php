<?php

namespace App\Http\Requests;

use App\Models\M_User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSjHrcReceiptRequest extends FormRequest
{
    private const MODULE_SLUG = 'input-penerimaan-sj-hrc-tml';

    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof M_User
            && $user->canPerformModuleAction(self::MODULE_SLUG, 'create');
    }

    public function rules(): array
    {
        $supplierId = $this->input('supplier_id');

        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'document_number' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('sj_hrc_receipts', 'document_number')
                    ->where(fn ($query) => $query->where('supplier_id', $supplierId)),
            ],
            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:10240'],
        ];
    }
}
