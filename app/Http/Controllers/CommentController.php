<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CommentController extends Controller
{
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'article_id' => 'required|exists:articles,id',
            'content' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $article = Article::find($request->article_id);
        $user = $request->user();

        // Vérifier si l'utilisateur peut commenter
        if (!$this->canComment($user, $article)) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot comment on this article'
            ], 403);
        }

        $comment = Comment::create([
            'user_id' => $user->id,
            'article_id' => $request->article_id,
            'content' => $request->content,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Comment added successfully',
            'comment' => $comment->load('user')
        ], 201);
    }

    public function destroy(Request $request, $id)
    {
        $comment = Comment::find($id);
        
        if (!$comment) {
            return response()->json([
                'success' => false,
                'message' => 'Comment not found'
            ], 404);
        }

        $user = $request->user();
        $article = $comment->article;

        // Vérifier les permissions
        if ($comment->user_id !== $user->id && $article->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot delete this comment'
            ], 403);
        }

        $comment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Comment deleted successfully'
        ]);
    }

    public function getArticleComments(Request $request, $articleId)
    {
        $article = Article::find($articleId);
        
        if (!$article) {
            return response()->json([
                'success' => false,
                'message' => 'Article not found'
            ], 404);
        }

        $user = $request->user();

        // Vérifier si l'utilisateur peut voir les commentaires
        if (!$this->canViewComments($user, $article)) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied'
            ], 403);
        }

        $comments = Comment::with('user')
            ->where('article_id', $articleId)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'comments' => $comments
        ]);
    }

    private function canComment($user, $article)
    {
        // L'auteur peut toujours commenter
        if ($article->user_id === $user->id) {
            return true;
        }

        // Vérifier si l'article permet les commentaires
        if (!$article->allow_comments) {
            return false;
        }

        // Vérifier si l'utilisateur est ami avec l'auteur
        return $article->user->friends()
            ->where('friend_id', $user->id)
            ->where('status', 'accepted')
            ->where('is_blocked', false)
            ->exists();
    }

    private function canViewComments($user, $article)
    {
        // L'auteur peut toujours voir les commentaires
        if ($article->user_id === $user->id) {
            return true;
        }

        // Vérifier si l'utilisateur est ami avec l'auteur
        return $article->user->friends()
            ->where('friend_id', $user->id)
            ->where('status', 'accepted')
            ->where('is_blocked', false)
            ->exists();
    }
} 