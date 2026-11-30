<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * @param  array{name:string,email:string,password:string,role:string,phone?:string|null}  $data
     * @return array{user: User, token: string}
     */
    public function register(array $data, string $deviceName = 'api'): array
    {
        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'phone' => $data['phone'] ?? null,
        ]);
        $user->role = UserRole::from($data['role']);
        $user->save();

        return ['user' => $user, 'token' => $user->createToken($deviceName)->plainTextToken];
    }

    /**
     * @return array{user: User, token: string}
     *
     * @throws ValidationException when the credentials are wrong
     * @throws AuthorizationException when the account is suspended
     */
    public function login(string $email, string $password, string $deviceName = 'api'): array
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (! $user->isActive()) {
            throw new AuthorizationException('Your account is suspended. Please contact support.');
        }

        return ['user' => $user, 'token' => $user->createToken($deviceName)->plainTextToken];
    }
}
