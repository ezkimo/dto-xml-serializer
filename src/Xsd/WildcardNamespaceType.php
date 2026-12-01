<?php

declare(strict_types=1);

namespace MMNewmedia\Xsd;

/**
 * XSD wildcard namespace constraint tokens for xs:any and xs:anyAttribute.
 */
enum WildcardNamespaceType: string
{
    case ANY = '##any';
    case OTHER = '##other';
    case LOCAL = '##local';
    case TARGET = '##targetNamespace';
}
