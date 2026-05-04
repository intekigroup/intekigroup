<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use App\Models\InviteProEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InviteProGuestRequest extends FormRequest
{
    use AuthorizesBrand;

    public function authorize(): bool
    {
        if (! $this->user()) return false;

        $event = $this->route('event') ?? ($this->route('guest')?->event ?? null);
        if (! $event) return false;

        return $this->userMayWriteBrand($event->brand_id !== null ? (int) $event->brand_id : null);
    }

    public function rules(): array
    {
        return [
            'name'           => ['required', 'string', 'max:255'],
            'phone'          => ['required', 'string', 'max:32'],
            'whatsapp'       => ['nullable', 'string', 'max:32'],
            'card_type'      => ['required', Rule::in(['single','double','family','custom'])],
            'allowed_guests' => ['required', 'integer', 'min:1', 'max:50'],
            'table_number'   => ['nullable', 'string', 'max:32'],
            'is_vip'         => ['nullable', 'boolean'],
            'side'           => ['nullable', Rule::in(['groom','bride','both','general'])],
            'status'         => ['required', Rule::in(['not_sent','sent','delivered','failed','confirmed','declined','representative','scanned','duplicate_scan'])],
        ];
    }

    public function prepareForValidation(): void
    {
        $this->merge(['is_vip' => $this->boolean('is_vip')]);
    }
}
