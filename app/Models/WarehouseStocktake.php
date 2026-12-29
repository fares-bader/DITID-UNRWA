<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WarehouseStocktake extends Model
{
    /** @use HasFactory<\Database\Factories\WarehouseStocktakeFactory> */
    use HasFactory;

    public const OPEN = 'open';

    public const SUBMITTED = 'submitted';

    public const APPROVED = 'approved';

    public const CANCELLED = 'cancelled';

    public const TYPES = ['assets', 'accessories', 'consumables', 'components', 'licenses'];

    protected $guarded = ['id'];

    protected $casts = [
        'location_id' => 'integer', 'created_by' => 'integer', 'submitted_by' => 'integer',
        'approved_by' => 'integer', 'cancelled_by' => 'integer', 'submitted_at' => 'datetime',
        'approved_at' => 'datetime', 'cancelled_at' => 'datetime',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by')->withTrashed();
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by')->withTrashed();
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by')->withTrashed();
    }

    /** @return HasMany<WarehouseStocktakeItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(WarehouseStocktakeItem::class);
    }

    /** @return HasMany<WarehouseStocktakeEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(WarehouseStocktakeEvent::class)->latest('id');
    }
}
