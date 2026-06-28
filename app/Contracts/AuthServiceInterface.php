<?php

namespace App\Contracts;

interface AuthServiceInterface
{
    /**
     * Register a new user and return user data with token
     *
     * @param array $credentials
     * @return array
     */
    public function register(array $credentials): array;

    /**
     * Authenticate user and return JWT token
     *
     * @param array $credentials
     * @return string|null
     */
    public function login(array $credentials): ?string;

    /**
     * Validate JWT token
     *
     * @param string $token
     * @return bool
     */
    public function validateToken(string $token): bool;
}
