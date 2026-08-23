<?php

declare(strict_types=1);

namespace Contempt\Observability\Tracing;

final readonly class Tracing
{
    public function __construct(private Tracer $tracer) {}

    /**
     * @template TResult
     * @param \Closure(): TResult $operation
     * @return TResult
     */
    public function run(SpanName $name, SpanOptions $options, \Closure $operation): mixed
    {
        try {
            $span = $this->tracer->start($name, $options);
        } catch (\Throwable) {
            return $operation();
        }

        try {
            $scope = $span->activate();
        } catch (\Throwable) {
            $scope = new NullSpanScope();
        }

        try {
            $result = $operation();

            try {
                $span->setStatus(SpanStatus::Ok);
            } catch (\Throwable) {
            }

            return $result;
        } catch (\Throwable $primary) {
            try {
                $span->recordException($primary);
                $span->setStatus(SpanStatus::Error, 'operation_failed');
            } catch (\Throwable) {
            }

            throw $primary;
        } finally {
            try {
                $scope->close();
            } catch (\Throwable) {
            }

            try {
                $span->end();
            } catch (\Throwable) {
            }
        }
    }
}
