<?php

namespace App\Http\Requests;

use App\Models\M_SjHrcReceipt;
use App\Models\M_User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSjHrcReceiptRequest extends FormRequest
{
    private const MODULE_SLUG = 'input-penerimaan-sj-hrc-tml';

    public function authorize(): bool
    {
        $user = $this->user();
        $receipt = $this->route('receipt');

        return $user instanceof M_User
            && $receipt instanceof M_SjHrcReceipt
            && $user->canPerformModuleAction(self::MODULE_SLUG, 'update');
    }

    public function rules(): array
    {
        $receipt = $this->route('receipt');

        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'document_number' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('sj_hrc_receipts', 'document_number')
                    ->where(fn ($query) => $query->where('supplier_id', $this->input('supplier_id')))
                    ->ignore($receipt instanceof M_SjHrcReceipt ? $receipt->id : null),
            ],
            'images' => ['sometimes', 'array', 'max:10'],
            'images.*' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:10240'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $receipt = $this->route('receipt');

            if (! $receipt instanceof M_SjHrcReceipt) {
                return;
            }

            $newImages = $this->file('images', []);
            $newImageCount = is_array($newImages) ? count($newImages) : 0;

            if ($receipt->images()->count() + $newImageCount > 10) {
                $validator->errors()->add('images', 'Dokumen hanya dapat memiliki maksimal 10 halaman scan.');
            }
        });
    }
}
