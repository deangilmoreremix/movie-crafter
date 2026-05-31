<?php

namespace App\Services;

class SmartCRM
{
    protected CreativeDirector $director;

    public function __construct(CreativeDirector $director)
    {
        $this->director = $director;
    }

    public function generatePersonalizedAssets(array $leadData, string $campaignType = 'welcome'): array
    {
        $prompts = match($campaignType) {
            'welcome' => [
                "Welcome email header for {$leadData['company'] ?? 'brand'}",
                "Personalized landing page for {$leadData['contact_name'] ?? 'lead'}",
            ],
            'followup' => ["Follow-up graphic for {$leadData['product'] ?? 'product'}"],
            'proposal' => ["Proposal visual for {$leadData['company'] ?? 'company'}"],
            default => ["Professional asset for {$leadData['company'] ?? 'business'}"]
        };

        $results = [];
        foreach ($prompts as $prompt) {
            $results[] = $this->director->generateCreative($prompt);
        }

        return $results;
    }
}
