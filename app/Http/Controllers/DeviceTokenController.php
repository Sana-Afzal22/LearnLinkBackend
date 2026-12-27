<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\DeviceToken;

class DeviceTokenController extends Controller
{
    // Save or update FCM device token
    public function store(Request $request)
    {
        $request->validate([
            'token' => 'required|string|max:500',
            'device_type' => 'nullable|string|max:50',
        ]);

        $user = Auth::user();

        DeviceToken::updateOrCreate(
            ['token' => $request->token],
            [
                'user_id' => $user->id,
                'device_type' => $request->device_type ?? 'android',
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Device token saved successfully',
        ]);
    }

    // Remove device token
    public function destroy(Request $request)
    {
        $request->validate([
            'token' => 'required|string|max:500',
        ]);

        DeviceToken::where('user_id', Auth::id())
            ->where('token', $request->token)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Device token removed successfully',
        ]);
    }
}
