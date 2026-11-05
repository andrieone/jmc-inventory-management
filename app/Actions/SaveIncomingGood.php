<?php

namespace App\Actions;

use App\Models\IncomingGood;
use App\Models\IncomingGoodItem;
use App\Models\SubCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SaveIncomingGood
{
    /**
     * Create or update incoming goods together with their item rows and attachment.
     *
     * @param  array{operator_id: int, sub_category_id: int, origin: string, letter_number: string|null, items: list<array{name: string, price: int, quantity: int, unit: string, expired_at: string|null}>}  $data
     */
    public function handle(IncomingGood $incomingGood, array $data, ?UploadedFile $attachment = null): IncomingGood
    {
        $previousAttachment = $incomingGood->attachment_path;
        $storedAttachment = $attachment?->store('attachments', 'local');
        $attachmentName = $attachment?->getClientOriginalName();

        DB::transaction(function () use ($incomingGood, $data, $storedAttachment, $attachmentName): void {
            $incomingGood->fill([
                'operator_id' => $data['operator_id'],
                'sub_category_id' => $data['sub_category_id'],
                'origin' => $data['origin'],
                'letter_number' => $data['letter_number'],
            ]);

            if ($storedAttachment) {
                $incomingGood->fill([
                    'attachment_path' => $storedAttachment,
                    'attachment_name' => $attachmentName,
                ]);
            }

            $incomingGood->save();

            $codes = $this->resolveItemCodes($incomingGood, $data['items']);

            $incomingGood->items()->delete();

            $incomingGood->items()->createMany(array_map(
                fn (array $item, int $index): array => [
                    'code' => $codes[$index],
                    'name' => $item['name'],
                    'price' => $item['price'],
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'],
                    'total' => $item['price'] * $item['quantity'],
                    'expired_at' => $item['expired_at'],
                ],
                $data['items'],
                array_keys($data['items']),
            ));
        });

        if ($storedAttachment && $previousAttachment) {
            Storage::disk('local')->delete($previousAttachment);
        }

        return $incomingGood->refresh();
    }

    /**
     * Give each item a code made of the category code and a running number.
     *
     * An item whose name was already recorded in the same category reuses that code,
     * so the same goods keep the same code across incoming records.
     *
     * @param  list<array{name: string}>  $items
     * @return list<string>
     */
    private function resolveItemCodes(IncomingGood $incomingGood, array $items): array
    {
        $subCategory = SubCategory::with('category')->findOrFail($incomingGood->sub_category_id);
        $prefix = Str::upper($subCategory->category->code);

        $existingItems = IncomingGoodItem::query()
            ->whereHas('incomingGood.subCategory', fn ($query) => $query->where('category_id', $subCategory->category_id))
            ->where('code', 'like', $prefix.'%')
            ->get(['code', 'name']);

        $codesByName = $existingItems
            ->mapWithKeys(fn (IncomingGoodItem $item): array => [Str::lower(trim($item->name)) => $item->code])
            ->all();

        $lastNumber = (int) $existingItems
            ->map(fn (IncomingGoodItem $item): string => Str::after($item->code, $prefix))
            ->filter(fn (string $number): bool => ctype_digit($number))
            ->max();

        return array_map(function (array $item) use (&$codesByName, &$lastNumber, $prefix): string {
            $key = Str::lower(trim($item['name']));

            return $codesByName[$key] ??= $prefix.str_pad((string) ++$lastNumber, 4, '0', STR_PAD_LEFT);
        }, $items);
    }
}
