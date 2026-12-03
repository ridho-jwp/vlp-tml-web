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
                'required',
                'string',
                'max:100',
                Rule::unique('sj_hrc_receipts', 'document_number')
                    ->where(fn ($query) => $query->where('supplier_id', $this->input('supplier_id')))
                    ->ignore($receipt instanceof M_SjHrcReceipt ? $receipt->id : null),
            ],
            'arrival_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id' => ['nullable', 'integer', 'distinct', 'exists:sj_hrc_receipt_items,id'],
            'items.*.batch' => ['required', 'string', 'max:100'],
            'items.*.size_a' => ['required', 'string', 'max:50'],
            'items.*.size_b' => ['required', 'string', 'max:50'],
            'items.*.weight' => ['required', 'string', 'max:50'],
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

            $invalidItem = collect($this->input('items', []))
                ->pluck('id')
                ->filter()
                ->contains(fn ($id) => ! $receipt->items()->whereKey($id)->exists());

            if ($invalidItem) {
                $validator->errors()->add('items', 'Baris item tidak sesuai dengan dokumen ini.');
            }

            $newImages = $this->file('images', []);
            $newImageCount = is_array($newImages) ? count($newImages) : 0;

            if ($receipt->images()->count() + $newImageCount > 10) {
                $validator->errors()->add('images', 'Dokumen hanya dapat memiliki maksimal 10 halaman scan.');
            }
        });
    }
}
