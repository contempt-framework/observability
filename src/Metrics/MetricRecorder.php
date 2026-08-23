<?php

declare(strict_types=1);

namespace Contempt\Observability\Metrics;

interface MetricRecorder
{
    public function add(MetricName $name, int|float $delta, MetricLabels $labels = new MetricLabels()): void;

    public function record(MetricName $name, int|float $value, MetricLabels $labels = new MetricLabels()): void;
}
