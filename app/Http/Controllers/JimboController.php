<?php

namespace App\Http\Controllers;

use App\Http\Requests\JimboRequest;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\Member;
use App\Models\OrganizationalHistory;
use App\Models\OrganizationalTransfer;
use App\Services\OrganizationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Jimbo registration & management. Registration always happens inside a
 * parent Diocese (/dioceses/{diocese}/majimbo/create).
 */
class JimboController extends Controller
{
    public function __construct(private readonly OrganizationService $organization)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Jimbo::class);
        $user = $request->user();

        $majimbo = Jimbo::query()
            ->visibleTo($user)
            ->with('diocese:id,name,code')
            ->withCount(['tawis', 'tawis as active_tawis_count' => fn (Builder $q) => $q->where('tawis.is_active', true)])
            ->search($request->input('q'))
            ->status($request->input('status'))
            ->when($request->filled('diocese_id'), fn (Builder $q) => $q->where('majimbo.diocese_id', $request->integer('diocese_id')))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('majimbo.index', [
            'majimbo' => $majimbo,
            'dioceses' => Diocese::query()->visibleTo($user)->orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function create(Diocese $diocese): View
    {
        $this->authorize('createJimbo', $diocese);

        return view('majimbo.create', [
            'diocese' => $diocese,
            'jimbo' => new Jimbo(['registration_date' => today(), 'region' => $diocese->region]),
        ]);
    }

    public function store(JimboRequest $request, Diocese $diocese): RedirectResponse
    {
        $jimbo = $this->organization->registerJimbo(
            $diocese,
            $request->unitData(),
            $request->user(),
            $request->file('registration_document'),
            $request->documentMeta(),
            $request->adminAccountData(),
        );

        return redirect()->route('majimbo.show', $jimbo)
            ->with('success', "Jimbo \"{$jimbo->name}\" limesajiliwa kwa namba {$jimbo->code} chini ya Dayosisi {$diocese->name}.");
    }

    public function show(Request $request, Jimbo $jimbo): View
    {
        $this->authorize('view', $jimbo);

        $tawis = $jimbo->tawis()->withCount('members')->orderBy('name')->get();
        $directMembersCount = $jimbo->directMembers()->count();
        $tawiMembersCount = Member::query()->whereHas('tawi', fn (Builder $q) => $q->where('tawis.jimbo_id', $jimbo->id))->count();
        $income = (float) $jimbo->directFinancialTransactions()->where('type', 'income')->sum('amount');
        $expense = (float) $jimbo->directFinancialTransactions()->where('type', 'expense')->sum('amount');

        return view('majimbo.show', [
            'jimbo' => $jimbo->load(['diocese', 'creator:id,name', 'updater:id,name']),
            'tawis' => $tawis,
            'stats' => [
                'tawis' => $tawis->count(),
                'tawis_active' => $tawis->where('is_active', true)->count(),
                'members' => $tawiMembersCount + $directMembersCount,
                'direct_members' => $directMembersCount,
            ],
            'finance' => ['income' => $income, 'expense' => $expense, 'balance' => $income - $expense],
            'directMembers' => $jimbo->directMembers()->latest()->limit(10)->get(),
            'directTransactions' => $jimbo->directFinancialTransactions()->latest('transaction_date')->limit(10)->get(),
            'documents' => $jimbo->documents()->with('uploader:id,name')->latest()->get(),
            'leaders' => $jimbo->leaders()->orderByDesc('is_active')->orderBy('full_name')->get(),
            'departments' => $jimbo->departments()->orderByDesc('is_active')->orderBy('name')->get(),
            'projects' => $jimbo->projects()->withSum('revenues', 'amount')->latest('id')->get(),
            'services' => $jimbo->services()->withSum('offerings', 'amount')->latest('service_date')->limit(8)->get(),
            'admins' => $jimbo->administrators()->orderBy('name')->get(),
            'history' => OrganizationalHistory::query()->forUnit($jimbo)->with('user:id,name')
                ->latest('id')->paginate(15, ['*'], 'history_page')->withQueryString(),
            'transfers' => OrganizationalTransfer::query()
                ->where(fn (Builder $q) => $q->where('jimbo_id', $jimbo->id)
                    ->orWhere('from_jimbo_id', $jimbo->id)->orWhere('to_jimbo_id', $jimbo->id))
                ->with(['jimbo:id,name,code', 'tawi:id,name,code', 'fromDiocese:id,name', 'toDiocese:id,name', 'fromJimbo:id,name', 'toJimbo:id,name'])
                ->latest()->limit(10)->get(),
            'pendingTransfer' => OrganizationalTransfer::query()->pending()->forUnit($jimbo)->first(),
        ]);
    }

    public function edit(Jimbo $jimbo): View
    {
        $this->authorize('update', $jimbo);

        return view('majimbo.edit', ['jimbo' => $jimbo->load('diocese')]);
    }

    public function update(JimboRequest $request, Jimbo $jimbo): RedirectResponse
    {
        $changed = $this->organization->update($jimbo, $request->unitData(), $request->user());

        return redirect()->route('majimbo.show', $jimbo)
            ->with($changed ? 'success' : 'info', $changed ? 'Taarifa za Jimbo zimehifadhiwa.' : 'Hakuna mabadiliko yaliyofanywa.');
    }

    public function toggleStatus(Request $request, Jimbo $jimbo): RedirectResponse
    {
        $this->authorize('toggleStatus', $jimbo);

        $data = $request->validate(['reason' => [$jimbo->is_active ? 'required' : 'nullable', 'string', 'max:500']]);
        $active = $this->organization->toggleStatus($jimbo, $request->user(), $data['reason'] ?? null);

        return back()->with('success', $active ? 'Jimbo limewashwa.' : 'Jimbo limezimwa.');
    }
}
