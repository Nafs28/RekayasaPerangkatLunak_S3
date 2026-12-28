<?php

namespace App\Http\Controllers;

use App\Services\Payment\WebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function __construct(
        private readonly WebhookService $webhookService,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();
        $headers = collect($request->headers->all())
            ->map(fn ($vals) => is_array($vals) ? ($vals[0] ?? '') : $vals)
            ->all();

        $driver = $request->header('X-Webhook-Driver') ?: null;
        $result = $this->webhookService->handle($payload, $headers, $driver);

        return response()->json($result['body'], $result['http_status']);
    }
}
