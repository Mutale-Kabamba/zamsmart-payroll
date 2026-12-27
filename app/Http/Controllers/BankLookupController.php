<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\BankBranch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class BankLookupController extends Controller
{
    /** List the 17 active BOZ institutions with Bank Code, SWIFT/BIC & default sort code. */
    public function banks(): JsonResponse
    {
        $banks = Cache::remember('boz:banks:list:v2', 3600, function () {
            return Bank::query()
                ->where('is_active', true)
                ->orderByRaw("CASE WHEN category = 'commercial_bank' THEN 0 ELSE 1 END")
                ->orderBy('short_name')
                ->get(['id', 'short_name', 'name', 'category', 'bank_code', 'swift_code', 'default_sort_code', 'notes']);
        });

        return response()->json($banks);
    }

    /** Search ONLY the selected bank's branches by branch name, town, province, or sort code. */
    public function branches(Request $request): JsonResponse
    {
        $rawBank = trim((string) $request->query('bank', ''));
        $query = trim((string) $request->query('q', ''));
        if ($rawBank === '') {
            return response()->json(['bank' => null, 'branches' => []]);
        }

        $canonical = Bank::canonicalName($rawBank);
        $bank = Bank::query()
            ->where('short_name', $canonical)
            ->orWhere('name', $rawBank)
            ->first();

        if (! $bank) {
            return response()->json(['bank' => null, 'branches' => []]);
        }

        $branches = Cache::remember("boz:bank:{$bank->id}:branches:v2", 3600, function () use ($bank) {
            return BankBranch::query()
                ->where('bank_id', $bank->id)
                ->orderByRaw('CASE WHEN sort_code IS NOT NULL THEN 0 ELSE 1 END')
                ->orderBy('town')
                ->orderBy('name')
                ->get(['id', 'name', 'town', 'province', 'sort_code'])
                ->toArray();
        });

        if ($query !== '') {
            $needle = strtolower($query);
            $branches = array_values(array_filter($branches, fn (array $b) =>
                str_contains(strtolower($b['name']), $needle)
                || str_contains(strtolower((string) $b['town']), $needle)
                || str_contains(strtolower((string) $b['province']), $needle)
                || str_contains(strtolower((string) ($b['sort_code'] ?? '')), $needle)
            ));
        }

        // Keep backwards compatibility if a caller expects an array? Return clean object when ?meta=1, else array
        if ($request->boolean('meta')) {
            return response()->json([
                'bank' => [
                    'short_name' => $bank->short_name,
                    'name' => $bank->name,
                    'bank_code' => $bank->bank_code,
                    'swift_code' => $bank->swift_code,
                    'default_sort_code' => $bank->default_sort_code,
                    'notes' => $bank->notes,
                ],
                'branches' => array_slice($branches, 0, 30),
            ]);
        }

        return response()->json(array_slice($branches, 0, 30));
    }
}
