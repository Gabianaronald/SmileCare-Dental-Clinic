<?php

namespace App\Http\Controllers;

use App\Services\JsonStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private JsonStorageService $jsonStorage;

    public function __construct(JsonStorageService $jsonStorage)
    {
        $this->jsonStorage = $jsonStorage;
    }

    // Display login page
    public function showLogin()
    {
        return view('login');
    }

    // Display registration page
    public function showRegister()
    {
        return view('register');
    }

    // Register a new patient
    public function register(Request $request)
    {
        // Normalize name and email
        $request->merge([
            'name' => is_string($request->input('name'))
                ? trim($request->input('name'))
                : $request->input('name'),

            'email' => is_string($request->input('email'))
                ? Str::lower(trim($request->input('email')))
                : $request->input('email'),
        ]);

        // Limit repeated registration attempts
        $registrationKey = 'register|' . $request->ip();

        if (RateLimiter::tooManyAttempts($registrationKey, 3)) {
            $seconds = RateLimiter::availableIn($registrationKey);

            return back()
                ->withErrors([
                    'email' => "Too many registration attempts. Try again in {$seconds} seconds.",
                ])
                ->withInput($request->only('name', 'email'));
        }

        // Count this registration attempt
        RateLimiter::hit($registrationKey, 3600);

        // Validate registration information
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'min:2',
                'max:255',
                'regex:/^[\pL\pM\s.\'-]+$/u',
            ],
            'email' => 'required|string|email|max:255',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // Add the new user using JsonStorageService
        $result = $this->jsonStorage->updateArray(
            'users.json',
            function (array &$users) use ($data) {

                // Check for duplicate email
                foreach ($users as $user) {
                    if (
                        is_array($user) &&
                        Str::lower(trim((string) ($user['email'] ?? '')))
                            === $data['email']
                    ) {
                        return ['duplicate' => true];
                    }
                }

                // Generate the next user ID
                $ids = array_map(
                    fn ($user) => (int) ($user['id'] ?? 0),
                    array_filter($users, 'is_array')
                );

                $nextId = (empty($ids) ? 0 : max($ids)) + 1;

                // Create patient account
                $newUser = [
                    'id' => $nextId,
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => Hash::make($data['password']),
                    'role' => 'patient',
                ];

                $users[] = $newUser;

                return [
                    'duplicate' => false,
                    'user' => $newUser,
                ];
            }
        );

        if ($result['duplicate']) {
            return back()
                ->withErrors([
                    'email' => 'Email already registered.',
                ])
                ->withInput($request->only('name', 'email'));
        }

        $newUser = $result['user'];

        // Create secure patient session
        $request->session()->regenerate();

        $request->session()->put([
            'user_id' => $newUser['id'],
            'user_name' => $newUser['name'],
            'user_role' => 'patient',
        ]);

        // Redirect newly registered patient to dashboard
        return redirect()->route('patient.dashboard');
    }

    // Login user
    public function login(Request $request)
    {
        // Normalize email
        $request->merge([
            'email' => is_string($request->input('email'))
                ? Str::lower(trim($request->input('email')))
                : $request->input('email'),
        ]);

        $data = $request->validate([
            'email' => 'required|string|email|max:255',
            'password' => 'required|string',
        ]);

        // Limit repeated failed login attempts
        $key = Str::lower($data['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            return back()
                ->withErrors([
                    'email' => "Too many login attempts. Try again in {$seconds} seconds.",
                ])
                ->withInput($request->only('email'));
        }

        // Read users using JsonStorageService
        $users = $this->jsonStorage->readArray('users.json');

        foreach ($users as $user) {

            if (!is_array($user)) {
                continue;
            }

            // Validate the stored user record
            if (
                !isset($user['id']) ||
                !is_int($user['id']) ||
                !isset($user['password']) ||
                !is_string($user['password'])
            ) {
                continue;
            }

            // Accept only valid account roles
            $role = $user['role'] ?? null;

            if (!in_array($role, ['admin', 'patient'], true)) {
                continue;
            }

            $storedEmail = Str::lower(
                trim((string) ($user['email'] ?? ''))
            );

            if (
                $storedEmail === $data['email'] &&
                Hash::check(
                    $data['password'],
                    $user['password']
                )
            ) {
                // Reset failed login attempts
                RateLimiter::clear($key);

                // Prevent session fixation
                $request->session()->regenerate();

                $request->session()->put([
                    'user_id' => $user['id'],
                    'user_name' => $user['name'] ?? 'Patient',
                    'user_role' => $role,
                ]);

                // Redirect based on account role
                if ($role === 'admin') {
                    return redirect()->route('admin.dashboard');
                }

                // Redirect patient to dashboard
                return redirect()->intended(
                    route('patient.dashboard')
                );
            }
        }

        // Record failed login attempt
        RateLimiter::hit($key, 60);

        return back()
            ->withErrors([
                'email' => 'Invalid email or password.',
            ])
            ->withInput($request->only('email'));
    }

    // Logout user
    public function logout(Request $request)
    {
        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
