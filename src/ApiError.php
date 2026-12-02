<?php

declare(strict_types=1);

namespace SpecStream;

/** A reply outside 2xx; getBody() is the reply in that route's own error shape. */
final class ApiError extends \RuntimeException
{
    /** @var string */
    private $body;

    public function __construct(int $status, string $body)
    {
        $this->body = $body;
        parent::__construct('HTTP ' . $status . ': ' . substr($body, 0, 300), $status);
    }

    public function getBody(): string
    {
        return $this->body;
    }
}
