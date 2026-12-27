<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ImageStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Takes a photo picked in the post editor and returns the Markdown that shows it.
 */
class ImageController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate(['image' => ['required', 'image', 'max:25600']]);

        $stored = ImageStore::storeUpload($request->file('image'));

        return response()->json(['markdown' => '[![]('.$stored['display'].')]('.$stored['full'].')']);
    }
}
