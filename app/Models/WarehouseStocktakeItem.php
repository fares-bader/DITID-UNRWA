<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseStocktakeItem extends Model
{
    /** @use HasFactory<\Database\Factories\WarehouseStocktakeItemFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'warehouse_stocktake_id' => 'integer', 'version' => 'integer', 'item_id' => 'integer', 'expected_quantity' => 'integer', 'counted_quantity' => 'integer',
        'current_quantity' => 'integer', 'counted_by' => 'integer', 'stock_changed' => 'boolean',
        'countable' => 'boolean', 'snapshot' => 'array', 'closing_snapshot' => 'array', 'counted_at' => 'datetime',
    ];

    public function stocktake(): BelongsTo
    {
        return $this->belongsTo(WarehouseStocktake::class, 'warehouse_stocktake_id');
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by')->withTrashed();
    }
}
