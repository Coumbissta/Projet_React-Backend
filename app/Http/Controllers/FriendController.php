<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Friendship;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FriendController extends Controller
{
    public function search(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'query' => 'required|string|min:3',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $query = $request->query;
        $currentUser = $request->user();

        $users = User::where(function($q) use ($query) {
            $q->where('username', 'like', "%{$query}%")
              ->orWhere('phone', 'like', "%{$query}%");
        })
        ->where('id', '!=', $currentUser->id)
        ->whereDoesntHave('friends', function($q) use ($currentUser) {
            $q->where('friend_id', $currentUser->id);
        })
        ->whereDoesntHave('friendRequests', function($q) use ($currentUser) {
            $q->where('friend_id', $currentUser->id);
        })
        ->get();

        return response()->json([
            'success' => true,
            'users' => $users
        ]);
    }

    public function sendRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'friend_id' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $currentUser = $request->user();
        
        if ($currentUser->id == $request->friend_id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot send friend request to yourself'
            ], 400);
        }

        // Vérifier si la demande existe déjà
        $existingRequest = Friendship::where('user_id', $currentUser->id)
            ->where('friend_id', $request->friend_id)
            ->first();

        if ($existingRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Friend request already sent'
            ], 400);
        }

        Friendship::create([
            'user_id' => $currentUser->id,
            'friend_id' => $request->friend_id,
            'status' => 'pending'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Friend request sent successfully'
        ]);
    }

    public function getRequests(Request $request)
    {
        $currentUser = $request->user();

        $pendingRequests = Friendship::with('user')
            ->where('friend_id', $currentUser->id)
            ->where('status', 'pending')
            ->get();

        return response()->json([
            'success' => true,
            'requests' => $pendingRequests
        ]);
    }

    public function acceptRequest(Request $request, $id)
    {
        $friendship = Friendship::where('id', $id)
            ->where('friend_id', $request->user()->id)
            ->where('status', 'pending')
            ->first();

        if (!$friendship) {
            return response()->json([
                'success' => false,
                'message' => 'Friend request not found'
            ], 404);
        }

        $friendship->update(['status' => 'accepted']);

        return response()->json([
            'success' => true,
            'message' => 'Friend request accepted'
        ]);
    }

    public function rejectRequest(Request $request, $id)
    {
        $friendship = Friendship::where('id', $id)
            ->where('friend_id', $request->user()->id)
            ->where('status', 'pending')
            ->first();

        if (!$friendship) {
            return response()->json([
                'success' => false,
                'message' => 'Friend request not found'
            ], 404);
        }

        $friendship->delete();

        return response()->json([
            'success' => true,
            'message' => 'Friend request rejected'
        ]);
    }

    public function getFriends(Request $request)
    {
        $currentUser = $request->user();

        $friends = Friendship::with('friend')
            ->where('user_id', $currentUser->id)
            ->where('status', 'accepted')
            ->get();

        return response()->json([
            'success' => true,
            'friends' => $friends
        ]);
    }

    public function removeFriend(Request $request, $friendId)
    {
        $friendship = Friendship::where('user_id', $request->user()->id)
            ->where('friend_id', $friendId)
            ->where('status', 'accepted')
            ->first();

        if (!$friendship) {
            return response()->json([
                'success' => false,
                'message' => 'Friendship not found'
            ], 404);
        }

        $friendship->delete();

        return response()->json([
            'success' => true,
            'message' => 'Friend removed successfully'
        ]);
    }

    public function blockFriend(Request $request, $friendId)
    {
        $friendship = Friendship::where('user_id', $request->user()->id)
            ->where('friend_id', $friendId)
            ->where('status', 'accepted')
            ->first();

        if (!$friendship) {
            return response()->json([
                'success' => false,
                'message' => 'Friendship not found'
            ], 404);
        }

        $friendship->update(['is_blocked' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Friend blocked successfully'
        ]);
    }

    public function unblockFriend(Request $request, $friendId)
    {
        $friendship = Friendship::where('user_id', $request->user()->id)
            ->where('friend_id', $friendId)
            ->where('status', 'accepted')
            ->first();

        if (!$friendship) {
            return response()->json([
                'success' => false,
                'message' => 'Friendship not found'
            ], 404);
        }

        $friendship->update(['is_blocked' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Friend unblocked successfully'
        ]);
    }
} 