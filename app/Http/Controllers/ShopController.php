<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Redis;

class ShopController extends Controller
{
    public function addShope(Request $request){
        $token = $request->cookie('authToken');

        $userId = Redis::get("user_token:{$token}");

        if(!$userId){
            return response()->json([
                'message' => 'Unauthorized'
            ], 401);
        }

        $pizza = $request->input('pizzaData');
        if (is_object($pizza)) {
            $pizza = json_decode(json_encode($pizza), true);
        }

        $key = "user_id:{$userId}:cart";

        Redis::rpush($key, json_encode($pizza, JSON_UNESCAPED_UNICODE));

        return response()->json([
            'message' => 'Pizza saved to Redis',
            'data' => $request->pizzaData
        ]);
    }

    public function allShope(Request $request){
        $token = $request->cookie('authToken');

        if(!$token){
            return response()->json([
                'message' => 'Что-то не так с куки-токеном',
                'token' => $token,
                'cookie on request' => $request
            ], 401);
        }

        $userId = Redis::get("user_token:{$token}");

        if(!$userId){
            return response()->json([
                'message' => 'Unauthorized'
            ], 401);
        }

        $key = "user_id:{$userId}:cart";
        $items = Redis::lrange($key, 0, -1);

        $cart = array_map(fn($item) => json_decode($item, true), $items);

        return response()->json($cart, 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function clearBasket(Request $request){
        $token = $request->cookie('authToken');

        $userId = Redis::get("user_token:{$token}");

        Redis::del("user_id:{$userId}:cart");

        return response()->json(['message' => 'данные удалены']);
    }
}
