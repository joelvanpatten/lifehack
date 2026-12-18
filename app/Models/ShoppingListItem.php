<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShoppingListItem extends Model
{
    public const PRIORITIES = ['urgent', 'high', 'medium', 'low'];

    public const FOOD_GROUPS = ['protein', 'veggie', 'grain', 'dairy', 'condiment', 'spices', 'other'];

    public const STORAGE_TYPES = ['perishable', 'frozen', 'shelf_stable'];

    public const DIET_MACROS = ['low_carb', 'high_fat', 'high_protein', 'high_carb'];

    protected $fillable = [
        'shopping_list_id',
        'vendor_id',
        'name',
        'notes',
        'priority',
        'food_group',
        'storage_type',
        'diet_macros',
        'is_completed',
        'completed_at',
        'sort_order',
    ];

    protected $casts = [
        'is_completed' => 'boolean',
        'completed_at' => 'datetime',
        'diet_macros' => 'array',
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
