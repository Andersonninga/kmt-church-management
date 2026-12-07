<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAuditLogs');

        $logs = AuditLog::query()
            ->with('user:id,name')
            ->when($request->filled('action'), fn (Builder $q) => $q->where('action', 'like', $request->input('action').'%'))
            ->when($request->filled('q'), fn (Builder $q) => $q->where('description', 'like', '%'.$request->input('q').'%'))
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        return view('audit.index', ['logs' => $logs]);
    }
}
