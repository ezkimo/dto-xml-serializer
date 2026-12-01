<?php

declare(strict_types=1);

namespace MMNewmedia\Xsd;

/**
 * XSD processContents values for wildcard declarations.
 */
enum ProcessContentsType: string
{
    case SKIP = 'skip';
    case LAX = 'lax';
    case STRICT = 'strict';
}
