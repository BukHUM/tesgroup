<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

class MapTileController extends Controller
{
    public function show(int $z, int $x, int $y): Response
    {
        $path = public_path("tiles/{$z}/{$x}/{$y}.png");

        if (! File::isFile($path)) {
            $blank = public_path('tiles/_missing.png');
            if (File::isFile($blank)) {
                return response(File::get($blank), 200, [
                    'Content-Type' => 'image/png',
                    'Cache-Control' => 'public, max-age=300',
                ]);
            }

            return response('', 404);
        }

        return response(File::get($path), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
