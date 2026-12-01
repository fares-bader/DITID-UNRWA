<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class WarehouseTransferItem extends Model
{
    use HasFactory;

    protected $fillable = ['warehouse_transfer_id', 'item_type', 'item_id', 'quantity'];

    protected $casts = [
        'warehouse_transfer_id' => 'integer',
        'item_id' => 'integer',
        'quantity' => 'integer',
    ];

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(WarehouseTransfer::class, 'warehouse_transfer_id');
    }

    public function item(): MorphTo
    {
        return $this->morphTo('item')->withTrashed();
    }
}
