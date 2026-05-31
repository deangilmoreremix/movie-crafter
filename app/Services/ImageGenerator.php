<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;

class ImageGenerator
{
    protected string $openaiKey;
    protected string $muapiKey;

    public function __construct()
    {
        $this->openaiKey = config('openai.key');
        $this->muapiKey = config("services.muapi.key", "d370ae6ecc87e99654ed2220fba0d1511224f41623867aedc2c2a0a06f15b208");
    }

    public function textToImage(string $prompt, array $options = []): array
    {
        return $this->generate($prompt, 'general', $options);
    }

    public function photorealistic(string $prompt, array $options = []): array
    {
        return $this->generate($prompt, 'photorealistic', $options);
    }

    public function illustration(string $prompt, array $options = []): array
    {
        return $this->generate($prompt, 'illustration', $options);
    }

    public function conceptArt(string $prompt, array $options = []): array
    {
        return $this->generate($prompt, 'concept_art', $options);
    }

    public function abstract(string $prompt, array $options = []): array
    {
        return $this->generate("Abstract art: $prompt", 'abstract', $options);
    }

    public function environment(string $prompt, array $options = []): array
    {
        return $this->generate("Environment: $prompt", 'environment', $options);
    }

    public function character(string $prompt, array $options = []): array
    {
        return $this->generate("Character design: $prompt", 'character', $options);
    }

    public function socialMediaPost(string $prompt, string $platform = 'instagram', array $options = []): array
    {
        return $this->generate("Social media post: $prompt, $platform style", 'social_media', $options);
    }

    public function facebookAd(string $product, string $audience, array $options = []): array
    {
        return $this->generate("Facebook ad: $product for $audience", 'marketing', $options);
    }

    public function instagramAd(string $product, string $audience, array $options = []): array
    {
        return $this->generate("Instagram ad: $product for $audience", 'marketing', $options);
    }

    public function youtubeThumbnail(string $title, string $channel = null, array $options = []): array
    {
        return $this->generate("YouTube thumbnail: $title", 'youtube_thumbnail', $options);
    }

    public function logo(string $brand, string $style = 'modern', array $options = []): array
    {
        return $this->generate("Logo design for $brand, $style style", 'logo', $options);
    }

    public function logoConcepts(string $brand, int $variants = 4, array $options = []): array
    {
        $results = [];
        for ($i = 0; $i < $variants; $i++) {
            $results[] = $this->logo($brand . " variant $i", $options);
        }
        return $results;
    }

    public function productMockup(string $product, array $options = []): array
    {
        return $this->generate("Product mockup: $product", 'product', $options);
    }

    public function infographic(string $topic, array $options = []): array
    {
        return $this->generate("Infographic about $topic", 'infographic', $options);
    }

    public function storyboard(array $scenes, string $style = 'sketch', array $options = []): array
    {
        $results = [];
        foreach ($scenes as $i => $scene) {
            $results["scene_$i"] = $this->generate("Storyboard $scene", 'storyboard', $options);
        }
        return $results;
    }

    public function comicPanel(string $scene, array $options = []): array
    {
        return $this->generate("Comic panel: $scene", 'comic', $options);
    }

    public function characterSheet(string $description): array
    {
        return [
            'portrait' => $this->generate("Portrait of $description", 'concept_art'),
            'full_body' => $this->generate("Full body of $description", 'concept_art'),
            'expressions' => $this->generate("Expressions for $description", 'concept_art'),
        ];
    }

    public function removeBackground(string $imageUrl): array
    {
        return $this->edit(['image' => $imageUrl, 'prompt' => 'Remove background', 'background' => 'transparent']);
    }

    public function replaceBackground(string $imageUrl, string $background): array
    {
        return $this->edit(['image' => $imageUrl, 'prompt' => "Replace background with $background"]);
    }

    public function edit(array $params): array
    {
        RateLimiter::attempt('ai_image_edit', 5, function () {}, 60);

        $response = Http::withToken($this->openaiKey)
            ->withHeaders(['Content-Type' => 'multipart/form-data'])
            ->timeout(120)
            ->post('https://api.openai.com/v1/images/edits', $params);

        if ($response->failed()) {
            Log::error('Image edit failed', ['error' => $response->body()]);
            throw new \Exception('Image edit failed: ' . $response->body());
        }

        return $response->json();
    }

    public function generate(string $prompt, string $type = 'general', array $options = []): array
    {
        $defaults = [
            'model' => 'dall-e-3',
            'quality' => 'standard',
            'size' => '1024x1024',
            'n' => 1,
        ];

        $options = array_merge($defaults, $options);
        $options['prompt'] = $this->enhancePrompt($prompt, $type);

        RateLimiter::attempt('ai_image', $options['n'] * 2, function () {}, 60);

        $response = Http::withToken($this->openaiKey)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->timeout(120)
            ->post('https://api.openai.com/v1/images/generations', $options);

        if ($response->failed()) {
            Log::error("Image generation failed", ['error' => $response->body()]);
            throw new \Exception('Image generation failed: ' . $response->body());
        }

        return $response->json();
    }

    protected function enhancePrompt(string $prompt, string $type): string
    {
        $style = match($type) {
            'photorealistic' => 'photorealistic, ultra-detailed',
            'illustration' => 'illustration, digital art',
            'concept_art' => 'concept art, detailed',
            'marketing' => 'marketing material, professional',
            'social_media' => 'social media style',
            'logo' => 'logo design, vector',
            'product' => 'product photography',
            'infographic' => 'infographic, data visualization',
            'storyboard' => 'storyboard sketch',
            default => ''
        };

        return $style ? "{$style}, {$prompt}" : $prompt;
    }

    public function generateBatch(array $prompts, string $type = 'general'): array
    {
        $results = [];
        foreach ($prompts as $prompt) {
            $results[] = $this->generate($prompt, $type);
        }
        return $results;
    }
}
