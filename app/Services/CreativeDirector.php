<?php

namespace App\Services;

class CreativeDirector
{
    protected AI $ai;
    protected ImageGenerator $imageGenerator;

    public function __construct(AI $ai, ImageGenerator $imageGenerator)
    {
        $this->ai = $ai;
        $this->imageGenerator = $imageGenerator;
    }

    public function classifyRequest(string $input): array
    {
        $response = $this->ai->continueConversation(
            'You are an AI Creative Director. Analyze the request and respond with ONLY the categorized intent and optimized prompt in JSON format.',
            $input,
            [["type" => "web_search_preview"]]
        );

        $content = $response['output_text'] ?? $this->extractOutputText($response);
        return json_decode($content, true) ?: $this->defaultClassification($input);
    }

    public function generateCreative(string $input, array $context = []): array
    {
        $classification = $this->classifyRequest($input);
        $results = [];

        $variants = $classification['variants'] ?? 1;

        for ($i = 0; $i < $variants; $i++) {
            $prompt = $this->buildPrompt($classification, $context);
            $results[] = $this->imageGenerator->generate($prompt, $classification['category'] ?? 'general');
        }

        return [
            'classification' => $classification,
            'images' => $results,
            'suggestions' => $this->generateSuggestions($classification)
        ];
    }

    protected function extractOutputText(array $response): string
    {
        if (isset($response['output']) && is_array($response['output'])) {
            foreach ($response['output'] as $item) {
                if (($item['type'] ?? '') === 'message' && isset($item['content'][0]['text'])) {
                    return $item['content'][0]['text'];
                }
            }
        }
        return '';
    }

    protected function buildPrompt(array $classification, array $context = []): string
    {
        $prompt = $classification['prompt'] ?? '';

        if (!empty($context['brand_colors'])) {
            $prompt .= ", brand colors: " . implode(', ', $context['brand_colors']);
        }

        if (!empty($classification['style_modifiers'])) {
            $prompt .= ", " . implode(', ', $classification['style_modifiers']);
        }

        return $prompt;
    }

    protected function generateSuggestions(array $classification): array
    {
        return [
            'next_steps' => $this->suggestNextSteps($classification),
            'variants_to_try' => $this->suggestVariants($classification),
        ];
    }

    protected function suggestNextSteps(array $classification): array
    {
        return match($classification['category'] ?? 'general') {
            'marketing' => ['Generate A/B variations', 'Create thumbnail version'],
            'branding' => ['Refine logo concept', 'Generate brand guide visuals'],
            'product' => ['Create lifestyle shot', 'Generate packaging design'],
            'storytelling' => ['Create character sheet', 'Design next scene'],
            default => ['Generate variations']
        };
    }

    protected function suggestVariants(array $classification): array
    {
        return [
            'minimal' => rtrim(($classification['prompt'] ?? '') . ', minimal, clean', ', '),
            'bold' => rtrim(($classification['prompt'] ?? '') . ', bold, vibrant', ', '),
            'professional' => rtrim(($classification['prompt'] ?? '') . ', professional', ', '),
        ];
    }

    protected function defaultClassification(string $input): array
    {
        return [
            'category' => 'general',
            'prompt' => $input,
            'variants' => 1,
            'style_modifiers' => []
        ];
    }

    public function generateCharacterSheet(string $description): array
    {
        return $this->generateCreative($description, ['category' => 'storytelling']);
    }

    public function generateStoryboardSequence(array $scenes): array
    {
        $results = [];
        foreach ($scenes as $i => $scene) {
            $results["scene_$i"] = $this->generateCreative("Storyboard frame: $scene", ['category' => 'storytelling']);
        }
        return $results;
    }
}
