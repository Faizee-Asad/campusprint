<?php
/**
 * Error Controller — renders consistent 403 / 404 / 405 / 419 / 500 responses.
 */

declare(strict_types=1);

class ErrorController extends Controller
{
    public function show(Request $request, int $status, string $title, string $message): void
    {
        if ($request->wantsJson()) {
            $this->json([
                'ok'      => false,
                'status'  => $status,
                'error'   => $title,
                'message' => $message,
            ], $status);
        }

        $this->render('errors/error', [
            'pageTitle' => "{$status} — {$title}",
            'status'    => $status,
            'title'     => $title,
            'message'   => $message,
        ], 'layouts/main', $status);
    }
}
