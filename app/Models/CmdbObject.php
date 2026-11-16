<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmdbObject extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'cmdb_objects';

    protected $fillable = [
        'name',
        'type_id',
        'attributes',
        'notes',
        'created_by',
        'location_id',
        'sublocation_id',
        'department_id',
        'subdepartment_id',
    ];

    protected $casts = [
        'attributes' => 'array',
    ];

    public function type()
    {
        return $this->belongsTo(CmdbObjectType::class, 'type_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assets()
    {
        return $this->belongsToMany(Asset::class, 'asset_cmdb_object', 'cmdb_object_id', 'asset_id')
                    ->withTimestamps();
    }

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function sublocation()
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
                    ->withPivot('relation_type')
                    ->withTimestamps();
    }

    public function incomingRelations()
    {
        return $this->belongsToMany(CmdbObject::class, 'cmdb_object_relations', 'child_id', 'parent_id')
                    ->withPivot('relation_type')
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
