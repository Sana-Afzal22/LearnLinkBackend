<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\FirebaseService;

class FirebaseController extends Controller
{
    public function createToken(
        Request $request,
        FirebaseService $firebase
    ) {
        $user = $request->user();

        $token = $firebase->createCustomToken(
            (string) $user->id
        );

        return response()->json([
            'success' => true,
            'firebase_token' => $token,
        ]);
    }
}
