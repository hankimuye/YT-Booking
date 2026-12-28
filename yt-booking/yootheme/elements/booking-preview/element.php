<?php
if (!defined('ABSPATH')) { exit; }

use YTBooking\POC02A\Preview;

return [
    'name' => Preview::ELEMENT,
    'title' => __('YT Booking Preview', 'yt-booking'),
    'group' => 'custom',
    'icon' => '${url:icon.svg}',
    'iconSmall' => '${url:icon.svg}',
    'element' => true,
    'width' => 440,
    'defaults' => ['fixture' => 'studio', 'heading' => '', 'show_rate' => true, 'style' => 'card', 'heading_tag' => 'h3'],
    'templates' => ['render' => __DIR__ . '/template.php'],
    'fields' => [
        'fixture' => ['label' => __('Demo accommodation', 'yt-booking'), 'type' => 'select',
            'options' => [__('Garden Studio (nightly)', 'yt-booking') => 'studio',
                __('Harbour Suite (nightly)', 'yt-booking') => 'suite', __('Hill Cottage (monthly)', 'yt-booking') => 'cottage']],
        'heading' => ['label' => __('Heading override', 'yt-booking'), 'type' => 'text',
            'description' => __('Leave empty to use the fictional accommodation name.', 'yt-booking')],
        'show_rate' => ['type' => 'checkbox', 'text' => __('Show sample rate', 'yt-booking')],
        'style' => ['label' => __('Presentation', 'yt-booking'), 'type' => 'select',
            'options' => [__('Theme card', 'yt-booking') => 'card', __('Plain', 'yt-booking') => 'plain']],
        'heading_tag' => ['label' => __('Heading level', 'yt-booking'), 'type' => 'select',
            'options' => ['H2' => 'h2', 'H3' => 'h3', 'H4' => 'h4']],
    ],
    'fieldset' => [
        'default' => ['type' => 'tabs', 'fields' => [
            ['title' => __('Content', 'yt-booking'), 'fields' => ['fixture', 'heading', 'show_rate']],
            ['title' => __('Settings', 'yt-booking'), 'fields' => ['style', 'heading_tag']],
        ]],
    ],
];
