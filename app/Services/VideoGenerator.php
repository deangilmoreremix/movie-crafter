<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;

class VideoGenerator
{
    protected string $openaiKey;

    public function __construct()
    {
        $this->openaiKey = config('openai.key');
    }

    public function generateFromScript(string $script, string $style = 'cinematic'): array
    {
        RateLimiter::attempt('ai_video', 2, function () {}, 60);

        $response = Http::withToken($this->openaiKey)
            ->timeout(300)
            ->post('https://api.openai.com/v1/videos/generations', [
                'model' => 'gpt-4o',
                'prompt' => "Video: $style style. $script",
            ]);

        if ($response->failed()) {
            Log::error('Video generation failed', ['error' => $response->body()]);
            throw new \Exception('Video generation failed: ' . $response->body());
        }

        return $response->json();
    }

    public function generateFromImages(array $imageUrls): array
    {
        RateLimiter::attempt('ai_video', 2, function () {}, 60);

        $response = Http::withToken($this->openaiKey)
            ->timeout(300)
            ->post('https://api.openai.com/v1/videos/generations', [
                'model' => 'gpt-4o',
                'image_urls' => $imageUrls,
            ]);

        return $response->json();
    }
}
