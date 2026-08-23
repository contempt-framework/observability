<?php

declare(strict_types=1);

namespace Contempt\Observability\Tracing;

final readonly class SpanAttributes
{
    /** @var array<non-empty-string, string|int|float|bool> */
    private array $attributes;

    /** @param array<mixed, mixed> $attributes */
    public function __construct(array $attributes = [])
    {
        if (\count($attributes) > 32) {
            throw new \InvalidArgumentException('A framework span may have at most 32 controlled attributes.');
        }

        $validated = [];

        foreach ($attributes as $name => $value) {
            if (!\is_string($name) || preg_match('/^[a-z][a-z0-9_.-]{0,127}$/D', $name) !== 1
                || (!\is_string($value) && !\is_int($value) && !\is_float($value) && !\is_bool($value))
                || (\is_float($value) && !is_finite($value))
                || (\is_string($value) && (\strlen($value) > 1_024 || preg_match('/[\x00-\x1F\x7F]/', $value) === 1))) {
                throw new \InvalidArgumentException('Span attribute name or value is unsafe.');
            }

            $validated[$name] = $value;
        }

        ksort($validated, SORT_STRING);
        $this->attributes = $validated;
    }

    /** @return array<non-empty-string, string|int|float|bool> */
    public function all(): array
    {
        return $this->attributes;
    }
}
