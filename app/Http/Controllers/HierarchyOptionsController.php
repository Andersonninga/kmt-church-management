<?php

namespace App\Http\Controllers;

use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\Tawi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON endpoints feeding the cascading Diocese → Jimbo → Tawi selector
 * (<x-org-selector>) used by membership, finance, user-assignment and any
 * future module. Results are live from the database and scoped to the user,
 * so newly registered units appear immediately.
 */
class HierarchyOptionsController extends Controller
{
    public function dioceses(Request $request): JsonResponse
    {
        return response()->json(
            Diocese::query()->visibleTo($request->user())->active()->orderBy('name')->get(['id', 'code', 'name'])
        );
    }

    public function majimbo(Request $request, Diocese $diocese): JsonResponse
    {
        return response()->json(
            Jimbo::query()->visibleTo($request->user())->active()
                ->where('majimbo.diocese_id', $diocese->id)
                ->orderBy('name')->get(['id', 'code', 'name'])
        );
    }

    public function tawis(Request $request, Jimbo $jimbo): JsonResponse
    {
        return response()->json(
            Tawi::query()->visibleTo($request->user())->active()
                ->where('tawis.jimbo_id', $jimbo->id)
                ->orderBy('name')->get(['id', 'code', 'name'])
        );
    }
}
