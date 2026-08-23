<?php

declare(strict_types=1);

namespace Contempt\Observability\Tracing;

interface SpanScope
{
    public function close(): void;
}
