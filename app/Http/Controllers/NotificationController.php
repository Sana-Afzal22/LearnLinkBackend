<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\DeviceToken;
use App\Services\FirebaseService;
use Throwable;

class NotificationController extends Controller
{
    public function sendChatNotification(
        Request $request,
        FirebaseService $firebase
    ) {
        $request->validate([
            'receiver_id' => 'required|integer|exists:users,id',
            'message' => 'required|string|max:1000',
        ]);

        $senderId = Auth::id();
        $receiverId = $request->receiver_id;

        $connected = DB::table('connection_requests')
            ->where('status', 'accepted')
            ->where(function ($query) use ($senderId, $receiverId) {
                $query->where(function ($q) use ($senderId, $receiverId) {
                    $q->where('sender_id', $senderId)
                      ->where('receiver_id', $receiverId);
                })->orWhere(function ($q) use ($senderId, $receiverId) {
                    $q->where('sender_id', $receiverId)
                      ->where('receiver_id', $senderId);
                });
            })
            ->exists();

        if (!$connected) {
            return response()->json([
                'success' => false,
                'message' => 'You are not connected with this learner.',
            ], 403);
        }

        $sender = User::findOrFail($senderId);

        $tokens = DeviceToken::where('user_id', $receiverId)->get();

        foreach ($tokens as $device) {
            try {
                $firebase->sendNotification(
                    $device->token,
                    $sender->name,
                    $request->message
                );
            } catch (Throwable $e) {
                Log::error('Chat notification failed: ' . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Chat notification processed.',
        ]);
    }
}
