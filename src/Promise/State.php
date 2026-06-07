<?php

declare(strict_types=1);

namespace Fynn\Promise;

enum State
{
    case Pending;
    case Resolved;
    case Rejected;
}