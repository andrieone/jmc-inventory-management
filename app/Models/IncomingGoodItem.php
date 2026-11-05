<?php

namespace App\Models;

use Database\Factories\IncomingGoodItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $incoming_good_id
 * @property string $code
 * @property string $name
 * @property int $price
 * @property int $quantity
 * @property string $unit
 * @property int $total
 * @property Carbon|null $expired_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read IncomingGood $incomingGood
 */
#[Fillable(['code', 'name', 'price', 'quantity', 'unit', 'total', 'expired_at'])]
class IncomingGoodItem extends Model
{
    /** @use HasFactory<IncomingGoodItemFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'quantity' => 'integer',
            'total' => 'integer',
            'expired_at' => 'date:Y-m-d',
        ];
    }

    /**
     * Get the incoming goods the item belongs to.
     *
     * @return BelongsTo<IncomingGood, $this>
     */
    public function incomingGood(): BelongsTo
    {
        return $this->belongsTo(IncomingGood::class);
    }
}
