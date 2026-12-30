<?php

namespace App\Http\Controllers;

use App\Models\Material;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MaterialFileController extends Controller
{
    public function download(Material $material): BinaryFileResponse
    {
        Gate::authorize('view', $material);

        $disk = Storage::disk('local');

        if ($material->file_path === null || $material->file_path === '' || str_contains($material->file_path, '..') || ! $disk->exists($material->file_path)) {
            abort(404);
        }

        return response()->download($disk->path($material->file_path), basename($material->file_path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
