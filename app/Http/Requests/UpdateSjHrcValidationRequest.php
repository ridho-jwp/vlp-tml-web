<?php

namespace App\Http\Requests;

use App\Models\M_SjHrcReceipt;
use App\Models\M_User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSjHrcValidationRequest extends FormRequest
{
    private const MODULE_SLUG = 'validasi-sj-hrc';

    public function authorize(): bool
    {
        $user = $this->user();
        $receipt = $this->route('receipt');

        return $user instanceof M_User
            && $receipt instanceof M_SjHrcReceipt
            && $user->canPerformModuleAction(self::MODULE_SLUG, 'update');
    }

    protected function prepareForValidation(): void
    {
        $documentNumber = trim((string) $this->input('document_number', ''));
        $this->merge([
            'document_number' => $documentNumber === '' ? null : $documentNumber,
        ]);
    }

    public function rules(): array
    {
        $receipt = $this->route('receipt');

        return [
            'document_number' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('sj_hrc_receipts', 'document_number')
                    ->where(fn ($query) => $query->where('supplier_id', $receipt instanceof M_SjHrcReceipt ? $receipt->supplier_id : null))
                    ->ignore($receipt instanceof M_SjHrcReceipt ? $receipt->id : null),
            ],
            'annotated_image' => ['nullable', 'string'],
        ];
    }
}
