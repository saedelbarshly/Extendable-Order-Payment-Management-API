<?php

namespace App\Services;

use App\Contracts\AuthServiceInterface;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;

class JWTAuthService implements AuthServiceInterface
{
    /**
     * Register a new user and return user data with token
     *
     * @param array $credentials
     * @return array
     */
    public function register(array $credentials): array
    {
        // Create the user
        $user = User::create([
            'name' => $credentials['name'],
            'email' => $credentials['email'],
            'password' => Hash::make($credentials['password']),
        ]);

        // Generate JWT token for the newly registered user
        $token = JWTAuth::fromUser($user);

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Authenticate user and return JWT token
     *
     * @param array $credentials
     * @return string|null
     */
    public function login(array $credentials): ?string
    {
        try {
            // Attempt to authenticate and generate token
            if (!$token = JWTAuth::attempt($credentials)) {
                return null;
            }

            return $token;
        } catch (JWTException $e) {
            return null;
        }
    }

    /**
     * Validate JWT token
     *
     * @param string $token
     * @return bool
     */
    public function validateToken(string $token): bool
    {
        try {
            JWTAuth::setToken($token)->authenticate();
            return true;
        } catch (JWTException $e) {
            return false;
        }
    }
}
