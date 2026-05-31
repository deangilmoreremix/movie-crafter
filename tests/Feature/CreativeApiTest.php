<?php

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->token = ApiToken::generate('test-token');
});

it('generates images via core endpoint', function () {
    $response = $this->postJson('/api/creative/generate', [
        'prompt' => 'A test image',
        'type' => 'general',
    ], ['x-api-token' => $this->token->token]);

    $response->assertStatus(200);
});

it('validates required prompt field', function () {
    $response = $this->postJson('/api/creative/generate', [], ['x-api-token' => $this->token->token]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('prompt');
});

it('requires API token', function () {
    $response = $this->postJson('/api/creative/generate', [
        'prompt' => 'Test',
    ]);

    $response->assertStatus(401);
});

it('generates marketing assets', function () {
    $response = $this->postJson('/api/creative/marketing/generate', [
        'type' => 'social_media',
        'data' => ['prompt' => 'Test social post', 'platform' => 'instagram'],
    ], ['x-api-token' => $this->token->token]);

    $response->assertStatus(200);
});

it('generates branding assets', function () {
    $response = $this->postJson('/api/creative/branding/generate', [
        'type' => 'logo',
        'brand' => 'TestBrand',
    ], ['x-api-token' => $this->token->token]);

    $response->assertStatus(200);
});

it('generates product assets', function () {
    $response = $this->postJson('/api/creative/product/generate', [
        'type' => 'mockup',
        'product' => 'Test Product',
    ], ['x-api-token' => $this->token->token]);

    $response->assertStatus(200);
});

it('generates content assets', function () {
    $response = $this->postJson('/api/creative/content/generate', [
        'type' => 'infographic',
        'topic' => 'Test Topic',
    ], ['x-api-token' => $this->token->token]);

    $response->assertStatus(200);
});

it('batch generates images', function () {
    $response = $this->postJson('/api/creative/batch', [
        'prompts' => ['Prompt 1', 'Prompt 2'],
        'type' => 'general',
    ], ['x-api-token' => $this->token->token]);

    $response->assertStatus(200);
    $response->assertJsonStructure(['results']);
});

it('validates batch limit', function () {
    $response = $this->postJson('/api/creative/batch', [
        'prompts' => array_fill(0, 15, 'prompt'),
    ], ['x-api-token' => $this->token->token]);

    $response->assertStatus(422);
});

it('handles rate limiting', function () {
    // Set rate limit to 2 for testing
    $this->token->update(['rate_limit' => 2]);

    $this->postJson('/api/creative/generate', ['prompt' => 'Test 1'], ['x-api-token' => $this->token->token]);
    $this->postJson('/api/creative/generate', ['prompt' => 'Test 2'], ['x-api-token' => $this->token->token]);

    $response = $this->postJson('/api/creative/generate', ['prompt' => 'Test 3'], ['x-api-token' => $this->token->token]);

    $response->assertStatus(429);
});
