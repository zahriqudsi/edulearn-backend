<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthController extends Controller
{
    public function login(Request $request) {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials. Please check your email and password.'], 401);
        }

        if ($user->status === 'Suspended') {
            return response()->json(['message' => 'Your account has been suspended.'], 403);
        }

        if ($user->status === 'Pending' && $user->role !== 'Admin') {
            return response()->json(['message' => 'Your account is pending admin approval.'], 403);
        }

        // Return token
        $token = $user->createToken('flutter-mobile-app')->plainTextToken;

        return response()->json([
            'message' => 'Welcome back, ' . $user->name . '!',
            'token' => $token,
            'user' => $user
        ]);
    }

    public function register(Request $request) {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
            'role' => 'required|in:Student,Teacher'
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'status' => 'Pending'
        ]);

        // Fire the Registered event to trigger email verification
        event(new \Illuminate\Auth\Events\Registered($user));

        return response()->json([
            'message' => 'Registration successful! Please check your email and wait for admin approval.',
            'user' => $user
        ], 201);
    }

    public function forgotPassword(Request $request) {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['message' => 'If this email is registered, we have sent a password reset link.'], 200);
        }

        $token = \Illuminate\Support\Str::random(60);
        \Illuminate\Support\Facades\DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => \Illuminate\Support\Facades\Hash::make($token), 'created_at' => now()]
        );

        // For this demo, we "send" the email by logging it.
        \Illuminate\Support\Facades\Log::info("Password Reset Token for {$user->email}: {$token}");

        return response()->json([
            'message' => 'A password reset link has been sent to your email address.',
        ]);
    }

    public function resetPassword(Request $request) {
        $request->validate([
            'email' => 'required|email',
            'token' => 'required',
            'password' => 'required|min:6|confirmed'
        ]);

        $record = \Illuminate\Support\Facades\DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$record || !\Illuminate\Support\Facades\Hash::check($request->token, $record->token)) {
            return response()->json(['message' => 'Invalid or expired token.'], 422);
        }

        $user = User::where('email', $request->email)->first();
        $user->update(['password' => \Illuminate\Support\Facades\Hash::make($request->password)]);

        \Illuminate\Support\Facades\DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return response()->json(['message' => 'Your password has been successfully reset!']);
    }

    public function resendVerification(Request $request) {
        if ($request->user()->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email is already verified.'], 400);
        }

        $request->user()->sendEmailVerificationNotification();
        
        return response()->json(['message' => 'Verification link sent! Please check your inbox.']);
    }

    public function verify(Request $request) {
        // 1. Check if the signature is valid
        if (!$request->hasValidSignature()) {
            return response()->json(["message" => "Invalid or expired verification link."], 403);
        }

        // 2. Find the user
        $user = User::findOrFail($request->route('id'));

        // 3. Mark as verified if not already
        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new \Illuminate\Auth\Events\Verified($user));
        }

        return "<h1>Email Verified!</h1><p>Your email has been successfully verified. You can now return to the EduLearn app and log in.</p>";
    }

    public function logout(Request $request) {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully. See you again soon!']);
    }
}
