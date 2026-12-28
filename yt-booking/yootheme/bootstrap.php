<?php
if (!defined('ABSPATH')) { exit; }

use YOOtheme\Builder;
use YTBooking\POC02A\NativeAdapter;
use YTBooking\POC02B\SourceAdapter;

// Original module, loaded only on a supported active YOOtheme parent.
return [
    'events' => ['source.init' => [SourceAdapter::class => 'register']],
    'extend' => [
        Builder::class => static function (Builder $builder): void {
            NativeAdapter::extendBuilder($builder);
        },
    ],
];
