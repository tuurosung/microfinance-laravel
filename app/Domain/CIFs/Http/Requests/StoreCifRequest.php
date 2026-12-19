<?php

declare(strict_types=1);

namespace App\Domain\CIFs\Http\Requests;

use App\Concerns\NormalizeInput;
use App\Domain\CIFs\DTOs\CifData;
use App\Domain\CIFs\Enums\SexEnum;
use App\Domain\CIFs\Enums\TitleEnum;
use App\Domain\CIFs\Rules\EnforceAgeRegulation;
use App\Domain\CIFs\Rules\EnsureUniqueEmail;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCifRequest extends FormRequest
{
    use NormalizeInput;

    /**
     * No roles or policies exist yet: any logged-in user may create a CIF.
     */
    public function authorize(): bool
    {
        return true;
    }


    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['first_name' => 'normalizeName', 'other_names' => 'normalizeName', 'email' => 'normalizeEmail'] as $field => $normalizer) {
            $value = $this->input($field);

            if (is_string($value)) {
                $normalized[$field] = $this->{$normalizer}($value);
            }
        }

        $this->merge($normalized);
    }


    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', Rule::enum(TitleEnum::class)],
            'first_name' => ['required', 'string', 'max:255'],
            'other_names' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', new EnsureUniqueEmail()],
            // The unique index covers soft-deleted CIFs too, so this must not exclude them.
            'phone_number' => ['required', 'string', 'max:255', Rule::unique('cifs', 'phone_number')],
            'secondary_phone' => ['required', 'string', 'max:255', 'different:phone_number'],
            'sex' => ['required', Rule::enum(SexEnum::class)],
            'date_of_birth' => ['required', 'date_format:Y-m-d', new EnforceAgeRegulation()],
            'residential_address' => ['required', 'string', 'max:255'],
        ];
    }


    public function toData(): CifData
    {
        return new CifData(
            firstName: $this->string('first_name')->value(),
            otherNames: $this->string('other_names')->value(),
            dateOfBirth: $this->string('date_of_birth')->value(),
            sex: $this->enum('sex', SexEnum::class),
            phoneNumber: $this->string('phone_number')->value(),
            residentialAddress: $this->string('residential_address')->value(),
            makerId: (int) $this->user()->id,
            email: $this->filled('email') ? $this->string('email')->value() : null,
            title: $this->filled('title') ? $this->enum('title', TitleEnum::class) : null,
            secondaryPhone: $this->string('secondary_phone')->value(),
        );
    }
}
