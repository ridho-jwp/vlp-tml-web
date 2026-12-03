<?php

namespace App\Http\Requests;

use App\Models\M_User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSjHrcReportItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof M_User
            && $user->canPerformModuleAction('laporan-penerimaan-sj-hrc', 'update');
    }

    public function rules(): array
    {
        return [
            'batch' => ['required', 'string', 'max:100'],
            'size_a' => ['required', 'string', 'max:50'],
            'size_b' => ['required', 'string', 'max:50'],
            'weight' => ['required', 'string', 'max:50'],
        ];
    }
}
