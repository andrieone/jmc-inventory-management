<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\SubCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class IncomingGoodRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $incomingGood = $this->route('incomingGood');

        return $incomingGood === null || ($this->user()?->can('update', $incomingGood) ?? false);
    }

    /**
     * Operators are always recorded as the receiving operator.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->user()?->isAdmin()) {
            $this->merge(['operator_id' => $this->user()?->id]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'operator_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', Role::Operator->value)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'sub_category_id' => [
                'required',
                'integer',
                Rule::exists('sub_categories', 'id')->where('category_id', $this->integer('category_id')),
            ],
            'origin' => ['required', 'string', 'max:200'],
            'letter_number' => ['nullable', 'string', 'max:100'],
            'attachment' => ['nullable', 'file', 'extensions:doc,docx,zip', 'mimes:doc,docx,zip', 'max:10240'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:200'],
            'items.*.price' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.unit' => ['required', 'string', 'max:40'],
            'items.*.expired_at' => ['nullable', 'date'],
        ];
    }

    /**
     * Ensure the grand total does not exceed the sub category price limit.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $subCategory = SubCategory::find($this->integer('sub_category_id'));
                $grandTotal = $this->grandTotal();

                if ($subCategory && $grandTotal > $subCategory->price_limit) {
                    $validator->errors()->add('items', sprintf(
                        'Total harga seluruh barang (Rp %s) melebihi batas harga sub kategori (Rp %s).',
                        number_format($grandTotal, 0, ',', '.'),
                        number_format($subCategory->price_limit, 0, ',', '.'),
                    ));
                }
            },
        ];
    }

    /**
     * Sum the price multiplied by quantity of every submitted item.
     */
    public function grandTotal(): int
    {
        return array_sum(array_map(
            fn (array $item): int => $item['price'] * $item['quantity'],
            $this->incomingGoodData()['items'],
        ));
    }

    /**
     * Get the submitted incoming goods as a typed payload.
     *
     * @return array{operator_id: int, sub_category_id: int, origin: string, letter_number: string|null, items: list<array{name: string, price: int, quantity: int, unit: string, expired_at: string|null}>}
     */
    public function incomingGoodData(): array
    {
        return [
            'operator_id' => $this->integer('operator_id'),
            'sub_category_id' => $this->integer('sub_category_id'),
            'origin' => $this->string('origin')->toString(),
            'letter_number' => $this->filled('letter_number') ? $this->string('letter_number')->toString() : null,
            'items' => array_values($this->collect('items')->keys()->map(fn (int|string $index): array => [
                'name' => $this->string("items.{$index}.name")->toString(),
                'price' => $this->integer("items.{$index}.price"),
                'quantity' => $this->integer("items.{$index}.quantity"),
                'unit' => $this->string("items.{$index}.unit")->toString(),
                'expired_at' => $this->filled("items.{$index}.expired_at") ? $this->string("items.{$index}.expired_at")->toString() : null,
            ])->all()),
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'operator_id' => 'operator',
            'category_id' => 'kategori',
            'sub_category_id' => 'sub kategori',
            'origin' => 'asal barang',
            'letter_number' => 'nomor surat',
            'attachment' => 'lampiran',
            'items' => 'informasi barang',
            'items.*.name' => 'nama barang',
            'items.*.price' => 'harga',
            'items.*.quantity' => 'jumlah',
            'items.*.unit' => 'satuan',
            'items.*.expired_at' => 'tgl. expired',
        ];
    }
}
