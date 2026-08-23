<?php

declare(strict_types=1);

namespace Contempt\Observability\Tracing;

interface Tracer
{
    public function start(SpanName $name, SpanOptions $options = new SpanOptions()): Span;
}
