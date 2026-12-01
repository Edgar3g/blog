<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    /** @var array<string, list<string>> */
    private array $headers = [];

    /** @param array<string, string|list<string>> $headers */
    public function __construct(
        private string $body = '',
        private int $statusCode = 200,
        array $headers = [],
    ) {
        foreach ($headers as $name => $value) {
            $values = is_array($value) ? $value : [$value];
            foreach ($values as $item) {
                $this->headers[(string) $name][] = (string) $item;
            }
        }
    }

    /** @param array<string, string|list<string>> $headers */
    public static function html(string $html, int $statusCode = 200, array $headers = []): self
    {
        $response = new self($html, $statusCode, $headers);
        return $response->withHeader('Content-Type', 'text/html; charset=UTF-8');
    }

    /** @param array<string, string|list<string>> $headers */
    public static function json(mixed $data, int $statusCode = 200, array $headers = []): self
    {
        $encoded = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $response = new self($encoded, $statusCode, $headers);
        return $response->withHeader('Content-Type', 'application/json; charset=UTF-8');
    }

    public static function redirect(string $url, int $statusCode = 302): self
    {
        $safeUrl = str_replace(["\r", "\n"], '', $url);
        return (new self('', $statusCode))->withHeader('Location', $safeUrl);
    }

    public function withHeader(string $name, string $value): self
    {
        $clone = clone $this;
        foreach (array_keys($clone->headers) as $existingName) {
            if (strcasecmp($existingName, $name) === 0) {
                unset($clone->headers[$existingName]);
            }
        }
        $clone->headers[$name] = [$value];
        return $clone;
    }

    public function withAddedHeader(string $name, string $value): self
    {
        $clone = clone $this;
        $clone->headers[$name][] = $value;
        return $clone;
    }

    public function withStatus(int $statusCode): self
    {
        $clone = clone $this;
        $clone->statusCode = $statusCode;
        return $clone;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    /** @return array<string, list<string>> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->statusCode);
            foreach ($this->headers as $name => $values) {
                foreach ($values as $index => $value) {
                    header($name . ': ' . $value, $index === 0);
                }
            }
        }

        echo $this->body;
    }
}
