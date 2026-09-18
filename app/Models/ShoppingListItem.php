<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShoppingListItem extends Model
{
    public const PRIORITIES = ['urgent', 'high', 'medium', 'low'];
    public const TYPES = ['Protein', 'Veggie', 'Pantry'];

    protected $fillable = [
        'shopping_list_id',
        'vendor_id',
        'name',
        'notes',
        'priority',
        'shopping_list_item_type',
        'is_completed',
        'completed_at',
        'sort_order',
    ];

    protected $casts = [
        'is_completed' => 'boolean',
        'completed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (ShoppingListItem $item) {
            $item->name = self::normalizeName($item->name);
        });
    }

    public static function normalizeName(string $name): string
    {
        return mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($name)));
    }

    public function shoppingList(): BelongsTo
    {
        return $this->belongsTo(ShoppingList::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
