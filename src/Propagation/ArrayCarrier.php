<?php

declare(strict_types=1);

namespace Contempt\Observability\Propagation;

final class ArrayCarrier implements TraceCarrier
{
    /** @var array<string, list<string>> */
    private array $values = [];

    /** @param array<string, string|list<string>> $values */
    public function __construct(array $values = [])
    {
        foreach ($values as $name => $value) {
            $canonical = self::name($name);

            if (isset($this->values[$canonical])) {
                throw new \InvalidArgumentException(\sprintf('Trace carrier field "%s" is duplicate.', $canonical));
            }

            $entries = \is_string($value) ? [$value] : $value;

            if ($entries === []) {
                throw new \InvalidArgumentException('Trace carrier fields must contain at least one value.');
            }

            foreach ($entries as $entry) {
                self::value($entry);
            }

            $this->values[$canonical] = array_values($entries);
        }

        ksort($this->values, SORT_STRING);
    }

    public function values(string $name): array
    {
        return $this->values[self::name($name)] ?? [];
    }

    public function get(string $name): ?string
    {
        $values = $this->values($name);

        return \count($values) === 1 ? $values[0] : null;
    }

    public function set(string $name, string $value): void
    {
        $canonical = self::name($name);
        self::value($value);
        $this->values[$canonical] = [$value];
        ksort($this->values, SORT_STRING);
    }

    /** @return array<string, string|list<string>> */
    public function all(): array
    {
        $result = [];

        foreach ($this->values as $name => $values) {
            $result[$name] = \count($values) === 1 ? $values[0] : $values;
        }

        return $result;
    }

    private static function name(string $name): string
    {
        if (preg_match('/^[!#$%&\'*+.^_`|~0-9A-Za-z-]{1,128}$/D', $name) !== 1) {
            throw new \InvalidArgumentException('Trace carrier field name is invalid.');
        }

        return strtolower($name);
    }

    private static function value(string $value): void
    {
        if (\strlen($value) > 8_192 || preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            throw new \InvalidArgumentException('Trace carrier field value is invalid or too large.');
        }
    }
}
