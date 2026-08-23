<?php

declare(strict_types=1);

namespace Contempt\Observability\Propagation;

final readonly class TraceContext
{
    public function __construct(
        public string $traceId,
        public string $spanId,
        public bool $sampled,
        public ?string $traceState = null,
    ) {
        if (preg_match('/^[0-9a-f]{32}$/D', $traceId) !== 1 || $traceId === str_repeat('0', 32)) {
            throw new \InvalidArgumentException('W3C trace id must be 16 non-zero lower-case hexadecimal bytes.');
        }

        if (preg_match('/^[0-9a-f]{16}$/D', $spanId) !== 1 || $spanId === str_repeat('0', 16)) {
            throw new \InvalidArgumentException('W3C span id must be 8 non-zero lower-case hexadecimal bytes.');
        }

        if ($traceState !== null) {
            self::validateTraceState($traceState);
        }
    }

    public function traceparent(): string
    {
        return \sprintf('00-%s-%s-%s', $this->traceId, $this->spanId, $this->sampled ? '01' : '00');
    }

    private static function validateTraceState(string $state): void
    {
        if ($state === '' || \strlen($state) > 512 || preg_match('/[^\x20-\x7E]/', $state) === 1) {
            throw new \InvalidArgumentException('W3C tracestate is empty, too large or contains non-printable bytes.');
        }

        $keys = [];

        foreach (explode(',', $state) as $member) {
            $parts = explode('=', trim($member), 2);

            if (\count($parts) !== 2 || preg_match('/^[a-z0-9][a-z0-9_\-*\/]{0,255}(?:@[a-z0-9][a-z0-9_\-*\/]{0,240})?$/D', $parts[0]) !== 1
                || $parts[1] === '' || \strlen($parts[1]) > 256 || preg_match('/[,=\x00-\x1F\x7F]/', $parts[1]) === 1
                || isset($keys[$parts[0]])) {
                throw new \InvalidArgumentException('W3C tracestate member is malformed or duplicate.');
            }

            $keys[$parts[0]] = true;
        }

        if (\count($keys) > 32) {
            throw new \InvalidArgumentException('W3C tracestate contains more than 32 list members.');
        }
    }
}
