<?php

namespace App\Libraries;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Server-side inactivity timeout shared by back-office and portal sessions.
 */
class SessionIdleTimeout
{
    public const SECONDS = 600;
    public const CODE    = 'session_idle_timeout';

    /**
     * Background polls that must not keep an idle session alive.
     *
     * @var list<string>
     */
    private const TOUCH_EXEMPT_SUFFIXES = [
        'backoffice/my/notifications/count-json',
        'backoffice/my/notifications/unread-json',
    ];

    public static function isExpired(int $lastActivityAt): bool
    {
        if ($lastActivityAt < 1) {
            return false;
        }

        return (time() - $lastActivityAt) >= self::SECONDS;
    }

    public static function shouldTouch(RequestInterface $request): bool
    {
        $path = self::normalizePath($request->getUri()->getPath());
        foreach (self::TOUCH_EXEMPT_SUFFIXES as $suffix) {
            if ($path === $suffix || str_ends_with($path, '/' . $suffix)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return ResponseInterface
     */
    public static function deny(
        RequestInterface $request,
        string $loginPath,
        string $message,
        string $code = self::CODE
    ) {
        session()->setFlashdata('error', $message);

        if (self::wantsJson($request)) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'ok'       => false,
                    'error'    => $message,
                    'code'     => $code,
                    'redirect' => site_url($loginPath),
                ]);
        }

        return redirect()
            ->to(site_url($loginPath))
            ->with('error', $message);
    }

    public static function wantsJson(RequestInterface $request): bool
    {
        if (method_exists($request, 'isAJAX') && $request->isAJAX()) {
            return true;
        }

        $accept = strtolower($request->getHeaderLine('Accept'));
        if (str_contains($accept, 'application/json') && ! str_contains($accept, 'text/html')) {
            return true;
        }

        $path = self::normalizePath($request->getUri()->getPath());

        return str_contains($path, '/api/') || str_ends_with($path, '-json') || str_ends_with($path, '/json');
    }

    public static function normalizePath(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($path, 'index.php/')) {
            $path = substr($path, strlen('index.php/'));
        }

        return $path;
    }
}
