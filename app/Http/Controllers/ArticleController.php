<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        
        // Articles de l'utilisateur
        $myArticles = Article::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Articles publics des amis (non bloqués)
        $friendsArticles = Article::whereHas('user.friends', function($query) use ($user) {
            $query->where('friend_id', $user->id)
                  ->where('status', 'accepted')
                  ->where('is_blocked', false);
        })
        ->where('is_public', true)
        ->where('scheduled_at', '<=', now())
        ->orderBy('created_at', 'desc')
        ->get();
        
        return response()->json([
            'success' => true,
            'my_articles' => $myArticles,
            'friends_articles' => $friendsArticles
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'is_public' => 'required|boolean',
            'allow_comments' => 'required|boolean',
            'scheduled_at' => 'nullable|date|after:now',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $article = Article::create([
            'user_id' => $request->user()->id,
            'title' => $request->title,
            'content' => $request->content,
            'is_public' => $request->is_public,
            'allow_comments' => $request->allow_comments,
            'scheduled_at' => $request->scheduled_at,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Article created successfully',
            'article' => $article
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $article = Article::with(['user', 'comments.user'])->find($id);
        
        if (!$article) {
            return response()->json([
                'success' => false,
                'message' => 'Article not found'
            ], 404);
        }

        // Vérifier les permissions
        $user = $request->user();
        if ($article->user_id !== $user->id && 
            (!$article->is_public || !$this->canViewArticle($user, $article))) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'article' => $article
        ]);
    }

    public function update(Request $request, $id)
    {
        $article = Article::where('user_id', $request->user()->id)->find($id);
        
        if (!$article) {
            return response()->json([
                'success' => false,
                'message' => 'Article not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'is_public' => 'required|boolean',
            'allow_comments' => 'required|boolean',
            'scheduled_at' => 'nullable|date|after:now',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $article->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Article updated successfully',
            'article' => $article
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $article = Article::where('user_id', $request->user()->id)->find($id);
        
        if (!$article) {
            return response()->json([
                'success' => false,
                'message' => 'Article not found'
            ], 404);
        }

        $article->delete();

        return response()->json([
            'success' => true,
            'message' => 'Article deleted successfully'
        ]);
    }

    private function canViewArticle($user, $article)
    {
        return $article->user->friends()
            ->where('friend_id', $user->id)
            ->where('status', 'accepted')
            ->where('is_blocked', false)
            ->exists();
    }
} 