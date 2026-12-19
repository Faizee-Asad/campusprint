<?php
/**
 * Protected Signed File Delivery Controller — Milestone 9.
 *
 * Route: GET /file/{token}
 * Requires:
 *  1. Authenticated user session
 *  2. Valid, unexpired HMAC-SHA256 signature
 *  3. Token bound to the exact logged-in user_id
 *  4. Tenant authorization (owning customer, owning shop owner/delivery, or super_admin)
 *  5. File not yet deleted for privacy
 */

declare(strict_types=1);

class FileController extends Controller
{
    public function serve(Request $request): void
    {
        $user = Auth::user();
        if ($user === null) {
            (new ErrorController())->show($request, 401, 'Sign In Required', 'Please sign in to access this document.');
            return;
        }

        $token = (string) $request->param('token', '');
        $check = SignedUrlService::verifyToken($token);
        if (!$check['ok']) {
            (new ErrorController())->show($request, (int) $check['status'], 'Access Denied', (string) $check['error']);
            return;
        }

        $payload = $check['payload'];
        $fileId  = (int) $payload['fid'];
        $tokUid  = (int) $payload['uid'];
        $inline  = !empty($payload['inline']);

        // Token is bound to the exact user who received it (prevents link forwarding!)
        if ($tokUid !== (int) $user['id']) {
            Security::audit('signed_file_uid_mismatch', 'order_file', $fileId, ['token_uid' => $tokUid]);
            (new ErrorController())->show($request, 403, 'Access Denied', 'This file link was issued for a different account.');
            return;
        }

        $file = Database::fetchOne(
            'SELECT f.*, o.customer_id, o.shop_id, o.order_no, s.owner_id
             FROM order_files f
             INNER JOIN orders o ON o.id = f.order_id
             INNER JOIN shops s ON s.id = o.shop_id
             WHERE f.id = :fid
             LIMIT 1',
            [':fid' => $fileId]
        );

        if ($file === null) {
            (new ErrorController())->show($request, 404, 'File Not Found', 'This document does not exist.');
            return;
        }

        // Tenant authorization check
        $role = (string) $user['role'];
        $uid  = (int) $user['id'];
        $authorized = (
            $role === 'super_admin'
            || (int) $file['customer_id'] === $uid
            || (in_array($role, ['owner', 'delivery'], true) && (int) $file['owner_id'] === $uid)
        );

        if (!$authorized) {
            Security::audit('signed_file_forbidden', 'order_file', $fileId, ['order_id' => $file['order_id']]);
            (new ErrorController())->show($request, 403, 'Access Denied', 'You do not have permission to access this file.');
            return;
        }

        if (!empty($file['file_deleted_at'])) {
            (new ErrorController())->show($request, 410, 'File Deleted', 'This file has been permanently deleted per our privacy retention policy.');
            return;
        }

        $path = rtrim((string) config('uploads.private_dir'), '/\\') . DIRECTORY_SEPARATOR . basename((string) $file['stored_name']);
        if (!is_file($path)) {
            (new ErrorController())->show($request, 410, 'File Unavailable', 'This file is no longer present on storage.');
            return;
        }

        $canInline = $inline && in_array($file['mime'], ['application/pdf', 'image/jpeg', 'image/png'], true);
        $safeName = preg_replace('/[^A-Za-z0-9._\- ]/', '_', basename((string) $file['original_name'])) ?: 'document';

        Security::audit('signed_file_served', 'order_file', $fileId, ['order_id' => $file['order_id'], 'inline' => $canInline]);

        header('Content-Type: ' . $file['mime']);
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: private, no-store, max-age=0');
        header('Content-Disposition: ' . ($canInline ? 'inline' : 'attachment') . '; filename="' . $safeName . '"');
        readfile($path);
        exit;
    }
}
