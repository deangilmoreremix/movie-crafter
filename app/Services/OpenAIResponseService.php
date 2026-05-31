<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAIResponseService
{
    protected string $apiKey;
    protected string $baseUrl = 'https://api.openai.com/v1/responses';

    public function __construct()
    {
        $this->apiKey = config('openai.key');
    }

    public function createResponse(array $params): array
    {
        $params['store'] = true;

        $response = Http::withToken($this->apiKey)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->timeout(120)
            ->post($this->baseUrl, $params);

        if ($response->failed()) {
            Log::error('OpenAI Response API failed', ['error' => $response->body()]);
            throw new \Exception('OpenAI API error: ' . $response->body());
        }

        return $response->json();
    }

    public function continueResponse(string $responseId, string $input, array $tools = []): array
    {
        $params = [
            'model' => config('openai.model', 'gpt-5'),
            'input' => $input,
            'previous_response_id' => $responseId,
        ];

        if (!empty($tools)) {
            $params['tools'] = $tools;
        }

        return $this->createResponse($params);
    }

    public function getResponse(string $responseId): array
    {
        $response = Http::withToken($this->apiKey)
            ->get("{$this->baseUrl}/{$responseId}");

        if ($response->failed()) {
            Log::error('OpenAI Response retrieval failed', ['error' => $response->body()]);
            throw new \Exception('Failed to retrieve response: ' . $response->body());
        }

        return $response->json();
    }

    public function deleteResponse(string $responseId): bool
    {
        $response = Http::withToken($this->apiKey)
            ->delete("{$this->baseUrl}/{$responseId}");

        return $response->successful();
    }

    public function listResponses(int $limit = 10): array
    {
        $response = Http::withToken($this->apiKey)
            ->get($this->baseUrl, ['limit' => $limit]);

        if ($response->failed()) {
            Log::error('OpenAI Response list failed', ['error' => $response->body()]);
            throw new \Exception('Failed to list responses: ' . $response->body());
        }

        return $response->json();
    }
}
