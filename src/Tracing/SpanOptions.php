<?php

declare(strict_types=1);

namespace Contempt\Observability\Tracing;

use Contempt\Observability\Propagation\TraceContext;

final readonly class SpanOptions
{
    public function __construct(
        public SpanKind $kind = SpanKind::Internal,
        public SpanAttributes $attributes = new SpanAttributes(),
        public ?TraceContext $parent = null,
    ) {}
}
