<?php

namespace App\Models;

use App\Presenters\Presentable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Watson\Validating\ValidatingTrait;

class CmdbCustomList extends SnipeModel
{
    /** @use HasFactory<\Database\Factories\CmdbCustomListFactory> */
    use HasFactory, Presentable, SoftDeletes, ValidatingTrait;

    protected $presenter = \App\Presenters\CmdbCustomListPresenter::class;

    protected $fillable = ['name', 'description', 'values'];

    protected $casts = ['values' => 'array'];

    protected $rules = [
        'name' => 'required|string|max:191|unique:cmdb_custom_lists,name',
        'description' => 'nullable|string|max:3000',
        'values' => 'required|array|min:1|max:500',
        'values.*' => 'required|string|max:191|distinct',
    ];

    protected $injectUniqueIdentifier = true;

    public function isInUse(): bool
    {
        return CmdbObjectType::withTrashed()->get(['schema_definition'])->contains(
            fn (CmdbObjectType $type): bool => collect($type->schema_definition ?? [])
                ->contains(fn (array $field): bool => ($field['type'] ?? '') === 'list' && (int) ($field['list_id'] ?? 0) === $this->id)
        );
    }
}
