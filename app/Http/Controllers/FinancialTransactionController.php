<?php

namespace App\Http\Controllers;

use App\Models\FinancialTransaction;
use App\Models\Jimbo;
use App\Models\Tawi;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Minimal Tawi-level financial register showing that the dynamic hierarchy
 * feeds the financial module automatically.
 */
class FinancialTransactionController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        $query = FinancialTransaction::query()
            ->visibleTo($request->user())
            ->when($request->filled('tawi_id'), fn (Builder $q) => $q->where('tawi_id', $request->integer('tawi_id')))
            ->when(! $request->filled('tawi_id') && $request->filled('jimbo_id'),
                fn (Builder $q) => $q->where(fn (Builder $w) => $w
                    ->where('jimbo_id', $request->integer('jimbo_id'))
                    ->orWhereHas('tawi', fn (Builder $t) => $t->where('tawis.jimbo_id', $request->integer('jimbo_id')))))
            ->when(! $request->filled('tawi_id') && ! $request->filled('jimbo_id') && $request->filled('diocese_id'),
                fn (Builder $q) => $q->where(fn (Builder $w) => $w
                    ->whereHas('tawi', fn (Builder $t) => $t->inDiocese($request->integer('diocese_id')))
                    ->orWhereHas('jimbo', fn (Builder $j) => $j->where('majimbo.diocese_id', $request->integer('diocese_id')))))
            ->when(in_array($request->input('type'), ['income', 'expense'], true), fn (Builder $q) => $q->where('type', $request->input('type')));

        $totals = (clone $query)->toBase()
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as income")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as expense")
            ->first();

        return view('finance.index', [
            'transactions' => $query->with(['tawi:id,name,code', 'jimbo:id,name,code'])->latest('transaction_date')->latest('id')->paginate(25)->withQueryString(),
            'income' => (float) $totals->income,
            'expense' => (float) $totals->expense,
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->recordsForOwnUnit(), 403, 'Miamala hurekodiwa na Jimbo au Tawi husika pekee. Ngazi yako inaweza kuona tu.');

        return view('finance.create', [
            'preselectedTawi' => $request->integer('tawi_id') ?: null,
            'preselectedJimbo' => $request->integer('jimbo_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->recordsForOwnUnit(), 403, 'Miamala hurekodiwa na Jimbo au Tawi husika pekee. Ngazi yako inaweza kuona tu.');

        $data = $request->validate([
            'tawi_id' => ['nullable', 'integer'],
            'jimbo_id' => ['nullable', 'integer'],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'category' => ['required', 'string', 'max:80'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999999'],
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [], ['tawi_id' => 'tawi', 'jimbo_id' => 'jimbo', 'amount' => 'kiasi']);

        $tawi = ! empty($data['tawi_id']) ? Tawi::query()->with('jimbo')->find($data['tawi_id']) : null;
        $jimbo = ! $tawi && ! empty($data['jimbo_id']) ? Jimbo::query()->find($data['jimbo_id']) : null;

        if ($tawi) {
            if (! $tawi->is_active || ! $request->user()->ownsUnit($tawi)) {
                throw ValidationException::withMessages(['tawi_id' => 'Unaweza kurekodi miamala ya Tawi lako mwenyewe tu (ngazi nyingine zinaona tu).']);
            }
        } elseif ($jimbo) {
            if (! $jimbo->is_active || ! $request->user()->ownsUnit($jimbo)) {
                throw ValidationException::withMessages(['jimbo_id' => 'Unaweza kurekodi miamala ya Jimbo lako mwenyewe tu (ngazi nyingine zinaona tu).']);
            }
        } else {
            throw ValidationException::withMessages(['tawi_id' => 'Chagua Tawi au Jimbo (kama Jimbo halina Matawi) lililo ndani ya mamlaka yako.']);
        }

        $transaction = new FinancialTransaction($data);
        $transaction->tawi_id = $tawi?->id;
        $transaction->jimbo_id = $tawi ? $tawi->jimbo_id : $jimbo->id;
        $transaction->recorded_by = $request->user()->id;
        $transaction->save();

        $unitLabel = $tawi ? "Tawi {$tawi->name}" : "Jimbo {$jimbo->name}";
        $this->audit->log('finance.recorded', $transaction,
            "Muamala wa {$transaction->type} (TZS ".number_format((float) $transaction->amount, 2).") umerekodiwa kwa {$unitLabel}.");

        return redirect()->route('finance.index', $tawi ? ['tawi_id' => $tawi->id] : ['jimbo_id' => $jimbo->id])
            ->with('success', 'Muamala umerekodiwa.');
    }
}
