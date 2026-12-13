<?php

namespace App\Domain\Homepage;

final class HomepageCanonicalUrl
{
    public static function fromConfiguredUrl(mixed $configured): ?string
    {
        if (! is_string($configured) || $configured === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $configured) !== 0 || filter_var($configured, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($configured);
        if ($parts === false || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            return null;
        }

        $path = $parts['path'] ?? '';
        if (preg_match('#^(?:/[A-Za-z0-9._~-]+)*/?$#D', $path) !== 1 || in_array('.', explode('/', $path), true) || in_array('..', explode('/', $path), true)) {
            return null;
        }

        return rtrim($configured, '/');
    }
}
