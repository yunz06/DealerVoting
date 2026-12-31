<?php

declare(strict_types=1);

namespace DealerVoting\App\Core;

final class Url
{
    public static function to(string $path): string
    {
        $parsedPath = parse_url($path, PHP_URL_PATH);
        $parsedQuery = [];
        $queryString = parse_url($path, PHP_URL_QUERY);
        if (is_string($queryString)) parse_str($queryString, $parsedQuery);
        $route = is_string($parsedPath) && $parsedPath !== '' ? $parsedPath : '/';
        $url = '?route=' . rawurlencode($route);
        if ($parsedQuery !== []) $url .= '&' . http_build_query($parsedQuery);
        return $url;
    }

    public static function asset(string $path): string
    {
        return ltrim($path, '/');
    }
}
