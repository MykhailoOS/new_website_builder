<?php

namespace JustSite\Security;

use JustSite\Core\Request;
use JustSite\Exceptions\HttpException;

class Csrf
{
    private const SESSION_KEY = '_justsite_csrf';
    private const COOKIE_NAME = 'JUSTSITE_CSRF';

    public static function ensureSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'cookie_secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            ]);
        }
    }

    public static function token(): string
    {
        self::ensureSession();
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::SESSION_KEY];
    }

    public static function setCookie(): void
    {
        $token = self::token();
        setcookie(self::COOKIE_NAME, $token, [
            'expires' => time() + 3600,
            'path' => '/',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
    }

    public static function validate(Request $request): void
    {
        $method = $request->method();
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }
        $token = $request->header('X-CSRF-Token');
        if (!$token) {
            throw HttpException::forbidden('Missing CSRF token');
        }
        if (!hash_equals(self::token(), $token)) {
            throw HttpException::forbidden('Invalid CSRF token');
        }
    }
}
