<?php

namespace App\Actions\Cmdb;

use App\Models\CmdbObject;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BuildPerformanceReportAction
{
    public static function run(array $filters): array
    {
        $start = CarbonImmutable::parse($filters['from'])->startOfDay();
        $end = CarbonImmutable::parse($filters['to'])->startOfDay()->addDay()->min(now());
        $prior = $start->subSeconds($end->timestamp - $start->timestamp);
        $query = CmdbObject::query()->select(['id', 'name', 'type_id', 'location_id', 'sublocation_id', 'created_at'])
            ->with(['type:id,name,is_service', 'location:id,name', 'sublocation:id,name'])
            ->when($filters['site'] ?? null, fn (Builder $q, int $id) => $q->whereRaw('COALESCE(sublocation_id, location_id) = ?', [$id]))
            ->when($filters['type_id'] ?? null, fn (Builder $q, int $id) => $q->where('type_id', $id))
            ->when($filters['scope'] ?? null, fn (Builder $q, string $scope) => $q->whereHas('type', fn (Builder $types) => $types->where('is_service', $scope === 'services')));
        $rows = collect();
        $query->chunkById(500, function (Collection $batch) use ($rows, $start, $end, $prior): void {
            $ids = $batch->pluck('id');
            $first = DB::table('cmdb_incidents')->whereIn('object_id', $ids)->selectRaw('object_id, MIN(started_at) AS first_start')
                ->groupBy('object_id')->pluck('first_start', 'object_id');
            $events = DB::table('cmdb_incidents')->whereIn('object_id', $ids)->where('started_at', '<', $end)
                ->where(fn ($q) => $q->whereNull('ended_at')->orWhere('ended_at', '>=', $prior))
                ->orderBy('started_at')->get(['object_id', 'started_at', 'ended_at'])->groupBy('object_id');
            foreach ($batch as $item) {
                $since = $item->created_at->timestamp ?? $prior->timestamp;
                if ($first->has($item->id)) {
                    $since = min($since, CarbonImmutable::parse($first[$item->id])->timestamp);
                }
                if ($since >= $end->timestamp) {
                    continue;
                }
                $history = $events->get($item->id, collect())->map(fn (object $event): array => [
                    CarbonImmutable::parse($event->started_at)->timestamp,
                    $event->ended_at ? CarbonImmutable::parse($event->ended_at)->timestamp : null,
                ]);
                $site = $item->sublocation ?: $item->location;
                $rows->push([
                    'id' => $item->id, 'name' => $item->name, 'type' => $item->type?->name, 'service' => (bool) $item->type?->is_service,
                    'site_id' => $site->id ?? $item->sublocation_id ?? $item->location_id ?? 0, 'site' => collect([$item->location?->name, $item->sublocation?->name])->filter()->implode(' / ') ?: trans('cmdb.unknown'),
                    'current' => self::measure($history, max($since, $start->timestamp), $end->timestamp),
                    'previous' => self::measure($history, max($since, $prior->timestamp), $start->timestamp),
                ]);
            }
        });
        $rows = $rows->sortByDesc(fn (array $row): array => [$row['current']['count'], $row['current']['seconds']])->values();
        $sites = $rows->groupBy('site_id')->map(fn (Collection $items): array => ['site' => $items->first()['site']] + self::summary($items))->values();

        return compact('start', 'end', 'prior', 'rows', 'sites', 'filters') + self::summary($rows);
    }

    /** @return array<string, int|float|null> */
    private static function measure(Collection $events, int $from, int $until): array
    {
        $seconds = $count = $repairs = $repairSeconds = 0;
        $cursor = $from;
        foreach ($events as [$start, $end]) {
            if ($start >= $until) {
                break;
            }
            if ($end !== null && $end >= $from && $end < $until) {
                $repairs++;
                $repairSeconds += $end - $start;
            }
            if ($end !== null && $end <= $from) {
                continue;
            }
            $count++;
            // Sorted intervals share one cursor so overlapping tickets never double-count downtime.
            $right = min($end ?? $until, $until);
            $seconds += max(0, $right - max($cursor, $start));
            $cursor = max($cursor, $right);
        }
        $duration = max(0, $until - $from);

        return self::metrics(compact('duration', 'seconds', 'count', 'repairs', 'repairSeconds'));
    }

    private static function summary(Collection $rows): array
    {
        $result = [];
        foreach (['current', 'previous'] as $period) {
            $values = $rows->pluck($period);
            $totals = [];
            foreach (['duration', 'seconds', 'count', 'repairs', 'repairSeconds'] as $field) {
                $totals[$field] = $values->sum($field);
            }
            $result[$period] = self::metrics($totals);
            $result[$period]['service_availability'] = self::metrics([
                'duration' => $rows->where('service', true)->sum($period.'.duration'),
                'seconds' => $rows->where('service', true)->sum($period.'.seconds'),
                'repairs' => 0,
            ])['availability'];
        }

        return $result;
    }

    private static function metrics(array $values): array
    {
        $values['availability'] = $values['duration'] ? round(100 * (1 - $values['seconds'] / $values['duration']), 3) : null;
        $values['downtime_hours'] = round($values['seconds'] / 3600, 2);
        $values['mttr'] = $values['repairs'] ? round($values['repairSeconds'] / $values['repairs'] / 60, 1) : null;

        return $values;
    }
}
