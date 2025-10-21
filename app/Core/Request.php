<?php

namespace JustSite\Core;

class Request
{
    private string $method;
    private array $query;
    private array $body;
    private array $headers;

    public function __construct(string $method, array $query, array $body, array $headers)
    {
        $this->method = strtoupper($method);
        $this->query = $query;
        $this->body = $body;
        $this->headers = $headers;
    }

    public static function fromGlobals(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $query = $_GET ?? [];
        $raw = file_get_contents('php://input');
        $decoded = [];
        if ($raw !== '' && $raw !== false) {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                $decoded = [];
            }
        }
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
                $headers[$name] = $value;
            }
        }
        return new self($method, $query, $decoded, $headers);
    }

    public function json(): array
    {
        return $this->body;
    }

    public function input(string $key, $default = null)
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function query(string $key, $default = null)
    {
        return $this->query[$key] ?? $default;
    }

    public function header(string $name, $default = null)
    {
        $lookup = strtolower($name);
        foreach ($this->headers as $key => $value) {
            if (strtolower($key) === $lookup) {
                return $value;
            }
        }
        return $default;
    }
}
