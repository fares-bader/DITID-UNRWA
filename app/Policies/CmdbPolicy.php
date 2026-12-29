<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\CmdbObject;
use App\Models\Location;
use App\Models\User;

class CmdbPolicy
{
    public function manageLocations(User $actor, User $target): bool
    {
        return $actor->hasAccess('admin') && $actor->can('canEditAuthFields', $target) && $actor->can('editableOnDemo');
    }

    public function allows(User $user, string $permission): bool
    {
        return $user->hasAccess('admin') || ($user->hasAccess('cmdb.view') && $user->hasAccess('cmdb.'.$permission));
    }

    public function manageService(User $user, CmdbObject $item): bool
    {
        return ! $item->type?->is_service || $this->allows($user, 'services');
    }

    public function useAsset(User $user, Asset $asset): bool
    {
        return $user->can('cmdb.view') && $user->can('view', $asset)
            && $this->location($user, $asset->location_id ?: $asset->rtd_location_id);
    }

    public function locationsForForm(User $user): \Illuminate\Support\Collection
    {
        $ids = $this->locationIds($user);
        $locations = Location::query()->orderBy('name')->get(['id', 'name', 'parent_id'])->keyBy('id');
        if ($ids === null) {
            return $locations;
        }
        $visible = $locations->only($ids);
        foreach ($visible as $location) {
            if ($location->parent_id && $locations->has($location->parent_id)) {
                $visible->put($location->parent_id, $locations->get($location->parent_id));
            }
        }

        return $visible;
    }

    public function location(User $user, ?int $id): bool
    {
        $ids = $this->locationIds($user);

        return $ids === null || in_array($id, $ids, true);
    }

    /** @return list<int>|null Null means all locations, including unassigned items. */
    public function locationIds(User $user): ?array
    {
        if ($user->hasAccess('admin') || $this->allows($user, 'locations.all')) {
            return null;
        }
        if (! $user->hasAccess('cmdb.view')) {
            return [];
        }
        $key = 'cmdb.locations.'.$user->id;
        $attributes = request()->attributes;
        if ($attributes->has($key)) {
            return $attributes->get($key);
        }
        $queue = $user->cmdbLocations()->pluck('locations.id')->all();
        $children = $queue ? Location::get(['id', 'parent_id'])->groupBy('parent_id') : collect();
        $allowed = [];
        while ($queue) {
            $id = (int) array_pop($queue);
            if (isset($allowed[$id])) {
                continue;
            }
            $allowed[$id] = true;
            foreach ($children->get($id, []) as $child) {
                $queue[] = $child->id;
            }
        }
        $attributes->set($key, array_keys($allowed));

        return array_keys($allowed);
    }
}
