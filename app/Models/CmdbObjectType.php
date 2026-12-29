<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmdbObjectType extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'cmdb_object_types';

    protected $fillable = [
        'name',
        'icon',
        'is_service',
        'description',
        'schema_definition',
        'default_location_id',
        'default_sublocation_id',
        'default_department_id',
        'default_subdepartment_id',
    ];

    protected $casts = [
        'schema_definition' => 'array',
    ];

    public function objects()
    {
        return $this->hasMany(CmdbObject::class, 'type_id');
    }

    public function defaultLocation()
    {
        return $this->belongsTo(Location::class, 'default_location_id');
    }

    public function defaultSublocation()
    {
        return $this->belongsTo(Location::class, 'default_sublocation_id');
    }

    public function defaultDepartment()
    {
        return $this->belongsTo(Department::class, 'default_department_id');
    }

    public function defaultSubdepartment()
    {
        return $this->belongsTo(Department::class, 'default_subdepartment_id');
    }
}
