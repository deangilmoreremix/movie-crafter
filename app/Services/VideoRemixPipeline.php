<?php

namespace App\Services;

use App\Models\Movie;

class VideoRemixPipeline
{
    protected AI $ai;
    protected CreativeDirector $director;
    protected VideoGenerator $video;

    public function __construct(AI $ai, CreativeDirector $director, VideoGenerator $video)
    {
        $this->ai = $ai;
        $this->director = $director;
        $this->video = $video;
    }

    public function process(Movie $movie): array
    {
        return [
            'script_analysis' => $this->analyzeScript($movie),
            'storyboard_images' => $this->generateStoryboardImages($movie),
            'video_generation' => $this->generateVideo($movie),
        ];
    }

    protected function analyzeScript(Movie $movie): array
    {
        $answer = $movie->answers()->first();
        return $answer ? [
            'scenario' => $answer->scenario,
            'scenes' => $answer->story_boards,
        ] : [];
    }

    protected function generateStoryboardImages(Movie $movie): array
    {
        $answer = $movie->answers()->first();
        $images = [];

        foreach ($answer->story_boards ?? [] as $i => $scene) {
            $images["scene_$i"] = $this->director->generateCreative("Storyboard: $scene");
        }

        return $images;
    }

    protected function generateVideo(Movie $movie): array
    {
        $storyboards = $movie->storyBoards()->get();
        $urls = $storyboards->map(fn($sb) => $sb->getSignedUrl() ?? '')->toArray();
        return $this->video->generateFromImages($urls);
    }
}
