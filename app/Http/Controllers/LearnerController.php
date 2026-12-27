<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LearnerController extends Controller
{
    // Find and Search Learners
    public function index(Request $request)
    {
        $query = User::query();

        // Current logged-in user ko exclude karein
        $query->where('id', '!=', $request->user()->id);

        // Search by name or email
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        // Pagination: 10 learners per page
        $learners = $query->select('id', 'name', 'email')
            ->orderBy('name')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Learners fetched successfully!',
            'data' => $learners
        ]);
    }
    // Learner Suggestions
public function suggestions(Request $request)
{
    $userId = $request->user()->id;

    $excludedIds = DB::table('connection_requests')
        ->where(function ($q) use ($userId) {
            $q->where('sender_id', $userId)
              ->orWhere('receiver_id', $userId);
        })
        ->whereIn('status', ['pending', 'accepted'])
        ->get()
        ->flatMap(fn ($item) => [$item->sender_id, $item->receiver_id])
        ->unique()
        ->push($userId);

    $learners = User::whereNotIn('id', $excludedIds)
        ->select('id', 'name', 'email')
        ->paginate(10);

    return response()->json([
        'success' => true,
        'message' => 'Suggestions fetched successfully!',
        'data' => $learners
    ]);
}
}