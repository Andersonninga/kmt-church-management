<?php

namespace App\Http\Controllers;

use App\Models\Jimbo;
use App\Models\Member;
use App\Models\Tawi;
use App\Services\AuditLogger;
use App\Services\CodeGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Minimal membership register showing that the dynamic hierarchy feeds
 * membership registration forms automatically.
 */
class MemberController extends Controller
{
    public function __construct(private readonly CodeGenerator $codes, private readonly AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        $members = Member::query()
            ->visibleTo($request->user())
            ->with([
                'tawi:id,name,code,jimbo_id', 'tawi.jimbo:id,name,diocese_id', 'tawi.jimbo.diocese:id,name',
                'jimbo:id,name,code,diocese_id', 'jimbo.diocese:id,name',
            ])
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $like = '%'.$request->input('q').'%';
                $q->where(fn (Builder $w) => $w->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('membership_number', 'like', $like)
                    ->orWhere('skills', 'like', $like));
            })
            ->when($request->filled('tawi_id'), fn (Builder $q) => $q->where('tawi_id', $request->integer('tawi_id')))
            ->when(! $request->filled('tawi_id') && $request->filled('jimbo_id'),
                fn (Builder $q) => $q->where(fn (Builder $w) => $w
                    ->where('jimbo_id', $request->integer('jimbo_id'))
                    ->orWhereHas('tawi', fn (Builder $t) => $t->where('tawis.jimbo_id', $request->integer('jimbo_id')))))
            ->when(! $request->filled('tawi_id') && ! $request->filled('jimbo_id') && $request->filled('diocese_id'),
                fn (Builder $q) => $q->where(fn (Builder $w) => $w
                    ->whereHas('tawi', fn (Builder $t) => $t->inDiocese($request->integer('diocese_id')))
                    ->orWhereHas('jimbo', fn (Builder $j) => $j->where('majimbo.diocese_id', $request->integer('diocese_id')))))
            ->orderBy('last_name')->orderBy('first_name')
            ->paginate(25)
            ->withQueryString();

        return view('members.index', ['members' => $members]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->recordsForOwnUnit(), 403, 'Washirika husajiliwa na Jimbo au Tawi husika pekee. Ngazi yako inaweza kuona tu.');

        return view('members.create', [
            'preselectedTawi' => $request->integer('tawi_id') ?: null,
            'preselectedJimbo' => $request->integer('jimbo_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->recordsForOwnUnit(), 403, 'Washirika husajiliwa na Jimbo au Tawi husika pekee. Ngazi yako inaweza kuona tu.');

        $data = $request->validate([
            'tawi_id' => ['nullable', 'integer'],
            'jimbo_id' => ['nullable', 'integer'],
            'membership_number' => ['nullable', 'string', 'max:40', Rule::unique('members', 'membership_number')],
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'gender' => ['required', 'in:male,female'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'phone' => ['nullable', 'string', 'max:30'],
            'joined_on' => ['nullable', 'date', 'before_or_equal:today'],
            'membership_origin' => ['nullable', Rule::in(array_keys(Member::ORIGINS))],
            'membership_origin_other' => ['nullable', 'required_if:membership_origin,other', 'string', 'max:200'],
            'skills' => ['nullable', 'string', 'max:255'],
            'employment_status' => ['nullable', Rule::in(array_keys(Member::EMPLOYMENT_STATUSES))],
        ], [], [
            'tawi_id' => 'tawi',
            'jimbo_id' => 'jimbo',
            'membership_number' => 'namba ya mshirika',
            'membership_origin' => 'namna alivyojiunga',
            'membership_origin_other' => 'maelezo ya nyingineyo',
            'skills' => 'fani / ujuzi',
            'employment_status' => 'hali ya ajira',
        ]);

        $tawi = ! empty($data['tawi_id']) ? Tawi::query()->with('jimbo.diocese')->find($data['tawi_id']) : null;
        $jimbo = ! $tawi && ! empty($data['jimbo_id']) ? Jimbo::query()->with('diocese')->find($data['jimbo_id']) : null;

        if ($tawi) {
            if (! $tawi->is_active || ! $request->user()->ownsUnit($tawi)) {
                throw ValidationException::withMessages(['tawi_id' => 'Unaweza kusajili washirika wa Tawi lako mwenyewe tu (ngazi nyingine zinaona tu).']);
            }
        } elseif ($jimbo) {
            if (! $jimbo->is_active || ! $request->user()->ownsUnit($jimbo)) {
                throw ValidationException::withMessages(['jimbo_id' => 'Unaweza kusajili washirika wa Jimbo lako mwenyewe tu (ngazi nyingine zinaona tu).']);
            }
        } else {
            throw ValidationException::withMessages(['tawi_id' => 'Chagua Tawi au Jimbo (kama Jimbo halina Matawi) lililo ndani ya mamlaka yako.']);
        }

        $resolvedJimbo = $tawi ? $tawi->jimbo : $jimbo;

        $member = DB::transaction(function () use ($data, $tawi, $jimbo, $resolvedJimbo, $request) {
            $attributes = Arr::except($data, ['tawi_id', 'jimbo_id', 'membership_number']);
            if (($attributes['membership_origin'] ?? null) !== 'other' && empty($attributes['membership_origin_other'])) {
                $attributes['membership_origin_other'] = null;
            }

            $member = new Member($attributes);
            $member->tawi_id = $tawi?->id;
            $member->jimbo_id = $tawi ? $tawi->jimbo_id : $jimbo->id;
            $member->membership_number = ! empty($data['membership_number'])
                ? strtoupper(trim($data['membership_number']))
                : $this->codes->nextMemberNumber($resolvedJimbo);
            $member->created_by = $request->user()->id;
            $member->save();

            return $member;
        });

        $unitLabel = $tawi ? "Tawi {$tawi->name}" : "Jimbo {$jimbo->name}";
        $this->audit->log('member.created', $member, "Mshirika {$member->fullName()} ({$member->membership_number}) amesajiliwa katika {$unitLabel}.");

        return redirect()->route('members.index', $tawi ? ['tawi_id' => $tawi->id] : ['jimbo_id' => $jimbo->id])
            ->with('success', "Mshirika amesajiliwa kwa namba {$member->membership_number}.");
    }
}
