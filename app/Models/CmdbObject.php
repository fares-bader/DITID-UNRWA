<?php

namespace App\Models;

use App\Actions\Cmdb\NotifyCmdbOwnersAction;
use App\Policies\CmdbPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class CmdbObject extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_COLORS = [
        'operational' => '#16845c', 'degraded' => '#bd7900', 'down' => '#ce4141',
        'maintenance' => '#2677c0', 'retired' => '#343b4b', 'planned' => '#8794a6',
    ];

    public const CRITICALITIES = ['critical', 'high', 'medium', 'low'];

    protected $table = 'cmdb_objects';

    protected $fillable = [
        'maintenance_on',
        'maintenance_every',
        'name',
        'type_id',
        'attributes',
        'notes',
        'created_by',
        'operational_status',
        'criticality',
        'responsible_id',
        'location_id',
        'sublocation_id',
        'department_id',
        'subdepartment_id',
    ];

    protected $casts = [
        'attributes' => 'array',
    ];

    /** @return array<string, mixed> */
    public function configuration(bool $original = false): array
    {
        $fields = array_diff($this->getFillable(), ['created_by']);
        $values = [];
        foreach ($fields as $field) {
            $values[$field] = $original ? $this->getOriginal($field) : $this->getAttribute($field);
        }

        return $values;
    }

    public function beginOutage(): void
    {
        $this->pre_incident_status = $this->operational_status;
        $this->incident_controls_status = true;
        $this->operational_status = 'down';
        $this->save();
    }

    public function endOutage(): void
    {
        if ($this->incident_controls_status && $this->operational_status === 'down') {
            $this->operational_status = $this->pre_incident_status;
        }
        $this->incident_controls_status = false;
        $this->pre_incident_status = null;
        $this->save();
    }

    protected static function booted(): void
    {
        static::updating(static function (self $item): void {
            if (! $item->isDirty(array_keys($item->configuration()))) {
                return;
            }
            if ($item->getOriginal('incident_controls_status') && $item->isDirty('operational_status')) {
                $item->incident_controls_status = false;
                $item->pre_incident_status = null;
            }
            $snapshot = $item->configuration(true);
            DB::table('cmdb_versions')->insert([
                'object_id' => $item->id, 'changed_by' => auth()->id(), 'created_at' => now(),
                'site_id' => $snapshot['sublocation_id'] ?: $snapshot['location_id'],
                'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ]);
        });
        static::updated(static function (self $item): void {
            if ($item->wasChanged(array_keys($item->configuration()))) {
                $down = $item->wasChanged('operational_status') && $item->operational_status === 'down';
                NotifyCmdbOwnersAction::run($item, $down ? 'outage' : 'edited');
            }
        });
        static::created(static function (self $item): void {
            if ($item->operational_status === 'down') {
                NotifyCmdbOwnersAction::run($item, 'outage');
            }
        });
        static::addGlobalScope('cmdb_locations', static function (Builder $query): void {
            $user = auth()->user();
            if ($user && ($ids = app(CmdbPolicy::class)->locationIds($user)) !== null) {
                $query->whereIn(\Illuminate\Support\Facades\DB::raw('COALESCE(cmdb_objects.sublocation_id, cmdb_objects.location_id)'), $ids);
            }
        });
    }

    /** @return BelongsTo<CmdbObjectType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(CmdbObjectType::class, 'type_id');
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assets()
    {
        return $this->belongsToMany(Asset::class, 'asset_cmdb_object', 'cmdb_object_id', 'asset_id')
            ->withTimestamps()->forCmdb();
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    /** @return BelongsTo<Location, $this> */
    public function sublocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'sublocation_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function subdepartment()
    {
        return $this->belongsTo(Department::class, 'subdepartment_id');
    }
    // ====== UNRWA Customization: Object-to-Object Relationships ======

    public function relatedObjects()
    {
        return $this->belongsToMany(CmdbObject::class, 'cmdb_object_relations', 'parent_id', 'child_id')
            ->withPivot('relation_type', 'relationship_type_id')
            ->withTimestamps();
    }

    public function incomingRelations()
    {
        return $this->belongsToMany(CmdbObject::class, 'cmdb_object_relations', 'child_id', 'parent_id')
            ->withPivot('relation_type', 'relationship_type_id')
            ->withTimestamps();
    }

    // =================================================================
    public function files()
    {
        return $this->hasMany(CmdbFile::class, 'cmdb_object_id');
    }

    public function actionLogs()
    {
        return $this->morphMany(\App\Models\Actionlog::class, 'item')->orderBy('created_at', 'desc');
    }
}
