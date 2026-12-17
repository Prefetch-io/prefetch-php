<?php
declare(strict_types=1);

namespace Prefetch;

final class ApiException extends \RuntimeException
{
    public function __construct(public readonly int $status, public readonly array $body)
    {
        parent::__construct($body['error'] ?? "Unexpected Prefetch response (HTTP $status)", $status);
    }
}
