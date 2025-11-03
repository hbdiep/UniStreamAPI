<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Helpers\ResponseApi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class LoginController extends Controller
{
    public function __construct()
    {
        $this->responseApi = new ResponseApi();
    }

    public function login(Request $request)
    {
        try {
            $accessToken = $request->input('access_token');
            // Gọi Google API lấy user info
            $response = Http::withHeaders([
                'Authorization' => "Bearer $accessToken",
            ])->get('https://www.googleapis.com/oauth2/v3/userinfo');
            if ($response->failed()) {
                return response()->json(['error' => 'Invalid token'], 401);
            }
            $googleUser = $response->json();
            $user = User::firstOrCreate(
                ["email" => $googleUser["email"]],
                [
                    "email" => $googleUser["email"],
                    "name" => $googleUser["name"],
                    "avatar" => $googleUser["picture"],
                    "password" => "",
                    "created_at" => Carbon::now()
                ]
                );
            // dd($googleUser);
            Auth::login($user);
            $success = $user->createToken($user->id);
            $success->user_info = $user;
            return $this->responseApi->success($success);
        } catch (\Exception $e) {
            Log::error($e);
            return $this->responseApi->InternalServerError();
        }
    }
}
