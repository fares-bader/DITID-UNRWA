<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseStocktakeEvent extends Model
{
    /** @use HasFactory<\Database\Factories\WarehouseStocktakeEventFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'warehouse_stocktake_id' => 'integer', 'warehouse_stocktake_item_id' => 'integer', 'actor_id' => 'integer',
        'old_quantity' => 'integer', 'new_quantity' => 'integer', 'metadata' => 'array',
    ];

    public function stocktake(): BelongsTo
    {
        return $this->belongsTo(WarehouseStocktake::class, 'warehouse_stocktake_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(WarehouseStocktakeItem::class, 'warehouse_stocktake_item_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id')->withTrashed();
    }
}
