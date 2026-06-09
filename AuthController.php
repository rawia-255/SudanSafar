<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * POST /api/v1/auth/register
     * Register a new user or company.
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'             => 'required|string|max:255',
            'email'            => 'required|email|unique:users,email',
            'phone'            => 'required|string|max:20',
            'password'         => ['required', 'confirmed', Password::min(6)],
            'role'             => 'sometimes|in:user,company',
            'company_name'     => 'required_if:role,company|string|max:255',
            'company_license'  => 'required_if:role,company|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $role = $request->role ?? 'user';

        $user = User::create([
            'name'             => $request->name,
            'email'            => $request->email,
            'phone'            => $request->phone,
            'password'         => Hash::make($request->password),
            'role'             => $role,
            'status'           => $role === 'company' ? 'inactive' : 'active', // companies need admin approval
            'company_name'     => $request->company_name,
            'company_license'  => $request->company_license,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'status'  => true,
            'message' => $role === 'company'
                ? 'Company registered successfully. Waiting for admin approval.'
                : 'User registered successfully.',
            'data' => [
                'user'         => $this->userResource($user),
                'access_token' => $token,
                'token_type'   => 'Bearer',
            ],
        ], 201);
    }

    /**
     * POST /api/v1/auth/login
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
           // تأكدي إن المتغير اسمه $user أو حسب ما هو معرف عندك فوق في الدالة
return response()->json([
    'status'  => true,
    'message' => 'تم تسجيل الدخول بنجاح',
    'token'   => $token, // أو اسم متغير التوكن عندك
    'user'    => $user,  // السطر ده هو السحر اللي حيخلي الفرونت آند يشوف كلمة user.role طوالي!
]);
        }

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'status'  => false,
                'message' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.',
            ], 401);
        }

        if ($user->status === 'blocked') {
            return response()->json([
                'status'  => false,
                'message' => 'تم تعطيل حسابك. يرجى التواصل مع الدعم.',
            ], 403);
        }

        if ($user->status === 'inactive') {
            return response()->json([
                'status'  => false,
                'message' => 'حسابك في انتظار الموافقة من الإدارة.',
            ], 403);
        }

        // Revoke old tokens and issue new one
        $user->tokens()->delete();
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'status'  => true,
            'message' => 'تم تسجيل الدخول بنجاح.',
            'data'    => [
                'user'         => $this->userResource($user),
                'access_token' => $token,
                'token_type'   => 'Bearer',
            ],
        ]);
    }

    /**
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status'  => true,
            'message' => 'تم تسجيل الخروج بنجاح.',
        ]);
    }

    /**
     * POST /api/v1/auth/forgot-password
     * In production, send OTP via SMS. Here we return a mock token.
     */
    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'phone' => 'sometimes|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        // Always return success to prevent email enumeration
        return response()->json([
            'status'  => true,
            'message' => 'إذا كان الحساب موجوداً، سيتم إرسال رابط إعادة تعيين كلمة المرور.',
        ]);
    }

    /**
     * POST /api/v1/auth/reset-password
     */
    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'token'    => 'required|string',
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // In production: validate password reset token from DB
        $user = User::where('email', $request->email)->first();

        if (! $user) {
            return response()->json([
                'status'  => false,
                'message' => 'المستخدم غير موجود.',
            ], 404);
        }

        $user->update(['password' => Hash::make($request->password)]);
        $user->tokens()->delete();

        return response()->json([
            'status'  => true,
            'message' => 'تم تغيير كلمة المرور بنجاح. يرجى تسجيل الدخول.',
        ]);
    }

    // -------------------------------------------------------
    // Helper
    // -------------------------------------------------------
    private function userResource(User $user): array
    {
        return [
            'id'           => $user->id,
            'name'         => $user->name,
            'email'        => $user->email,
            'phone'        => $user->phone,
            'role'         => $user->role,
            'status'       => $user->status,
            'company_name' => $user->company_name,
        ];
    }
}
