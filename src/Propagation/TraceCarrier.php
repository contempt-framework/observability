<?php

declare(strict_types=1);

namespace Contempt\Observability\Propagation;

interface TraceCarrier
{
    /** @return list<string> */
    public function values(string $name): array;

    public function set(string $name, string $value): void;
}
