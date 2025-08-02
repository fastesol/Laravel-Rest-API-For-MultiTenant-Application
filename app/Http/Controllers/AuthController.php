<?php
namespace App\Http\Controllers;

use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResendVerificationRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

class AuthController extends Controller
{
    // Register a new user (no tenant assignment)
    public function register(RegisterRequest $request)
    {
        $data = $request->validated();
        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        // Send verification email with custom URL
        $user->sendEmailVerificationNotification();

        return response()->json([
            'success' => true,
            'message' => 'Registration successful. A verification email has been sent to your email address.',
            'data'    => [
                'user' => $user,
            ],
        ], 201);
    }

    // Login user (no tenant check)
    public function login(LoginRequest $request)
    {
        $data = $request->validated();
        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials',
            ], 401);
        }
        if (! $user->hasVerifiedEmail()) {
            return response()->json([
                'success' => false,
                'message' => 'Email address is not verified.',
                'data'    => [
                    'verified' => false,
                ],
            ], 403);
        }
        
        
        // Record last login time
        $previous_login_at = $user->last_login_at;
        $user->last_login_at = now();
        $user->save();
        
        $token = $user->createToken('api-token', ['*'])->plainTextToken;
        $user->last_login_at = $previous_login_at;

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'data'    => [
                'token' => $token,
                'user'  => $user,
            ],
        ], 200);
    }

    // Send password reset link (global)
    public function forgotPassword(ForgotPasswordRequest $request)
    {
        $data = $request->validated();
        $user = User::where('email', $data['email'])->first();
        if ($user) {
            $status = Password::sendResetLink(['email' => $data['email']]);
        }

        return response()->json([
            'success' => true,
            'message' => 'If the user is registered in our system, a password reset link will be sent to their email address.',
        ]);
    }

    // Reset password (global)
    public function resetPassword(ResetPasswordRequest $request)
    {
        $data = $request->validated();
        $user = User::where('email', $data['email'])->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
            ], 404);
        }

        $status = Password::reset(
            $data,
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->save();
                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Password has been reset successfully.',
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => __($status),
            ], 400);
        }
    }

    // Verify email
    public function verifyEmail(Request $request, $id, $hash)
    {
        $user = User::findOrFail($id);
        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid verification link.',
            ], 403);
        }
        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'success' => false,
                'message' => 'Email already verified.',
            ], 422);
        }
        $user->markEmailAsVerified();
        return response()->json([
            'success' => true,
            'message' => 'Email verified successfully.',
        ]);
    }

    // Resend verification email
    public function resendVerification(ResendVerificationRequest $request)
    {
        $data = $request->validated();
        $user = User::where('email', $data['email'])->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.',
            ], 404);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'success' => false,
                'message' => 'Email is already verified.',
            ], 422);
        }

        $user->sendEmailVerificationNotification();

        return response()->json([
            'success' => true,
            'message' => 'Verification email has been sent.',
        ]);
    }
}
