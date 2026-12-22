<?php

use App\Models\User;

it('issues a token for valid credentials', function () {
    $user = User::factory()->create(['email' => 'analyst@example.com']);

    $response = $this->postJson('/api/v1/auth/tokens', [
        'email' => 'analyst@example.com',
        'password' => 'password',
        'device_name' => 'tests',
    ]);

    $response->assertCreated()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.email', 'analyst@example.com');

    expect($response->json('token'))->toBeString()
        ->and($user->tokens()->count())->toBe(1);
});

it('rejects invalid credentials with 422', function () {
    User::factory()->create(['email' => 'analyst@example.com']);

    $this->postJson('/api/v1/auth/tokens', [
        'email' => 'analyst@example.com',
        'password' => 'wrong-password',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

it('returns 401 when no token is provided', function () {
    $this->getJson('/api/v1/me')->assertUnauthorized();
});

it('returns the authenticated user for a valid token', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.email', $user->email)
        ->assertJsonPath('data.role', $user->role->value);
});

it('revokes the current token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('tests')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson('/api/v1/auth/tokens/current')
        ->assertNoContent();

    expect($user->tokens()->count())->toBe(0);
});
