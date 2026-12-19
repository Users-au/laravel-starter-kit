<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Usersau\UsersauLaravelClient\Management\UserManagementClient;

class UserManagementTest extends TestCase
{
    public function test_the_starter_resolves_a_management_client_with_dedicated_credentials(): void
    {
        config([
            'services.usersau.client_id' => 'sign-in-fixture',
            'usersau.management' => [
                'host' => 'https://identity.example.test',
                'client_id' => 'management-fixture',
                'client_secret' => 'fixture-secret',
            ],
        ]);
        Http::fake([
            'https://identity.example.test/oauth/token' => Http::response([
                'access_token' => 'fixture-token', 'token_type' => 'Bearer', 'expires_in' => 3600,
            ]),
            'https://identity.example.test/api/management/v1/users' => Http::response(['data' => [], 'next_cursor' => null]),
        ]);

        $users = app(UserManagementClient::class);
        self::assertSame(['data' => [], 'next_cursor' => null], $users->listUsers());
        Http::assertSent(fn (Request $request) => $request->url() === 'https://identity.example.test/oauth/token'
            && $request['client_id'] === 'management-fixture' && $request['scope'] === 'users:read');
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/api/management/v1/users')
            && $request->hasHeader('Authorization', 'Bearer fixture-token'));
    }
}
