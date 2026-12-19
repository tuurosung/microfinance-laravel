<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Http\Requests\Transfers;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RejectTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::inspect('reject', $this->route('transfer'))->allowed();
    }


    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'max:500'],
        ];
    }


    public function reason(): string
    {
        return $this->string('rejection_reason')->trim()->value();
    }
}
