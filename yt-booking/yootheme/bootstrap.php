<?php
if (!defined('ABSPATH')) { exit; }

use YOOtheme\Builder;
use YTBooking\POC02A\NativeAdapter;

// Original module, loaded only on a supported active YOOtheme parent.
return [
    'extend' => [
        Builder::class => static function (Builder $builder): void {
            NativeAdapter::extendBuilder($builder);
        },
    ],
];
