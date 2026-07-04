<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Request $request, $slug)
    {
        $article = Article::where('slug', $slug)->firstOrFail();
        $comments = $article->comments()->with('author')->orderByDesc('created_at')->get();
        $currentUser = $request->user();

        return response()->json([
            'comments' => $comments->map(fn($c) => $this->format($c, $currentUser)),
        ]);
    }

    public function store(Request $request, $slug)
    {
        $request->validate(['comment.body' => 'required|string']);
        $article = Article::where('slug', $slug)->firstOrFail();

        $comment = $article->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->input('comment.body'),
        ]);
        $comment->load('author');

        return response()->json(['comment' => $this->format($comment, $request->user())], 201);
    }

    public function destroy(Request $request, $slug, $id)
    {
        $article = Article::where('slug', $slug)->firstOrFail();
        $comment = $article->comments()->where('id', $id)->firstOrFail();

        if ($comment->user_id !== $request->user()->id) {
            return response()->json(['errors' => ['comment' => ['forbidden']]], 403);
        }

        $comment->delete();
        return response()->json([], 204);
    }

    private function format($comment, $currentUser = null)
    {
        return [
            'id' => $comment->id,
            'createdAt' => $comment->created_at->toIso8601String(),
            'updatedAt' => $comment->updated_at->toIso8601String(),
            'body' => $comment->body,
            'author' => [
                'username' => $comment->author->username,
                'bio' => $comment->author->bio,
                'image' => $comment->author->image,
                'following' => $currentUser ? $currentUser->isFollowing($comment->author->id) : false,
            ],
        ];
    }
}
