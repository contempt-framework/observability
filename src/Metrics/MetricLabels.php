<?php

declare(strict_types=1);

namespace Contempt\Observability\Metrics;

final readonly class MetricLabels
{
    /** @var array<non-empty-string, string|int|bool> */
    private array $labels;

    /** @param array<mixed, mixed> $labels */
    public function __construct(array $labels = [])
    {
        if (\count($labels) > 16) {
            throw new \InvalidArgumentException('A framework metric may have at most 16 controlled labels.');
        }

        $validated = [];

        foreach ($labels as $name => $value) {
            if (!\is_string($name) || preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $name) !== 1
                || (!\is_string($value) && !\is_int($value) && !\is_bool($value))
                || (\is_string($value) && (\strlen($value) > 128 || preg_match('/[\x00-\x1F\x7F]/', $value) === 1))) {
                throw new \InvalidArgumentException('Metric label name or value is unsafe.');
            }

            $validated[$name] = $value;
        }

        ksort($validated, SORT_STRING);
        $this->labels = $validated;
    }

    /** @return array<non-empty-string, string|int|bool> */
    public function all(): array
    {
        return $this->labels;
    }
}
