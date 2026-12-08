<?php

namespace App\Http\Controllers;

use App\Models\Homework;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Files are kept outside /public, so every download is checked against who is asking. */
class HomeworkFileController extends Controller
{
    public function __invoke(Request $request, Homework $homework, string $kind)
    {
        abort_unless($homework->canBeSeenBy($request->user()), 403);
        abort_unless(in_array($kind, ['attachment', 'submission'], true), 404);

        $path = $homework->{$kind . '_path'};
        $name = $homework->{$kind . '_name'};
        abort_unless($path && Storage::disk('local')->exists($path), 404, 'File not found.');

        return Storage::disk('local')->download($path, $name ?: basename($path));
    }
}
