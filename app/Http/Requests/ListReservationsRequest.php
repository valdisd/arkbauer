<?php

declare(strict_types=1);

namespace App\Http\Requests;

class ListReservationsRequest extends ApiFormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'roomId' => ['nullable', 'integer', 'exists:rooms,id'],
            'status' => ['nullable', 'in:active,cancelled'],
        ];
    }
}
