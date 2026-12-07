<?php

namespace App\Http\Controllers;

use App\Enums\TransferStatus;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\OrganizationalTransfer;
use App\Models\Tawi;
use App\Services\TransferService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransferController extends Controller
{
    public function __construct(private readonly TransferService $transfers)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', OrganizationalTransfer::class);

        $transfers = OrganizationalTransfer::query()
            ->visibleTo($request->user())
            ->with(['jimbo:id,name,code', 'tawi:id,name,code', 'fromDiocese:id,name', 'toDiocese:id,name',
                'fromJimbo:id,name', 'toJimbo:id,name', 'requester:id,name', 'reviewer:id,name'])
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->input('status')))
            ->when(in_array($request->input('type'), ['jimbo', 'tawi'], true), fn (Builder $q) => $q->where('unit_type', $request->input('type')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('transfers.index', ['transfers' => $transfers]);
    }

    public function create(Request $request): View
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['jimbo', 'tawi'])],
            'unit' => ['required', 'integer'],
        ]);

        $unit = $this->resolveUnit($data['type'], (int) $data['unit']);
        $this->authorize('requestTransfer', $unit);

        // Candidate new parents: every ACTIVE unit of the parent level except the current one.
        $targets = $unit instanceof Jimbo
            ? Diocese::query()->active()->whereKeyNot($unit->diocese_id)->orderBy('name')->get(['id', 'name', 'code'])
            : Jimbo::query()->active()->whereKeyNot($unit->jimbo_id)
                ->whereHas('diocese', fn (Builder $q) => $q->where('dioceses.is_active', true))
                ->with('diocese:id,name')->orderBy('name')->get(['id', 'name', 'code', 'diocese_id'])
                ->groupBy(fn (Jimbo $j) => $j->diocese?->name);

        return view('transfers.create', [
            'type' => $data['type'],
            'unit' => $unit,
            'currentParent' => $unit instanceof Jimbo ? $unit->diocese : $unit->jimbo,
            'targets' => $targets,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['jimbo', 'tawi'])],
            'unit_id' => ['required', 'integer'],
            'target_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ], [], ['target_id' => 'mzazi mpya', 'reason' => 'sababu ya uhamisho']);

        $unit = $this->resolveUnit($data['type'], (int) $data['unit_id']);
        $this->authorize('requestTransfer', $unit);

        $target = $data['type'] === 'jimbo'
            ? Diocese::query()->findOrFail($data['target_id'])
            : Jimbo::query()->findOrFail($data['target_id']);

        $transfer = $this->transfers->request($unit, $target, $data['reason'], $request->user());

        return redirect()->route('transfers.show', $transfer)
            ->with('success', 'Ombi la uhamisho limewasilishwa na linasubiri idhini. Muundo hautabadilika hadi liidhinishwe.');
    }

    public function show(OrganizationalTransfer $transfer): View
    {
        $this->authorize('view', $transfer);

        $transfer->load(['jimbo', 'tawi', 'fromDiocese', 'toDiocese', 'fromJimbo', 'toJimbo',
            'requester', 'reviewer', 'historyEntries.user']);

        return view('transfers.show', ['transfer' => $transfer]);
    }

    public function approve(Request $request, OrganizationalTransfer $transfer): RedirectResponse
    {
        $this->authorize('approve', $transfer);
        $data = $request->validate(['review_notes' => ['nullable', 'string', 'max:2000']]);

        $this->transfers->approve($transfer, $request->user(), $data['review_notes'] ?? null);

        return redirect()->route('transfers.show', $transfer)->with('success', 'Uhamisho umeidhinishwa na muundo umesasishwa.');
    }

    public function reject(Request $request, OrganizationalTransfer $transfer): RedirectResponse
    {
        $this->authorize('reject', $transfer);
        $data = $request->validate(['review_notes' => ['required', 'string', 'min:5', 'max:2000']], [], ['review_notes' => 'sababu ya kukataa']);

        $this->transfers->reject($transfer, $request->user(), $data['review_notes']);

        return redirect()->route('transfers.show', $transfer)->with('success', 'Ombi la uhamisho limekataliwa.');
    }

    public function cancel(Request $request, OrganizationalTransfer $transfer): RedirectResponse
    {
        $this->authorize('cancel', $transfer);

        $this->transfers->cancel($transfer, $request->user(), $request->input('review_notes'));

        return redirect()->route('transfers.show', $transfer)->with('success', 'Ombi la uhamisho limesitishwa.');
    }

    private function resolveUnit(string $type, int $id): Model
    {
        return $type === 'jimbo'
            ? Jimbo::query()->with('diocese')->findOrFail($id)
            : Tawi::query()->with('jimbo.diocese')->findOrFail($id);
    }

    public static function statusOptions(): array
    {
        return collect(TransferStatus::cases())->mapWithKeys(fn (TransferStatus $s) => [$s->value => $s->label()])->all();
    }
}
