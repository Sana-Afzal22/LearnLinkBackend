<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\DeviceToken;
use App\Services\FirebaseService;
use Throwable;

class ConnectionController extends Controller
{
    // Send Connection Request + Push Notification
    public function sendRequest(
        Request $request,
        FirebaseService $firebase
    ) {
        $validated = $request->validate([
            'receiver_id' => 'required|exists:users,id',
        ]);

        $senderId = $request->user()->id;
        $receiverId = $validated['receiver_id'];

        if ($senderId == $receiverId) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot send request to yourself.'
            ], 422);
        }

        $existingRequest = DB::table('connection_requests')
            ->where(function ($q) use ($senderId, $receiverId) {
                $q->where('sender_id', $senderId)
                    ->where('receiver_id', $receiverId);
            })
            ->orWhere(function ($q) use ($senderId, $receiverId) {
                $q->where('sender_id', $receiverId)
                    ->where('receiver_id', $senderId);
            })
            ->first();

        if ($existingRequest) {
            return response()->json([
                'success' => false,
                'message' => 'A connection request already exists.'
            ], 409);
        }

        $requestId = DB::table('connection_requests')->insertGetId([
            'sender_id' => $senderId,
            'receiver_id' => $receiverId,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Send notification to receiver
        $sender = User::find($senderId);

        $tokens = DeviceToken::where('user_id', $receiverId)->get();

        foreach ($tokens as $device) {
            try {
                $firebase->sendNotification(
                    $device->token,
                    'New Connection Request',
                    $sender->name . ' sent you a connection request.'
                );
            } catch (Throwable $e) {
                Log::error('Connection notification failed: ' . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'request_id' => $requestId,
            'message' => 'Connection request sent successfully!'
        ], 201);
    }

    // Accept Connection Request
    public function acceptRequest(Request $request, $id)
    {
        $connection = DB::table('connection_requests')
            ->where('id', $id)
            ->where('receiver_id', $request->user()->id)
            ->where('status', 'pending')
            ->first();

        if (!$connection) {
            return response()->json([
                'success' => false,
                'message' => 'Connection request not found.'
            ], 404);
        }

        DB::table('connection_requests')
            ->where('id', $id)
            ->update([
                'status' => 'accepted',
                'updated_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'request_id' => $id,
            'status' => 'accepted',
            'message' => 'Connection request accepted!'
        ], 200);
    }

    // Decline Connection Request
    public function declineRequest(Request $request, $id)
    {
        $connection = DB::table('connection_requests')
            ->where('id', $id)
            ->where('receiver_id', $request->user()->id)
            ->where('status', 'pending')
            ->first();

        if (!$connection) {
            return response()->json([
                'success' => false,
                'message' => 'Connection request not found.'
            ], 404);
        }

        DB::table('connection_requests')
            ->where('id', $id)
            ->update([
                'status' => 'declined',
                'updated_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'status' => 'declined',
            'message' => 'Connection request declined!'
        ], 200);
    }

    // Cancel Sent Request
    public function cancelRequest(Request $request, $id)
    {
        $connection = DB::table('connection_requests')
            ->where('id', $id)
            ->where('sender_id', $request->user()->id)
            ->where('status', 'pending')
            ->first();

        if (!$connection) {
            return response()->json([
                'success' => false,
                'message' => 'Connection request not found.'
            ], 404);
        }

        DB::table('connection_requests')
            ->where('id', $id)
            ->update([
                'status' => 'cancelled',
                'updated_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'status' => 'cancelled',
            'message' => 'Connection request cancelled!'
        ], 200);
    }

    // Received Requests
    public function receivedRequests(Request $request)
    {
        $requests = DB::table('connection_requests')
            ->join('users', 'connection_requests.sender_id', '=', 'users.id')
            ->where('connection_requests.receiver_id', $request->user()->id)
            ->where('connection_requests.status', 'pending')
            ->select(
                'connection_requests.id as request_id',
                'users.id as learner_id',
                'users.name',
                'users.email',
                'connection_requests.created_at'
            )
            ->orderBy('connection_requests.created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $requests
        ]);
    }

    // Sent Requests
    public function sentRequests(Request $request)
    {
        $requests = DB::table('connection_requests')
            ->join('users', 'connection_requests.receiver_id', '=', 'users.id')
            ->where('connection_requests.sender_id', $request->user()->id)
            ->where('connection_requests.status', 'pending')
            ->select(
                'connection_requests.id as request_id',
                'users.id as learner_id',
                'users.name',
                'users.email',
                'connection_requests.created_at'
            )
            ->orderBy('connection_requests.created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $requests
        ]);
    }

    // My Accepted Learners
    public function myLearners(Request $request)
    {
        $userId = $request->user()->id;

        $sentIds = DB::table('connection_requests')
            ->where('sender_id', $userId)
            ->where('status', 'accepted')
            ->pluck('receiver_id');

        $receivedIds = DB::table('connection_requests')
            ->where('receiver_id', $userId)
            ->where('status', 'accepted')
            ->pluck('sender_id');

        $learnerIds = $sentIds
            ->merge($receivedIds)
            ->unique()
            ->values();

        $learners = DB::table('users')
            ->whereIn('id', $learnerIds)
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'My learners fetched successfully!',
            'data' => $learners
        ]);
    }
}
