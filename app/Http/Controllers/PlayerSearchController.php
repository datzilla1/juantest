<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlayerSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user()->isStaff(), 403);
        $prefix = trim((string) $request->query('prefix', ''));
        if ($prefix === '') return response()->json([]);
        return response()->json(User::query()->where('name', 'like', $prefix.'%')->orWhere('riot_id', 'like', $prefix.'%')->orderByRaw('LOWER(name) asc')->orderBy('id')->limit(10)->get(['id', 'name', 'riot_id', 'region']));
    }
}
