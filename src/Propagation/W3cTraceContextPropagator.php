<?php

declare(strict_types=1);

namespace Contempt\Observability\Propagation;

final readonly class W3cTraceContextPropagator implements TraceContextPropagator
{
    public function inject(TraceContext $context, TraceCarrier $carrier): void
    {
        $carrier->set('traceparent', $context->traceparent());

        if ($context->traceState !== null) {
            $carrier->set('tracestate', $context->traceState);
        }
    }

    public function extract(TraceCarrier $carrier): ?TraceContext
    {
        $parents = $carrier->values('traceparent');

        if (\count($parents) !== 1 || preg_match(
            '/^00-([0-9a-f]{32})-([0-9a-f]{16})-(00|01)$/D',
            $parents[0],
            $matches,
        ) !== 1) {
            return null;
        }

        $states = $carrier->values('tracestate');

        if (\count($states) > 1) {
            return null;
        }

        try {
            return new TraceContext(
                $matches[1],
                $matches[2],
                $matches[3] === '01',
                $states[0] ?? null,
            );
        } catch (\InvalidArgumentException) {
            return null;
        }
    }
}
