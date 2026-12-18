<?php

namespace App\Http\Requests;

use App\Actions\GroupDetails;

abstract class GroupRequest extends PageRequest
{
    private const int MAX_GIFT_VALUE_CENTS = 100_000_00;

    /** Primeira data aceita para o evento, em YYYY-MM-DD. */
    abstract protected function earliestEventDate(): string;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'rules' => ['nullable', 'string', 'max:2000'],
            'gift_value_cents' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_GIFT_VALUE_CENTS],
            'location' => ['nullable', 'string', 'max:150'],
            'event_date' => [
                'bail', 'required', 'string', 'date_format:Y-m-d',
                'after_or_equal:'.$this->earliestEventDate(),
                'before_or_equal:'.today()->addYears(2)->toDateString(),
            ],
            'join_deadline' => ['bail', 'nullable', 'string', 'date_format:Y-m-d', 'before_or_equal:event_date'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'event_date.after_or_equal' => 'A data do evento não pode estar no passado.',
            'event_date.before_or_equal' => 'A data do evento deve ser nos próximos dois anos.',
            'join_deadline.before_or_equal' => 'O prazo para entrar não pode passar da data do evento.',
            'gift_value_cents.max' => 'O valor do presente não pode passar de R$ 100.000,00.',
        ];
    }

    public function details(): GroupDetails
    {
        return new GroupDetails(
            name: $this->validated('name'),
            eventDate: $this->validated('event_date'),
            rules: $this->validated('rules'),
            giftValueCents: $this->filled('gift_value_cents') ? $this->integer('gift_value_cents') : null,
            location: $this->validated('location'),
            joinDeadline: $this->validated('join_deadline'),
        );
    }
}
