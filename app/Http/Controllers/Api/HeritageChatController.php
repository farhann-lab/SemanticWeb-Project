<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GeminiHeritageRouter;
use App\Services\HeritageChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class HeritageChatController extends Controller
{
    public function __invoke(Request $request, GeminiHeritageRouter $gemini, HeritageChatService $chat): JsonResponse
    {
        $input = $request->validate(['message' => 'required|string|max:500']);
        $call = $gemini->choose($input['message']);

        try {
            return response()->json($chat->answer($call));
        } catch (RuntimeException $e) {
            Log::warning('Chat gagal membaca dataset.', ['exception' => $e::class]);
            return response()->json(['message' => 'Dataset belum dapat dibaca. Periksa Fuseki dan FUSEKI_ENDPOINT.'], 503);
        }
    }
}