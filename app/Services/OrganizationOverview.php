<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\Member;
use App\Models\Tawi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Builds statistics and the organizational tree. Everything is read live
 * from the database (scoped to the user), so newly registered units appear
 * immediately without any code change.
 */
class OrganizationOverview
{
    /** @return array<string, int> */
    public function statistics(User $user): array
    {
        $d = $this->counts(Diocese::query()->visibleTo($user));
        $j = $this->counts(Jimbo::query()->visibleTo($user));
        $t = $this->counts(Tawi::query()->visibleTo($user));

        return [
            'dioceses_total' => $d['total'],
            'dioceses_active' => $d['active'],
            'majimbo_total' => $j['total'],
            'majimbo_active' => $j['active'],
            'tawis_total' => $t['total'],
            'tawis_active' => $t['active'],
            'inactive_total' => ($d['total'] - $d['active']) + ($j['total'] - $j['active']) + ($t['total'] - $t['active']),
            'dioceses_inactive' => $d['total'] - $d['active'],
            'majimbo_inactive' => $j['total'] - $j['active'],
            'tawis_inactive' => $t['total'] - $t['active'],
            'members_total' => Member::query()->visibleTo($user)->count(),
        ];
    }

    /** @return array{total: int, active: int} */
    private function counts(Builder $query): array
    {
        $row = $query->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN '.$query->getModel()->qualifyColumn('is_active').' = 1 THEN 1 ELSE 0 END), 0) as active')
            ->first();

        return ['total' => (int) ($row->total ?? 0), 'active' => (int) ($row->active ?? 0)];
    }

    /** Most recently registered units of all levels (within scope). */
    public function recentlyRegistered(User $user, int $limit = 10): Collection
    {
        $dioceses = Diocese::query()->visibleTo($user)->latest()->limit($limit)->get()
            ->map(fn (Diocese $u) => $this->recentRow($user, $u, 'KMT Baraza Kuu', 'dioceses.show'));

        $majimbo = Jimbo::query()->visibleTo($user)->with('diocese:id,name')->latest()->limit($limit)->get()
            ->map(fn (Jimbo $u) => $this->recentRow($user, $u, $u->diocese?->name, 'majimbo.show'));

        $tawis = Tawi::query()->visibleTo($user)->with('jimbo:id,name,diocese_id')->latest()->limit($limit)->get()
            ->map(fn (Tawi $u) => $this->recentRow($user, $u, $u->jimbo?->name, 'tawis.show'));

        return $dioceses->concat($majimbo)->concat($tawis)
            ->sortByDesc('created_at')->take($limit)->values();
    }

    private function recentRow(User $user, $unit, ?string $parent, string $route): array
    {
        return [
            'level' => $unit->unitLabel(),
            'name' => $unit->name,
            'code' => $unit->code,
            'parent' => $parent,
            'active' => $unit->is_active,
            'created_at' => $unit->created_at,
            'url' => $user->can('view', $unit) ? route($route, $unit) : null,
        ];
    }

    /** Per-Diocese breakdown for the national dashboard / reports. */
    public function dioceseBreakdown(User $user): Collection
    {
        return Diocese::query()->visibleTo($user)
            ->withCount([
                'majimbo',
                'majimbo as active_majimbo_count' => fn (Builder $q) => $q->where('majimbo.is_active', true),
                'tawis',
                'tawis as active_tawis_count' => fn (Builder $q) => $q->where('tawis.is_active', true),
            ])
            ->orderBy('name')
            ->get();
    }

    /**
     * Nested tree: KMT → Dioceses → Majimbo → Matawi, limited to what the user
     * may see. Three flat queries regardless of the size of the organization.
     *
     * @return list<array<string, mixed>>
     */
    public function tree(User $user): array
    {
        $columns = ['id', 'code', 'name', 'region', 'district', 'leader_name', 'is_active'];

        $dioceses = Diocese::query()->visibleTo($user)->orderBy('name')->get($columns);
        $majimbo = Jimbo::query()->visibleTo($user)->orderBy('name')->get([...$columns, 'diocese_id'])->groupBy('diocese_id');
        $tawis = Tawi::query()->visibleTo($user)->orderBy('name')->get([...$columns, 'jimbo_id'])->groupBy('jimbo_id');

        $canOpenDiocese = $user->isNational() || $user->role === UserRole::DioceseAdmin;
        $canOpenJimbo = $user->role !== UserRole::TawiAdmin;

        return $dioceses->map(fn (Diocese $d) => $this->node($d, $canOpenDiocese ? route('dioceses.show', $d) : null) + [
            'children' => ($majimbo[$d->id] ?? collect())->map(fn (Jimbo $j) => $this->node($j, $canOpenJimbo ? route('majimbo.show', $j) : null) + [
                'children' => ($tawis[$j->id] ?? collect())->map(fn (Tawi $t) => $this->node($t, route('tawis.show', $t)))->values()->all(),
            ])->values()->all(),
        ])->values()->all();
    }

    private function node($unit, ?string $url): array
    {
        return [
            'id' => $unit->id,
            'code' => $unit->code,
            'name' => $unit->name,
            'region' => $unit->region,
            'district' => $unit->district,
            'leader' => $unit->leader_name,
            'active' => (bool) $unit->is_active,
            'url' => $url,
        ];
    }
}
