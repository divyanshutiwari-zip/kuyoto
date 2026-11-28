<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;

abstract class Controller
{
    use AuthorizesRequests, ValidatesRequests;

    protected function ok(string $message, array $data = []): \Illuminate\Http\RedirectResponse
    {
        return back()->with('success', $message)->with('data', $data ?: null);
    }

    protected function fail(string $message): \Illuminate\Http\RedirectResponse
    {
        return back()->with('error', $message);
    }

    /** Owner check that never leaks existence (404 not 403). */
    protected function own(bool $condition): void
    {
        abort_unless($condition, 404);
    }
}
