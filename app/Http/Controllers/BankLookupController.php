<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\BankBranch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class BankLookupController extends Controller
{
    /** List the 17 active BOZ institutions (15 Commercial Banks + Natsave + ZNBS). */
    public function banks(): JsonResponse
    {
        $banks = Cache::remember('boz:banks:list', 3600, function () {
            return Bank::query()
                ->where('is_active', true)
                ->orderByRaw("CASE WHEN category = 'commercial_bank' THEN 0 ELSE 1 END")
                ->orderBy('short_name')
                ->get(['id', 'short_name', 'name', 'category']);
        });

        return response()->json($banks);
    }

    /** Search ONLY the selected bank's branches by branch name, town, or province. */
    public function branches(Request $request): JsonResponse
    {
        $rawBank = trim((string) $request->query('bank', ''));
        $query = trim((string) $request->query('q', ''));
        if ($rawBank === '') {
            return response()->json([]);
        }

        $canonical = Bank::canonicalName($rawBank);
        $bank = Bank::query()
            ->where('short_name', $canonical)
            ->orWhere('name', $rawBank)
            ->first();

        if (! $bank) {
            return response()->json([]);
        }

        $branches = Cache::remember("boz:bank:{$bank->id}:branches", 3600, function () use ($bank) {
            return BankBranch::query()
                ->where('bank_id', $bank->id)
                ->orderBy('town')
                ->orderBy('name')
                ->get(['id', 'name', 'town', 'province'])
                ->toArray();
        });

        if ($query !== '') {
            $needle = strtolower($query);
            $branches = array_values(array_filter($branches, fn (array $b) =>
                str_contains(strtolower($b['name']), $needle)
                || str_contains(strtolower((string) $b['town']), $needle)
                || str_contains(strtolower((string) $b['province']), $needle)
            ));
        }

        return response()->json(array_slice($branches, 0, 25));
    }
}
