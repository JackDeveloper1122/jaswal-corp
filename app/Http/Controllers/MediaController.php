<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    /**
     * Serve uploaded images and change order files through the app, so they
     * don't depend on the public/storage link or on APP_URL being right.
     */
    public function show(string $path)
    {
        abort_if(str_contains($path, '..'), 404);
        abort_unless(preg_match('#^(projects|profile_photos|change_order_attachments)/#', $path), 404);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);

        $inline = preg_match('/\.(jpe?g|png|gif|webp|pdf)$/i', $path);

        return $inline
            ? $disk->response($path, null, ['Cache-Control' => 'private, max-age=604800'])
            : $disk->download($path);
    }
}
