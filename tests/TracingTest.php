<?php

declare(strict_types=1);

namespace Contempt\Observability\Tests;

use Contempt\Observability\Tracing\Span;
use Contempt\Observability\Tracing\SpanAttributes;
use Contempt\Observability\Tracing\SpanKind;
use Contempt\Observability\Tracing\SpanName;
use Contempt\Observability\Tracing\SpanOptions;
use Contempt\Observability\Tracing\SpanScope;
use Contempt\Observability\Tracing\SpanStatus;
use Contempt\Observability\Tracing\Tracer;
use Contempt\Observability\Tracing\Tracing;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SpanAttributes::class)]
#[CoversClass(SpanName::class)]
#[CoversClass(SpanOptions::class)]
#[CoversClass(Tracing::class)]
final class TracingTest extends TestCase
{
    public function testRunMarksSuccessAndAlwaysEnds(): void
    {
        $span = new RecordingSpan();
        $tracing = new Tracing(new FixedTracer($span));

        $result = $tracing->run(
            new SpanName('http.server.request'),
            new SpanOptions(SpanKind::Server, new SpanAttributes(['http.request.method' => 'GET'])),
            static fn(): string => 'ok',
        );

        self::assertSame('ok', $result);
        self::assertSame([SpanStatus::Ok], $span->statuses);
        self::assertSame(1, $span->activations);
        self::assertSame(1, $span->scope->closes);
        self::assertSame(1, $span->ends);
    }

    public function testPrimaryFailureWinsOverBrokenTelemetryAndEndStillRuns(): void
    {
        $span = new RecordingSpan(failReporting: true, failEnd: true);
        $tracing = new Tracing(new FixedTracer($span));
        $primary = new \DomainException('business failure');

        try {
            $tracing->run(new SpanName('message.consume'), new SpanOptions(SpanKind::Consumer), static function () use ($primary): never {
                throw $primary;
            });
        } catch (\DomainException $error) {
            self::assertSame($primary, $error);
        }

        self::assertSame(1, $span->ends);
        self::assertSame(1, $span->scope->closes);
    }

    public function testOperationStillRunsWhenScopeActivationFails(): void
    {
        $span = new RecordingSpan(failActivation: true);
        $tracing = new Tracing(new FixedTracer($span));

        self::assertSame(
            'executed',
            $tracing->run(new SpanName('cache.load'), new SpanOptions(), static fn(): string => 'executed'),
        );
        self::assertSame(1, $span->activations);
        self::assertSame(1, $span->ends);
    }

    public function testAttributeLimitsRejectSecretsAndUnboundedCardinality(): void
    {
        self::assertSame(['db.system' => 'sqlite', 'retry.attempt' => 2], new SpanAttributes([
            'retry.attempt' => 2,
            'db.system' => 'sqlite',
        ])->all());

        foreach ([
            ['secret' => str_repeat('x', 1_025)],
            ['bad/key' => 'x'],
            array_fill_keys(range(1, 33), 'x'),
            ['object' => new \stdClass()],
        ] as $attributes) {
            try {
                new SpanAttributes($attributes);
                self::fail('Unsafe span attributes must fail before export.');
            } catch (\InvalidArgumentException) {
            }
        }

        $this->addToAssertionCount(1);
    }
}

final readonly class FixedTracer implements Tracer
{
    public function __construct(private Span $span) {}

    public function start(SpanName $name, SpanOptions $options = new SpanOptions()): Span
    {
        return $this->span;
    }
}

final class RecordingSpan implements Span
{
    /** @var list<SpanStatus> */
    public array $statuses = [];
    public int $ends = 0;
    public int $activations = 0;
    public readonly RecordingSpanScope $scope;

    public function __construct(
        private readonly bool $failReporting = false,
        private readonly bool $failEnd = false,
        private readonly bool $failActivation = false,
    ) {
        $this->scope = new RecordingSpanScope();
    }

    public function activate(): SpanScope
    {
        ++$this->activations;

        if ($this->failActivation) {
            throw new \RuntimeException('telemetry activation failed');
        }

        return $this->scope;
    }

    public function setStatus(SpanStatus $status, ?string $description = null): void
    {
        $this->statuses[] = $status;

        if ($this->failReporting) {
            throw new \RuntimeException('telemetry failed');
        }
    }

    public function setAttribute(string $name, string|int|float|bool $value): void {}

    public function addEvent(string $name, SpanAttributes $attributes = new SpanAttributes()): void {}

    public function recordException(\Throwable $error): void
    {
        if ($this->failReporting) {
            throw new \RuntimeException('telemetry failed');
        }
    }

    public function end(): void
    {
        ++$this->ends;

        if ($this->failEnd) {
            throw new \RuntimeException('telemetry end failed');
        }
    }
}

final class RecordingSpanScope implements SpanScope
{
    public int $closes = 0;

    public function close(): void
    {
        ++$this->closes;
    }
}
