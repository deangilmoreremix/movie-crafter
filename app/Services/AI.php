<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;

class AI
{
    protected string $muapiKey;
    protected string $zepKey;

    public function __construct()
    {
        $this->muapiKey = config("services.muapi.key", "d370ae6ecc87e99654ed2220fba0d1511224f41623867aedc2c2a0a06f15b208");
        $this->zepKey = config("services.zep.key", "z_1dWlkIjoiMmI3ODcyNzEtNjUxYi00OTRlLWE4MzktZDU4YTJlODNhMjAzIn0.0fTN49DyBhFNGpg_Di1TaWMekBEUHQskMXj3HQ0q8YGU55GOXGARmkNSVhTA1shs5BaidUEEGCafZqGzfbVnkg");
    }

    public function prompt($title, $genre, $description, $previousResponseId = null): array
    {
        RateLimiter::attempt('openai_prompt', 10, function () {}, 60);

        $reasoningEffort = $this->getReasoningEffortForGenre($genre);
        $verbosity = strlen($description) > 200 ? 'high' : 'medium';

        $input = "Title: `$title`\nGenre: `$genre`\nDescription: `$description`";

        $params = [
            "model" => "gpt-5",
            "input" => $input,
            "instructions" => config("openai.system_prompt"),
            "reasoning" => ["effort" => $reasoningEffort],
            "text" => ["verbosity" => $verbosity],
            "tools" => [["type" => "web_search_preview"], ["type" => "image_generation"]],
            "max_output_tokens" => 4000,
        ];

        if ($previousResponseId) {
            $params["previous_response_id"] = $previousResponseId;
        }

        $response = Http::withToken(config('openai.key'))
            ->withHeaders(['Content-Type' => 'application/json'])
            ->timeout(120)
            ->post('https://api.openai.com/v1/responses', $params);

        if ($response->failed()) {
            Log::error('OpenAI prompt failed', ['error' => $response->body()]);
            throw new \Exception('OpenAI API error: ' . $response->body());
        }

        return $response->json();
    }

    public function continueConversation(string $responseId, string $input, array $tools = []): array
    {
        RateLimiter::attempt('openai_prompt', 10, function () {}, 60);

        $params = [
            "model" => "gpt-5",
            "input" => $input,
            "previous_response_id" => $responseId,
            "max_output_tokens" => 4000,
        ];

        if (!empty($tools)) {
            $params["tools"] = $tools;
        }

        $response = Http::withToken(config('openai.key'))
            ->withHeaders(['Content-Type' => 'application/json'])
            ->timeout(120)
            ->post('https://api.openai.com/v1/responses', $params);

        if ($response->failed()) {
            Log::error('OpenAI continue failed', ['error' => $response->body()]);
            throw new \Exception('OpenAI API error: ' . $response->body());
        }

        return $response->json();
    }

    public function getReasoningEffortForGenre($genre): string
    {
        $complexGenres = ['mystery', 'thriller', 'drama', 'fantasy'];
        return in_array(strtolower($genre), $complexGenres) ? 'high' : 'medium';
    }

    public function generateStoryboardImage($shortDescription, $storyboardDescription): array
    {
        RateLimiter::attempt('openai_image', 5, function () {}, 60);

        $response = Http::withToken(config('openai.key'))
            ->timeout(60)
            ->post('https://api.openai.com/v1/images/generations', [
                'model' => 'dall-e-3',
                'prompt' => "Movie storyboard sketch. Black and white. Movie: $shortDescription. Scene: $storyboardDescription.",
                'n' => 1,
                'size' => '1024x1024',
                'response_format' => 'url',
            ]);

        if ($response->failed()) {
            Log::error('Image generation failed', ['error' => $response->body()]);
            throw new \Exception('Image generation failed: ' . $response->body());
        }

        return $response->json();
    }
}
