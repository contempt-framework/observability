<?php

declare(strict_types=1);

namespace Contempt\Observability\Tracing;

final readonly class SpanName implements \Stringable
{
    /** @var non-empty-string */
    public string $value;

    public function __construct(string $value)
    {
        if ($value === '' || \strlen($value) > 128 || preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            throw new \InvalidArgumentException('Span name must contain 1-128 printable bytes.');
        }

        $this->value = $value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
