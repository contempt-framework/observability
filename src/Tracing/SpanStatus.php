<?php

declare(strict_types=1);

namespace Contempt\Observability\Tracing;

enum SpanStatus: string
{
    case Unset = 'unset';
    case Ok = 'ok';
    case Error = 'error';
}
