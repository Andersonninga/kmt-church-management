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
use Illuminate\Support\Facades\DB;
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
                    ->orWhere('last_name', 'like', $like)->orWhere('membership_number', 'like', $like));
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
        return view('members.create', [
            'preselectedTawi' => $request->integer('tawi_id') ?: null,
            'preselectedJimbo' => $request->integer('jimbo_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tawi_id' => ['nullable', 'integer'],
            'jimbo_id' => ['nullable', 'integer'],
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'gender' => ['required', 'in:male,female'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'phone' => ['nullable', 'string', 'max:30'],
            'joined_on' => ['nullable', 'date', 'before_or_equal:today'],
        ], [], ['tawi_id' => 'tawi', 'jimbo_id' => 'jimbo']);

        $tawi = ! empty($data['tawi_id']) ? Tawi::query()->with('jimbo')->find($data['tawi_id']) : null;
        $jimbo = ! $tawi && ! empty($data['jimbo_id']) ? Jimbo::query()->find($data['jimbo_id']) : null;

        if ($tawi) {
            if (! $tawi->is_active || ! $request->user()->coversTawi($tawi)) {
                throw ValidationException::withMessages(['tawi_id' => 'Chagua Tawi linalotumika lililo ndani ya mamlaka yako.']);
            }
        } elseif ($jimbo) {
            if (! $jimbo->is_active || ! $request->user()->coversJimbo($jimbo)) {
                throw ValidationException::withMessages(['jimbo_id' => 'Chagua Jimbo linalotumika lililo ndani ya mamlaka yako.']);
            }
        } else {
            throw ValidationException::withMessages(['tawi_id' => 'Chagua Tawi au Jimbo (kama Jimbo halina Matawi) lililo ndani ya mamlaka yako.']);
        }

        $member = DB::transaction(function () use ($data, $tawi, $jimbo, $request) {
            $member = new Member($data);
            $member->tawi_id = $tawi?->id;
            $member->jimbo_id = $tawi ? $tawi->jimbo_id : $jimbo->id;
            $member->membership_number = $this->codes->next('member');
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
