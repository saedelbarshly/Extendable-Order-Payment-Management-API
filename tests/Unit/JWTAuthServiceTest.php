<?php

namespace Tests\Unit;

use App\Contracts\AuthServiceInterface;
use App\Models\User;
use App\Services\JWTAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class JWTAuthServiceTest extends TestCase
{
    use RefreshDatabase;

    protected AuthServiceInterface $authService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authService = new JWTAuthService();
    }

    public function test_register_creates_user_and_returns_token(): void
    {
        $credentials = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
        ];

        $result = $this->authService->register($credentials);

        // Assert user is returned
        $this->assertArrayHasKey('user', $result);
        $this->assertArrayHasKey('token', $result);
        $this->assertInstanceOf(User::class, $result['user']);
        $this->assertIsString($result['token']);

        // Assert user is in database
        $this->assertDatabaseHas('users', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Assert token is valid
        $this->assertTrue($this->authService->validateToken($result['token']));
    }

    public function test_login_with_valid_credentials_returns_token(): void
    {
        // Create a user
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password123'),
        ]);

        $credentials = [
            'email' => 'test@example.com',
            'password' => 'password123',
        ];

        $token = $this->authService->login($credentials);

        $this->assertNotNull($token);
        $this->assertIsString($token);
        $this->assertTrue($this->authService->validateToken($token));
    }

    public function test_login_with_invalid_credentials_returns_null(): void
    {
        // Create a user
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password123'),
        ]);

        $credentials = [
            'email' => 'test@example.com',
            'password' => 'wrongpassword',
        ];

        $token = $this->authService->login($credentials);

        $this->assertNull($token);
    }

    public function test_login_with_nonexistent_user_returns_null(): void
    {
        $credentials = [
            'email' => 'nonexistent@example.com',
            'password' => 'password123',
        ];

        $token = $this->authService->login($credentials);

        $this->assertNull($token);
    }

    public function test_validate_token_with_valid_token_returns_true(): void
    {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);

        $isValid = $this->authService->validateToken($token);

        $this->assertTrue($isValid);
    }

    public function test_validate_token_with_invalid_token_returns_false(): void
    {
        $invalidToken = 'invalid.token.string';

        $isValid = $this->authService->validateToken($invalidToken);

        $this->assertFalse($isValid);
    }
}
