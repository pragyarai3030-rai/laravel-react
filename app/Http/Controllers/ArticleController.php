<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $query = Article::with(['author', 'tags', 'favoritedBy']);

        if ($request->has('tag')) {
            $tag = $request->query('tag');
            $query->whereHas('tags', fn($q) => $q->where('name', $tag));
        }

        if ($request->has('author')) {
            $author = $request->query('author');
            $query->whereHas('author', fn($q) => $q->where('username', $author));
        }

        if ($request->has('favorited')) {
            $favUsername = $request->query('favorited');
            $query->whereHas('favoritedBy', fn($q) => $q->where('username', $favUsername));
        }

        $limit = (int) $request->query('limit', 20);
        $offset = (int) $request->query('offset', 0);

        $articlesCount = $query->count();
        $articles = $query->orderByDesc('created_at')->skip($offset)->take($limit)->get();

        $currentUser = $request->user();

        return response()->json([
            'articles' => $articles->map(fn($a) => $this->format($a, $currentUser)),
            'articlesCount' => $articlesCount,
        ]);
    }

    public function feed(Request $request)
    {
        $currentUser = $request->user();
        $followingIds = $currentUser->following()->pluck('users.id');

        $limit = (int) $request->query('limit', 20);
        $offset = (int) $request->query('offset', 0);

        $query = Article::with(['author', 'tags', 'favoritedBy'])
            ->whereIn('user_id', $followingIds);

        $articlesCount = $query->count();
        $articles = $query->orderByDesc('created_at')->skip($offset)->take($limit)->get();

        return response()->json([
            'articles' => $articles->map(fn($a) => $this->format($a, $currentUser)),
            'articlesCount' => $articlesCount,
        ]);
    }

    public function show(Request $request, $slug)
    {
        $article = Article::with(['author', 'tags', 'favoritedBy'])->where('slug', $slug)->firstOrFail();
        return response()->json(['article' => $this->format($article, $request->user())]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'article.title' => 'required|string',
            'article.description' => 'required|string',
            'article.body' => 'required|string',
        ]);

        $title = $request->input('article.title');
        $slug = Str::slug($title).'-'.Str::random(6);

        $article = Article::create([
            'user_id' => $request->user()->id,
            'slug' => $slug,
            'title' => $title,
            'description' => $request->input('article.description'),
            'body' => $request->input('article.body'),
        ]);

        $tagList = $request->input('article.tagList', []);
        $this->syncTags($article, $tagList);

        $article->load(['author', 'tags', 'favoritedBy']);
        return response()->json(['article' => $this->format($article, $request->user())], 201);
    }

    public function update(Request $request, $slug)
    {
        $article = Article::where('slug', $slug)->firstOrFail();

        if ($article->user_id !== $request->user()->id) {
            return response()->json(['errors' => ['article' => ['forbidden']]], 403);
        }

        $data = $request->input('article', []);
        $article->update(array_filter([
            'title' => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'body' => $data['body'] ?? null,
        ], fn($v) => $v !== null));

        if (isset($data['tagList'])) {
            $this->syncTags($article, $data['tagList']);
        }

        $article->load(['author', 'tags', 'favoritedBy']);
        return response()->json(['article' => $this->format($article, $request->user())]);
    }

    public function destroy(Request $request, $slug)
    {
        $article = Article::where('slug', $slug)->firstOrFail();
        if ($article->user_id !== $request->user()->id) {
            return response()->json(['errors' => ['article' => ['forbidden']]], 403);
        }
        $article->delete();
        return response()->json([], 204);
    }

    public function favorite(Request $request, $slug)
    {
        $article = Article::with(['author', 'tags', 'favoritedBy'])->where('slug', $slug)->firstOrFail();
        $request->user()->favorites()->syncWithoutDetaching([$article->id]);
        $article->load('favoritedBy');
        return response()->json(['article' => $this->format($article, $request->user())]);
    }

    public function unfavorite(Request $request, $slug)
    {
        $article = Article::with(['author', 'tags', 'favoritedBy'])->where('slug', $slug)->firstOrFail();
        $request->user()->favorites()->detach($article->id);
        $article->load('favoritedBy');
        return response()->json(['article' => $this->format($article, $request->user())]);
    }

    private function syncTags(Article $article, array $tagList)
    {
        $tagIds = [];
        foreach ($tagList as $name) {
            $tag = Tag::firstOrCreate(['name' => $name]);
            $tagIds[] = $tag->id;
        }
        $article->tags()->sync($tagIds);
    }

    private function format(Article $article, $currentUser = null)
    {
        return [
            'slug' => $article->slug,
            'title' => $article->title,
            'description' => $article->description,
            'body' => $article->body,
            'tagList' => $article->tags->pluck('name'),
            'createdAt' => $article->created_at->toIso8601String(),
            'updatedAt' => $article->updated_at->toIso8601String(),
            'favorited' => $currentUser ? $article->favoritedBy->contains($currentUser->id) : false,
            'favoritesCount' => $article->favoritedBy->count(),
            'author' => [
                'username' => $article->author->username,
                'bio' => $article->author->bio,
                'image' => $article->author->image,
                'following' => $currentUser ? $currentUser->isFollowing($article->author->id) : false,
            ],
        ];
    }
}
