<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class Supabase
{
    protected string $baseUrl;
    protected string $serviceRoleKey;

    public function __construct()
    {
        $this->baseUrl = config('services.supabase.url');
        $this->serviceRoleKey = config('services.supabase.service_role_key');
    }

    public function saveToStorage(string $bucket, string $path, $contents, string $type = 'image/png'): array
    {
        Storage::disk('supabase')->put($path, $contents, ['ContentType' => $type]);

        return ['path' => $path, 'bucket' => $bucket];
    }

    public function getSignedUrl(string $bucket, string $path): string
    {
        return Storage::disk('supabase')->temporaryUrl($path, now()->addHours(23));
    }

    public function query(string $table, array $params = []): array
    {
        $response = Http::withToken($this->serviceRoleKey)
            ->get("{$this->baseUrl}/rest/v1/{$table}", $params);

        return $response->json() ?? [];
    }

    public function insert(string $table, array $data): array
    {
        $response = Http::withToken($this->serviceRoleKey)
            ->post("{$this->baseUrl}/rest/v1/{$table}", $data);

        return $response->json() ?? [];
    }

    public function invokeFunction(string $function, array $payload): array
    {
        $response = Http::withToken($this->serviceRoleKey)
            ->post("{$this->baseUrl}/functions/v1/{$function}", $payload);

        return $response->json() ?? [];
    }
}
