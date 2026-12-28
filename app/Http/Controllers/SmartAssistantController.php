<?php

namespace App\Http\Controllers;

use App\Services\Payroll\SmartAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmartAssistantController extends Controller
{
    public function index(SmartAssistantService $assistant): View
    {
        $health = $assistant->healthCheck();
        $quickPrompts = $assistant->quickPrompts();

        return view('admin.assistant.index', compact('health', 'quickPrompts'));
    }

    public function ask(Request $request, SmartAssistantService $assistant): JsonResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'min:2', 'max:300'],
        ]);

        return response()->json(
            $assistant->ask($data['question'], $request->user())
        );
    }
}
