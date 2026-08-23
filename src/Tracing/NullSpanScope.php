<?php

declare(strict_types=1);

namespace Contempt\Observability\Tracing;

final readonly class NullSpanScope implements SpanScope
{
    public function close(): void {}
}
