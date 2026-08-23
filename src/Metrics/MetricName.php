<?php

declare(strict_types=1);

namespace Contempt\Observability\Metrics;

final readonly class MetricName implements \Stringable
{
    public function __construct(public string $value)
    {
        if (preg_match('/^[a-z][a-z0-9_.-]{0,254}$/D', $value) !== 1) {
            throw new \InvalidArgumentException('Metric name must be a canonical lower-case identifier.');
        }
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
