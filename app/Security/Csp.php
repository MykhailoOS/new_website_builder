<?php

namespace JustSite\Security;

class Csp
{
    public static function applyDefault(array $overrides = []): void
    {
        $directives = array_merge([
            'default-src' => "'self'",
            'img-src' => "'self' data: blob:",
            'script-src' => "'self'",
            'style-src' => "'self' 'unsafe-inline'",
            'font-src' => "'self' data:",
            'connect-src' => "'self'",
            'frame-src' => "'self'",
            'object-src' => "'none'",
            'base-uri' => "'self'",
            'frame-ancestors' => "'self'",
        ], $overrides);

        $headerValue = [];
        foreach ($directives as $key => $value) {
            $headerValue[] = $key . ' ' . $value;
        }
        header('Content-Security-Policy: ' . implode('; ', $headerValue));
    }
}
