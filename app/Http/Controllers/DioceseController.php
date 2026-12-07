<?php

namespace App\Http\Controllers;

use App\Http\Requests\DioceseRequest;
use App\Models\Diocese;
use App\Models\Member;
use App\Models\OrganizationalHistory;
use App\Models\OrganizationalLeader;
use App\Models\OrganizationalTransfer;
use App\Services\OrganizationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Usajili wa Dayosisi / Diocese Management"
 */
class DioceseController extends Controller
{
    public function __construct(private readonly OrganizationService $organization)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Diocese::class);

        $dioceses = Diocese::query()
            ->visibleTo($request->user())
            ->withCount([
                'majimbo',
                'majimbo as active_majimbo_count' => fn (Builder $q) => $q->where('majimbo.is_active', true),
                'tawis',
            ])
            ->search($request->input('q'))
            ->status($request->input('status'))
            ->when($request->filled('region'), fn (Builder $q) => $q->where('region', $request->input('region')))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('dioceses.index', [
            'dioceses' => $dioceses,
            'regions' => Diocese::query()->visibleTo($request->user())->distinct()->orderBy('region')->pluck('region'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Diocese::class);

        return view('dioceses.create', ['diocese' => new Diocese(['registration_date' => today()])]);
    }

    public function store(DioceseRequest $request): RedirectResponse
    {
        $diocese = $this->organization->registerDiocese(
            $request->unitData(),
            $request->user(),
            $request->validated('code'),
            $request->file('registration_document'),
            $request->documentMeta(),
            $request->adminAccountData(),
        );

        return redirect()->route('dioceses.show', $diocese)
            ->with('success', "Dayosisi \"{$diocese->name}\" imesajiliwa kwa namba {$diocese->code}. Sasa inapatikana kwenye muundo wa KMT.");
    }

    public function show(Request $request, Diocese $diocese): View
    {
        $this->authorize('view', $diocese);

        $majimbo = $diocese->majimbo()
            ->withCount(['tawis', 'tawis as active_tawis_count' => fn (Builder $q) => $q->where('tawis.is_active', true)])
            ->orderBy('name')
            ->get();

        $tawis = $diocese->tawis()
            ->with('jimbo:id,name')
            ->withCount('members')
            ->orderBy('tawis.name')
            ->paginate(25, ['tawis.*'], 'tawis_page')
            ->withQueryString();

        return view('dioceses.show', [
            'diocese' => $diocese->load(['creator:id,name', 'updater:id,name']),
            'majimbo' => $majimbo,
            'tawis' => $tawis,
            'stats' => [
                'majimbo' => $majimbo->count(),
                'majimbo_active' => $majimbo->where('is_active', true)->count(),
                'tawis' => $majimbo->sum('tawis_count'),
                'tawis_active' => $majimbo->sum('active_tawis_count'),
                'members' => Member::query()->whereHas('tawi.jimbo', fn (Builder $q) => $q->where('majimbo.diocese_id', $diocese->id))->count(),
            ],
            'documents' => $diocese->documents()->with('uploader:id,name')->latest()->get(),
            'leaders' => $diocese->leaders()->orderByDesc('is_active')->orderBy('full_name')->get(),
            'departments' => $diocese->departments()->orderByDesc('is_active')->orderBy('name')->get(),
            'projects' => $diocese->projects()->withSum('revenues', 'amount')->latest('id')->get(),
            'admins' => $diocese->administrators()->orderBy('name')->get(),
            'history' => OrganizationalHistory::query()->forUnit($diocese)->with('user:id,name')
                ->latest('id')->paginate(15, ['*'], 'history_page')->withQueryString(),
            'transfers' => OrganizationalTransfer::query()
                ->where(fn (Builder $q) => $q->where('from_diocese_id', $diocese->id)->orWhere('to_diocese_id', $diocese->id))
                ->with(['jimbo:id,name,code', 'tawi:id,name,code', 'fromDiocese:id,name', 'toDiocese:id,name', 'fromJimbo:id,name', 'toJimbo:id,name'])
                ->latest()->limit(10)->get(),
        ]);
    }

    public function edit(Diocese $diocese): View
    {
        $this->authorize('update', $diocese);

        return view('dioceses.edit', ['diocese' => $diocese]);
    }

    public function update(DioceseRequest $request, Diocese $diocese): RedirectResponse
    {
        $changed = $this->organization->update($diocese, $request->unitData(), $request->user());

        return redirect()->route('dioceses.show', $diocese)
            ->with($changed ? 'success' : 'info', $changed ? 'Taarifa za Dayosisi zimehifadhiwa.' : 'Hakuna mabadiliko yaliyofanywa.');
    }

    public function toggleStatus(Request $request, Diocese $diocese): RedirectResponse
    {
        $this->authorize('toggleStatus', $diocese);

        $data = $request->validate(['reason' => [$diocese->is_active ? 'required' : 'nullable', 'string', 'max:500']]);
        $active = $this->organization->toggleStatus($diocese, $request->user(), $data['reason'] ?? null);

        return back()->with('success', $active ? 'Dayosisi imewashwa.' : 'Dayosisi imezimwa.');
    }
}
