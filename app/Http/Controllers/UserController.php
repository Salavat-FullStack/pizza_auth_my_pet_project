<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function register(Request $request){
        $data = $request->json()->all();

        $validator = validator($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required','string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'min:8'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Ошибка валидации!',
                'errors' => $validator->errors()
            ], 422);
        }

        $validated = $validator->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        $token = Str::random(60);

        Redis::setex("user_token:{$token}", 60 * 60 * 24 * 30, $user->id);

        return response()->json([
            'message' => 'Пользователь успешно создан',
            'token' => $token,
            'user' => $user,
        ], 201);
    }

    public function login(Request $request)
    {
        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Неверный email или пароль'], 401)->withoutCookie('authToken');
        }

        $oldToken = $request->cookie('authToken');

        Redis::del("user_token:{$oldToken}");

        $token = Str::random(60);
        Redis::setex("user_token:{$token}", 60 * 60 * 24 * 30, $user->id);

        return response()->json([
            'tokenName' => 'authToken',
            'tokenValue' => $token,
            'user' => $user,
            // 'oldToken' => $oldToken
        ]);
    }

    public function me(Request $request){
        $token = $request->cookie('authToken');
        
        if (!$token) {
            $token = str_replace('Bearer ', '', $request->header('Authorization'));
        }

        $userId = Redis::get("user_token:{$token}");

        if(!$userId){
            return response()->json([
                'message' => 'Unauthorized'
            ], 401)->withoutCookie('authToken')->withoutCookie('authToken');
        }

        $user = User::find($userId);
        return response()->json([
            'user' => $user,
            'token' => $token, // возвращаем токен
        ], 200);
    }

    public function returnUser(Request $request){
        $token = $request->cookie('authToken');
        
        // if (!$token) {
        //     $token = str_replace('Bearer ', '', $request->header('Authorization'));
        // }

        $userId = Redis::get("user_token:{$token}");

        if(!$userId){
            return response()->json([
                'message' => 'Unauthorized'
            ], 401)->withoutCookie('authToken')->withoutCookie('authToken');
        }

        $user = User::find($userId);

        return response()->json([
            'tokenName' => 'UserData',
            'tokenValue' => $user
        ], 200);
    }
    
    public function updateAvatar(Request $request){
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,webp,gif|max:2048'
        ]);

        $cookie = $request->cookie('UserData');
        $authToken = $request->cookie('authToken');

        if (!$cookie) {
            return response()->json(['message' => 'UserData cookie not found'], 400);
        }

        $checkToken = Redis::get("user_token:{$authToken}");

        if(!$checkToken){
            return response()->json(['message' => 'Вы не авторизованы!'], 400);
        }
        // ===== 2. Base64 decode =====
        $decoded = base64_decode($cookie, true);

        if ($decoded === false) {
            return response()->json(['message' => 'UserData cookie is not valid base64'], 400);
        }

        // ===== 3. JSON decode =====
        $userData = json_decode($decoded, true);

        $user = User::find($checkToken);

        if (!is_array($userData)) {
            return response()->json(['message' => 'UserData cookie is not valid JSON'], 400);
        }

        // Проверяем обязательные ключи
        if (!isset($userData['name']) || !isset($userData['email'])) {
            return response()->json(['message' => 'UserData structure invalid'], 400);
        }

        $file = $request->file('avatar');

        $extension = $file->getClientOriginalExtension();

        $fileName = $userData['name'] . '_' . time() . '.' . $extension;

        $path = $file->storeAs('avatars/' . $userData['email'], $fileName, 'public');

        $url = asset('storage/app/public/' . $path);

        if (!empty($userData['avatar'])) {
            $relativePath = str_replace(asset('storage') . '/', '', $userData['avatar']);

            Storage::disk('public')->delete($relativePath);
        }

        $userData['avatar'] = $url;

        $user->avatar = $url;
        $user->save();

        return response()->json([
            'tokenName' => 'avatarUrl',
            'tokenValue' => $url,
            'user' => $userData
        ]);
    }

    public function logout(Request $request){
        $token = $request->cookie('authToken');

        if (!$token) {
            return response()->json(['message' => 'Token not provided'], 400);
        }
        Redis::del("user_token:{$token}");

        // Auth::logout();
        // $request->session()->invalidate();
        // $request->session()->regenerateToken();

        return response()->json(['message' => 'Logged out']);
    }

}
