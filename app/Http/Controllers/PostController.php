<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\View\View;

class PostController extends Controller
{
    public function show(Post $post): View
    {
        abort_if($post->is_draft && ! auth()->check(), 404);

        return view('posts.show', ['post' => $post]);
    }
}
