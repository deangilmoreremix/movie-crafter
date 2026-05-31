<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CreativeDirector;
use App\Services\ImageGenerator;
use App\Services\SmartCRM;
use App\Services\VideoRemixPipeline;
use Illuminate\Http\Request;

class CreativeController extends Controller
{
    public function generateImage(Request $request, ImageGenerator $generator)
    {
        $validated = $request->validate([
            'prompt' => 'required|string',
            'type' => 'sometimes|string|in:general,photorealistic,illustration,concept_art,abstract',
            'options' => 'sometimes|array',
        ]);

        $method = $validated['type'] ?? 'textToImage';
        $result = $generator->{$method}($validated['prompt'], $validated['options'] ?? []);

        return response()->json(['result' => $result]);
    }

    public function generateMarketingAsset(Request $request, ImageGenerator $generator)
    {
        $validated = $request->validate([
            'type' => 'required|string|in:social_media,facebook,instagram,youtube_thumbnail,blog_cover',
            'data' => 'required|array',
        ]);

        $result = match($validated['type']) {
            'social_media' => $generator->socialMediaPost($validated['data']['prompt'], $validated['data']['platform'] ?? 'instagram'),
            'facebook' => $generator->facebookAd($validated['data']['product'], $validated['data']['audience']),
            'instagram' => $generator->instagramAd($validated['data']['product'], $validated['data']['audience']),
            'youtube_thumbnail' => $generator->youtubeThumbnail($validated['data']['title']),
            'blog_cover' => $generator->blogCover($validated['data']['topic']),
        };

        return response()->json(['result' => $result]);
    }

    public function generateBranding(Request $request, ImageGenerator $generator)
    {
        $validated = $request->validate([
            'type' => 'required|string|in:logo,logo_concepts',
            'brand' => 'required|string',
        ]);

        $result = match($validated['type']) {
            'logo' => $generator->logo($validated['brand']),
            'logo_concepts' => $generator->logoConcepts($validated['brand']),
        };

        return response()->json(['result' => $result]);
    }

    public function generateProduct(Request $request, ImageGenerator $generator)
    {
        $validated = $request->validate([
            'type' => 'required|string|in:mockup,photography',
            'product' => 'required|string',
        ]);

        $result = $generator->productMockup($validated['product']);

        return response()->json(['result' => $result]);
    }

    public function generateContent(Request $request, ImageGenerator $generator)
    {
        $validated = $request->validate([
            'type' => 'required|string|in:infographic',
            'topic' => 'required|string',
        ]);

        $result = $generator->infographic($validated['topic']);

        return response()->json(['result' => $result]);
    }

    public function generateStorytelling(Request $request, ImageGenerator $generator)
    {
        $validated = $request->validate([
            'type' => 'required|string|in:storyboard,comic,character_sheet',
            'content' => 'required|string',
        ]);

        $result = match($validated['type']) {
            'storyboard' => $generator->storyboard([$validated['content']]),
            'comic' => $generator->comicPanel($validated['content']),
            'character_sheet' => $generator->characterSheet($validated['content']),
        };

        return response()->json(['result' => $result]);
    }

    public function editImage(Request $request, ImageGenerator $generator)
    {
        $validated = $request->validate([
            'type' => 'required|string|in:remove_background,replace_background',
            'image_url' => 'required|string',
            'params' => 'sometimes|array',
        ]);

        $result = match($validated['type']) {
            'remove_background' => $generator->removeBackground($validated['image_url']),
            'replace_background' => $generator->replaceBackground($validated['image_url'], $validated['params']['background'] ?? ''),
        };

        return response()->json(['result' => $result]);
    }

    public function classifyCreative(Request $request, CreativeDirector $director)
    {
        $validated = $request->validate(['input' => 'required|string']);
        return response()->json($director->classifyRequest($validated['input']));
    }

    public function crmAssets(Request $request, SmartCRM $crm)
    {
        $validated = $request->validate(['lead_data' => 'required|array']);
        $result = $crm->generatePersonalizedAssets($validated['lead_data']);
        return response()->json(['result' => $result]);
    }

    public function remixPipeline(Request $request, VideoRemixPipeline $pipeline)
    {
        $validated = $request->validate(['movie_id' => 'required|exists:movies,id']);
        $movie = \App\Models\Movie::find($validated['movie_id']);
        $result = $pipeline->process($movie);
        return response()->json(['result' => $result]);
    }

    public function batchGenerate(Request $request, ImageGenerator $generator)
    {
        $validated = $request->validate(['prompts' => 'required|array|min:1|max:10']);
        $results = $generator->generateBatch($validated['prompts']);
        return response()->json(['results' => $results]);
    }
}
