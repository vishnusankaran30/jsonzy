<?php

declare(strict_types=1);

namespace Jsonzy;

enum Level: string
{
    case Breaks = 'breaks';   // a normal client stops working
    case Check = 'check';     // some clients can stop working
    case Safe = 'safe';       // a normal client does not notice
    case Same = 'same';
}
