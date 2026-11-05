<?php

namespace App\Models;

use Database\Factories\IncomingGoodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $operator_id
 * @property int $sub_category_id
 * @property string $origin
 * @property string|null $letter_number
 * @property string|null $attachment_path
 * @property string|null $attachment_name
 * @property bool $is_verified
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|string|null $grand_total
 * @property-read User $operator
 * @property-read SubCategory $subCategory
 * @property-read Collection<int, IncomingGoodItem> $items
 */
#[Fillable(['operator_id', 'sub_category_id', 'origin', 'letter_number', 'attachment_path', 'attachment_name', 'is_verified'])]
class IncomingGood extends Model
{
    /** @use HasFactory<IncomingGoodFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
        ];
    }

    /**
     * Get the operator who received the goods.
     *
     * @return BelongsTo<User, $this>
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    /**
     * Get the sub category of the goods.
     *
     * @return BelongsTo<SubCategory, $this>
     */
    public function subCategory(): BelongsTo
    {
        return $this->belongsTo(SubCategory::class);
    }

    /**
     * Get the item rows of the incoming goods.
     *
     * @return HasMany<IncomingGoodItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(IncomingGoodItem::class)->orderBy('id');
    }

    /**
     * Limit the query to the records the given user may see.
     *
     * @param  Builder<IncomingGood>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->isAdmin()) {
            $query->where('operator_id', $user->id);
        }
    }

    /**
     * Apply the list filters, search keyword and sorting.
     *
     * Sorting by total requires the "grand_total" items sum to be selected.
     *
     * @param  Builder<IncomingGood>  $query
     * @param  array{category_id: int|null, sub_category_id: int|null, year: int|null, search: string, sort: string, direction: 'asc'|'desc'}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['category_id'], fn (Builder $query, int $categoryId) => $query->whereHas(
                'subCategory',
                fn (Builder $query) => $query->where('category_id', $categoryId),
            ))
            ->when($filters['sub_category_id'], fn (Builder $query, int $subCategoryId) => $query->where('sub_category_id', $subCategoryId))
            ->when($filters['year'], fn (Builder $query, int $year) => $query->whereYear('created_at', $year))
            ->when($filters['search'] !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query
                    ->whereLike('origin', "%{$filters['search']}%")
                    ->orWhereHas('subCategory', fn (Builder $query) => $query->whereLike('name', "%{$filters['search']}%")),
            ));

        $column = match ($filters['sort']) {
            'origin' => 'origin',
            'total' => 'grand_total',
            default => 'created_at',
        };

        $query->orderBy($column, $filters['direction'])->orderBy('id', $filters['direction']);
    }
}
