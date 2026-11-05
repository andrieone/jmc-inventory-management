<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IncomingGoodFilterRequest extends FormRequest
{
    /**
     * The columns the list may be sorted by.
     *
     * @var list<string>
     */
    public const SORTABLE_COLUMNS = ['date', 'origin', 'total'];

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer'],
            'sub_category_id' => ['nullable', 'integer'],
            'year' => ['nullable', 'integer', 'digits:4'],
            'search' => ['nullable', 'string', 'max:200'],
            'sort' => ['nullable', Rule::in(self::SORTABLE_COLUMNS)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

    /**
     * Get the normalized filters with their defaults applied.
     *
     * @return array{category_id: int|null, sub_category_id: int|null, year: int|null, search: string, sort: string, direction: 'asc'|'desc'}
     */
    public function filters(): array
    {
        return [
            'category_id' => $this->filled('category_id') ? $this->integer('category_id') : null,
            'sub_category_id' => $this->filled('sub_category_id') ? $this->integer('sub_category_id') : null,
            'year' => $this->filled('year') ? $this->integer('year') : null,
            'search' => $this->string('search')->trim()->toString(),
            'sort' => $this->string('sort', 'date')->toString(),
            'direction' => $this->input('direction') === 'asc' ? 'asc' : 'desc',
        ];
    }
}
