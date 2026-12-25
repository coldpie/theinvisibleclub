<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

/**
 * Sends /media/{path} to wherever the public disk serves the file from,
 * so stored pages keep working if the bucket ever changes.
 */
class MediaController extends Controller
{
    public function __invoke(string $path): RedirectResponse
    {
        abort_if(str_contains($path, '..'), 404);

        return redirect()->away(Storage::disk('public')->url($path))
            ->setCache(['public' => true, 'max_age' => 86400]);
    }
}
