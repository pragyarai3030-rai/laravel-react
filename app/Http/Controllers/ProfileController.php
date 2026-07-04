<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request, $username)
    {
        $user = User::where('username', $username)->firstOrFail();
        return response()->json(['profile' => $this->format($user, $request->user())]);
    }

    public function follow(Request $request, $username)
    {
        $user = User::where('username', $username)->firstOrFail();
        $request->user()->following()->syncWithoutDetaching([$user->id]);
        return response()->json(['profile' => $this->format($user, $request->user())]);
    }

    public function unfollow(Request $request, $username)
    {
        $user = User::where('username', $username)->firstOrFail();
        $request->user()->following()->detach($user->id);
        return response()->json(['profile' => $this->format($user, $request->user())]);
    }

    private function format(User $user, $currentUser = null)
    {
        return [
            'username' => $user->username,
            'bio' => $user->bio,
            'image' => $user->image,
            'following' => $currentUser ? $currentUser->isFollowing($user->id) : false,
        ];
    }
}
