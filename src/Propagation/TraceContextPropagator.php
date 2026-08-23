<?php

declare(strict_types=1);

namespace Contempt\Observability\Propagation;

interface TraceContextPropagator
{
    public function inject(TraceContext $context, TraceCarrier $carrier): void;

    public function extract(TraceCarrier $carrier): ?TraceContext;
}
