<?php

declare(strict_types=1);

namespace Contempt\Observability\Tests;

use Contempt\Observability\Metrics\MetricLabels;
use Contempt\Observability\Metrics\MetricName;
use Contempt\Observability\Propagation\ArrayCarrier;
use Contempt\Observability\Propagation\TraceContext;
use Contempt\Observability\Propagation\W3cTraceContextPropagator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ArrayCarrier::class)]
#[CoversClass(MetricLabels::class)]
#[CoversClass(MetricName::class)]
#[CoversClass(TraceContext::class)]
#[CoversClass(W3cTraceContextPropagator::class)]
final class TraceContextTest extends TestCase
{
    public function testTraceparentRoundTripIsCanonicalAndCaseInsensitiveAtCarrierBoundary(): void
    {
        $context = new TraceContext(
            '4bf92f3577b34da6a3ce929d0e0e4736',
            '00f067aa0ba902b7',
            true,
            'vendor=value',
        );
        $carrier = new ArrayCarrier(['TrAcEsTaTe' => 'old=ignored']);
        $propagator = new W3cTraceContextPropagator();

        $propagator->inject($context, $carrier);
        $extracted = $propagator->extract($carrier);

        self::assertEquals($context, $extracted);
        self::assertSame('00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01', $carrier->get('traceparent'));
        self::assertSame('vendor=value', $carrier->get('tracestate'));
        self::assertSame(['traceparent', 'tracestate'], array_keys($carrier->all()));
    }

    public function testMalformedOrAmbiguousTraceContextIsRejectedAsAbsent(): void
    {
        $invalid = [
            '',
            '00-' . str_repeat('0', 32) . '-00f067aa0ba902b7-01',
            '00-4bf92f3577b34da6a3ce929d0e0e4736-' . str_repeat('0', 16) . '-01',
            '00-4BF92F3577B34DA6A3CE929D0E0E4736-00f067aa0ba902b7-01',
            '01-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01-extra',
            '00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-ff',
        ];
        $propagator = new W3cTraceContextPropagator();

        foreach ($invalid as $traceparent) {
            self::assertNull($propagator->extract(new ArrayCarrier(['traceparent' => $traceparent])));
        }

        self::assertNull($propagator->extract(new ArrayCarrier([
            'traceparent' => [
                '00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01',
                '00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01',
            ],
        ])));
    }

    public function testMetricNamesAndLabelsRejectUnboundedOrUnsafeDimensions(): void
    {
        self::assertSame('http.server.duration', (string) new MetricName('http.server.duration'));
        $labels = new MetricLabels(['method' => 'GET', 'status' => 200, 'cached' => false]);
        self::assertSame(['cached' => false, 'method' => 'GET', 'status' => 200], $labels->all());

        foreach ([
            static fn(): object => new MetricName('HTTP Requests'),
            static fn(): object => new MetricLabels(['request_id' => str_repeat('x', 129)]),
            static fn(): object => new MetricLabels(array_fill_keys(range(1, 17), 'x')),
            static fn(): object => new MetricLabels(['bad/key' => 'x']),
        ] as $factory) {
            try {
                $factory();
                self::fail('Unsafe metric cardinality must fail before export.');
            } catch (\InvalidArgumentException $error) {
                self::assertNotSame('', $error->getMessage());
            }
        }
    }
}
