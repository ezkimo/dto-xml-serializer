<?php

declare(strict_types=1);

namespace MMNewmedia\Xsd;

enum WhitespaceType: string
{
    case PRESERVE = 'preserve';
    case REPLACE = 'replace';
    case COLLAPSE = 'collapse';
}
