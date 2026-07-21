<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function user(Request $request)
    {
        return $request->user();
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        $user = User::where('username', $request->username)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'username' => ['Kredensial yang diberikan tidak cocok dengan data kami.'],
            ]);
        }

        if (!$user->is_active) {
            throw ValidationException::withMessages([
                'username' => ['Akun Anda tidak aktif. Silakan hubungi admin.'],
            ]);
        }

        $token = $user->createToken('wms-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'full_name' => $user->full_name,
                'role' => $user->role,
            ]
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Berhasil logout'
        ]);
    }

    public function redirectToGoogle()
    {
        $query = http_build_query([
            'client_id' => env('GOOGLE_CLIENT_ID'),
            'redirect_uri' => env('GOOGLE_REDIRECT_URI', url('/api/auth/google/callback')),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => csrf_token() ?: bin2hex(random_bytes(16)),
        ]);

        return redirect('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    }

    public function handleGoogleCallback(Request $request)
    {
        $code = $request->input('code');

        if (!$code) {
            return redirect(env('FRONTEND_URL', 'http://localhost:5173') . '/login?error=no_code_provided');
        }

        // Exchange code for token
        $response = \Illuminate\Support\Facades\Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id' => env('GOOGLE_CLIENT_ID'),
            'client_secret' => env('GOOGLE_CLIENT_SECRET'),
            'redirect_uri' => env('GOOGLE_REDIRECT_URI', url('/api/auth/google/callback')),
            'grant_type' => 'authorization_code',
            'code' => $code,
        ]);

        if ($response->failed()) {
            return redirect(env('FRONTEND_URL', 'http://localhost:5173') . '/login?error=token_exchange_failed');
        }

        $tokenData = $response->json();
        $accessToken = $tokenData['access_token'];

        // Get user profile from Google
        $userResponse = \Illuminate\Support\Facades\Http::withToken($accessToken)
            ->get('https://www.googleapis.com/oauth2/v3/userinfo');

        if ($userResponse->failed()) {
            return redirect(env('FRONTEND_URL', 'http://localhost:5173') . '/login?error=user_info_failed');
        }

        $googleUser = $userResponse->json();
        $email = $googleUser['email'];
        $name = $googleUser['name'] ?? $googleUser['given_name'] ?? 'Google User';
        $googleId = $googleUser['sub'] ?? null;

        if (!$email) {
            return redirect(env('FRONTEND_URL', 'http://localhost:5173') . '/login?error=email_not_provided');
        }

        // Find or create user
        $user = null;
        if ($googleId) {
            $user = User::where('google_id', $googleId)->first();
        }

        if (!$user) {
            $user = User::where('email', $email)->first();
            if ($user && $googleId) {
                $user->update(['google_id' => $googleId]);
            }
        }

        if (!$user) {
            // Generate unique username from email
            $username = strtolower(explode('@', $email)[0]);
            $baseUsername = $username;
            $counter = 1;
            while (User::where('username', $username)->exists()) {
                $username = $baseUsername . $counter;
                $counter++;
            }

            $user = User::create([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'username' => $username,
                'full_name' => $name,
                'email' => $email,
                'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(16)),
                'role' => 'operator',
                'is_active' => true,
                'google_id' => $googleId,
            ]);
        }

        if (!$user->is_active) {
            return redirect(env('FRONTEND_URL', 'http://localhost:5173') . '/login?error=account_inactive');
        }

        $token = $user->createToken('wms-token')->plainTextToken;

        $userPayload = urlencode(json_encode([
            'id' => $user->id,
            'username' => $user->username,
            'full_name' => $user->full_name,
            'role' => $user->role,
        ]));

        return redirect(env('FRONTEND_URL', 'http://localhost:5173') . "/auth/callback?token={$token}&user={$userPayload}");
    }
}

