<?php

declare(strict_types=1);

namespace Contempt\Observability\Tracing;

final readonly class NullSpan implements Span
{
    public function activate(): SpanScope
    {
        return new NullSpanScope();
    }

    public function setStatus(SpanStatus $status, ?string $description = null): void {}

    public function setAttribute(string $name, string|int|float|bool $value): void {}

    public function addEvent(string $name, SpanAttributes $attributes = new SpanAttributes()): void {}

    public function recordException(\Throwable $error): void {}

    public function end(): void {}
}
