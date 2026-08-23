<?php

declare(strict_types=1);

namespace Contempt\Observability\Tracing;

final readonly class NullTracer implements Tracer
{
    public function start(SpanName $name, SpanOptions $options = new SpanOptions()): Span
    {
        return new NullSpan();
    }
}
