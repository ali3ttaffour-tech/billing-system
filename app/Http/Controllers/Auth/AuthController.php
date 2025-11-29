<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\CodeValidationMail;
use App\Mail\CodePasswordResetMail;
use App\Models\User;
use Illuminate\Http\Request;
use App\Mail\WelcomeMail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Zxing\QrReader;

class AuthController extends Controller
{
  public function register(Request $request)
{
    try {
        $user = Auth::user();

             /** @var \App\Models\User $user */
        if (!$user || !$user->hasRole('owner')) {
            return response()->json([
                'error' => true,
                'message' => 'Only the owner can register new users.',
            ], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|max:255|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:admin,employee',
            'institute_id' => 'required|exists:institutes,id',
            'phone' => 'required|string|regex:/^09[0-9]{8}$/|unique:users',
        ]);

        $barcode = uniqid('barcode_');

        // $barcodeImageName = $barcode . '.png';
       // $barcodePath = 'barcode_image/' . $barcodeImageName;
    
      
      // QrCode::format('png')->size(200)->generate($barcode, public_path('storage/' . $barcodePath));

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'institute_id' => $request->institute_id,
            'phone' => $request->phone,
            'barcode' => $barcode,
        ]);

        $user->assignRole($request->role);
       //Mail::to($user->email)->send(new WelcomeMail($user));

        return response()->json([
            'message' => 'User registered successfully',
            'user' => $user,
              // 'barcode_image_url' => asset('storage/' . $barcodePath)
        ], 201);

  } catch (\Exception $e) {
    Log::error('Register Error: '.$e->getMessage());

    return response()->json([
        'error' => true,
        'message' => 'Registration failed: ' . $e->getMessage(),
    ], 500);
}
}
public function login(Request $request)
{
    try {
        $request->validate([
            'email' => 'required|string|max:255|email',
            'password' => 'required|string|min:8',
        ]);

        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'message' => 'Invalid email or password',
            ], 401);
        }

        $user = User::where('email', $request->email)->firstOrFail();
        $token = $user->createToken('Auth_Token')->plainTextToken;

        return response()->json([
            'message' => 'User logged in successfully',
            'user' => $user,
             'roles' => $user->getRoleNames()->first(),
            'token' => $token,
        ], 200);
    } catch (\Exception $e) {
        Log::error('Login Error: '.$e->getMessage());
        return response()->json([
            'message' => 'Login failed. Please try again later.',
        ], 500);
    }
}



    public function logout(Request $request)
{
    try {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'User logged out successfully',
        ]);
    } catch (\Exception $e) {
        Log::error('Logout Error: '.$e->getMessage());
        return response()->json([
            'message' => 'Logout failed. Please try again later.',
        ], 500);
    }
}



public function loginWithBarcode(Request $request)
{
    try {
        $request->validate([
            'barcode' => 'required|string',
        ]);

        $user = User::where('barcode', $request->barcode)->first();

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $token = $user->createToken('Auth_Token')->plainTextToken;

        Auth::login($user);

        return response()->json([
            'message' => 'Login successful',
            'token' => $token
        ]);
    } catch (\Exception $e) {
        Log::error('Barcode Login Error: '.$e->getMessage());
        return response()->json([
            'message' => 'Login with barcode failed.',
        ], 500);
    }
}

public function loginWithBarcodeImage(Request $request)
{
    try {
        $request->validate([
            'barcode_image' => 'required|image|mimes:jpeg,png,jpg,gif',
        ]);

        $path = $request->file('barcode_image')->storeAs(
            'barcode_image',
            uniqid() . '.' . $request->file('barcode_image')->extension(),
            'public'
        );

        $fullPath = storage_path('app/public/' . $path);

        $qrcode = new QrReader($fullPath);
        $barcodeText = $qrcode->text();

        if (!$barcodeText) {
            return response()->json(['message' => 'Could not read barcode'], 422);
        }

        $user = User::where('barcode', $barcodeText)->first();

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $otp = rand(100000, 999999);
        Cache::put('otp_' . $user->id, $otp, now()->addMinutes(5));
        Cache::put('barcode_login_user_' . $user->id, true, now()->addMinutes(5));
        Mail::to($user->email)->send(new CodeValidationMail($otp));

        return response()->json([
            'message' => 'Barcode scanned successfully. Please enter the OTP sent to your email.',
            'user_id' => $user->id,
        ]);
    } catch (\Exception $e) {
        Log::error('Barcode Image Login Error: '.$e->getMessage());
        return response()->json([
            'message' => 'Barcode login failed. Please try again later.',
        ], 500);
    }
}




public function sendPasswordResetCode(Request $request)
{
    $request->validate([
        'email' => 'required|email|exists:users,email',
    ]);

    $user = User::where('email', $request->email)->first();

    $otp = rand(100000, 999999);

    Cache::put('password_reset_otp_' . $user->id, $otp, now()->addMinutes(10));

      Mail::to($user->email)->send(new CodePasswordResetMail($otp));
    

    return response()->json(['message' => 'OTP sent to your email.']);
}
public function resetPasswordWithOtp(Request $request)
{
    $request->validate([
        'email' => 'required|email|exists:users,email',
        'otp' => 'required|numeric',
        'password' => 'required|string|min:8|confirmed',
    ]);

    try {
        $user = User::where('email', $request->email)->first();
        $cachedOtp = Cache::get('password_reset_otp_' . $user->id);

        if (!$cachedOtp || $cachedOtp != $request->otp) {
            return response()->json(['message' => 'Invalid or expired OTP.'], 422);
        }

        $user->password = Hash::make($request->password);
        $user->save();

    
        Cache::forget('password_reset_otp_' . $user->id);

    
        Auth::login($user);
        $token = $user->createToken('Auth_Token')->plainTextToken;

        return response()->json([
            'message' => 'Password reset successful. You are now logged in.',
            'user' => $user,
            'token' => $token,
        ], 200);
    } catch (\Exception $e) {
        Log::error('Failed to reset password: ' . $e->getMessage());
        return response()->json(['message' => 'Failed to reset password. Please try again.'], 500);
    }
}

}