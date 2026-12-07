<?php

namespace App\Http\Controllers;

use App\Http\Requests\TawiRequest;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\OrganizationalHistory;
use App\Models\OrganizationalTransfer;
use App\Models\Tawi;
use App\Services\OrganizationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tawi registration & management. Registration always happens inside a
 * parent Jimbo (/majimbo/{jimbo}/tawis/create).
 */
class TawiController extends Controller
{
    public function __construct(private readonly OrganizationService $organization)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Tawi::class);
        $user = $request->user();

        $tawis = Tawi::query()
            ->visibleTo($user)
            ->with('jimbo:id,name,code,diocese_id', 'jimbo.diocese:id,name')
            ->withCount('members')
            ->search($request->input('q'))
            ->status($request->input('status'))
            ->inDiocese($request->input('diocese_id'))
            ->when($request->filled('jimbo_id'), fn (Builder $q) => $q->where('tawis.jimbo_id', $request->integer('jimbo_id')))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('tawis.index', [
            'tawis' => $tawis,
            'dioceses' => Diocese::query()->visibleTo($user)->orderBy('name')->get(['id', 'name']),
            'majimbo' => Jimbo::query()->visibleTo($user)
                ->when($request->filled('diocese_id'), fn (Builder $q) => $q->where('majimbo.diocese_id', $request->integer('diocese_id')))
                ->orderBy('name')->get(['id', 'name', 'diocese_id']),
        ]);
    }

    public function create(Jimbo $jimbo): View
    {
        $this->authorize('createTawi', $jimbo);

        return view('tawis.create', [
            'jimbo' => $jimbo->load('diocese'),
            'tawi' => new Tawi(['registration_date' => today(), 'region' => $jimbo->region, 'district' => $jimbo->district]),
        ]);
    }

    public function store(TawiRequest $request, Jimbo $jimbo): RedirectResponse
    {
        $tawi = $this->organization->registerTawi(
            $jimbo,
            $request->unitData(),
            $request->user(),
            $request->file('registration_document'),
            $request->documentMeta(),
            $request->adminAccountData(),
        );

        return redirect()->route('tawis.show', $tawi)
            ->with('success', "Tawi \"{$tawi->name}\" limesajiliwa kwa namba {$tawi->code} chini ya Jimbo {$jimbo->name}.");
    }

    public function show(Request $request, Tawi $tawi): View
    {
        $this->authorize('view', $tawi);
        $tawi->load(['jimbo.diocese', 'creator:id,name', 'updater:id,name']);

        $canSeeRecords = $request->user()->can('viewRecords', $tawi);
        $income = $canSeeRecords ? (float) $tawi->financialTransactions()->where('type', 'income')->sum('amount') : 0;
        $expense = $canSeeRecords ? (float) $tawi->financialTransactions()->where('type', 'expense')->sum('amount') : 0;

        return view('tawis.show', [
            'tawi' => $tawi,
            'canSeeRecords' => $canSeeRecords,
            'membership' => [
                'total' => $tawi->members()->count(),
                'active' => $tawi->members()->where('is_active', true)->count(),
                'male' => $tawi->members()->where('gender', 'male')->count(),
                'female' => $tawi->members()->where('gender', 'female')->count(),
            ],
            'recentMembers' => $canSeeRecords ? $tawi->members()->latest()->limit(10)->get() : collect(),
            'finance' => ['income' => $income, 'expense' => $expense, 'balance' => $income - $expense],
            'recentTransactions' => $canSeeRecords ? $tawi->financialTransactions()->latest('transaction_date')->limit(10)->get() : collect(),
            'documents' => $tawi->documents()->with('uploader:id,name')->latest()->get(),
            'leaders' => $tawi->leaders()->orderByDesc('is_active')->orderBy('full_name')->get(),
            'departments' => $tawi->departments()->orderByDesc('is_active')->orderBy('name')->get(),
            'projects' => $tawi->projects()->withSum('revenues', 'amount')->latest('id')->get(),
            'services' => $tawi->services()->withSum('offerings', 'amount')->latest('service_date')->limit(8)->get(),
            'admins' => $tawi->administrators()->orderBy('name')->get(),
            'history' => OrganizationalHistory::query()->forUnit($tawi)->with('user:id,name')
                ->latest('id')->paginate(15, ['*'], 'history_page')->withQueryString(),
            'transfers' => OrganizationalTransfer::query()->forUnit($tawi)
                ->with(['fromJimbo:id,name', 'toJimbo:id,name', 'fromDiocese:id,name', 'toDiocese:id,name', 'tawi:id,name,code'])
                ->latest()->get(),
            'pendingTransfer' => OrganizationalTransfer::query()->pending()->forUnit($tawi)->first(),
        ]);
    }

    public function edit(Tawi $tawi): View
    {
        $this->authorize('update', $tawi);

        return view('tawis.edit', ['tawi' => $tawi->load('jimbo.diocese')]);
    }

    public function update(TawiRequest $request, Tawi $tawi): RedirectResponse
    {
        $changed = $this->organization->update($tawi, $request->unitData(), $request->user());

        return redirect()->route('tawis.show', $tawi)
            ->with($changed ? 'success' : 'info', $changed ? 'Taarifa za Tawi zimehifadhiwa.' : 'Hakuna mabadiliko yaliyofanywa.');
    }

    public function toggleStatus(Request $request, Tawi $tawi): RedirectResponse
    {
        $this->authorize('toggleStatus', $tawi);

        $data = $request->validate(['reason' => [$tawi->is_active ? 'required' : 'nullable', 'string', 'max:500']]);
        $active = $this->organization->toggleStatus($tawi, $request->user(), $data['reason'] ?? null);

        return back()->with('success', $active ? 'Tawi limewashwa.' : 'Tawi limezimwa.');
    }
}
