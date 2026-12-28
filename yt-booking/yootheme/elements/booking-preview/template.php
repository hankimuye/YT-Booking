<?php
if (!defined('ABSPATH')) { exit; }

use YTBooking\POC02A\Preview;

$props = is_array($props ?? null) ? $props : [];
$settings = Preview::settings($props);
$classes = $settings['style'] === 'card'
    ? ['ytb-booking-preview', 'uk-card uk-card-default uk-card-body uk-card-small uk-margin-remove-first-child']
    : ['ytb-booking-preview', 'uk-panel uk-margin-remove-first-child'];
// Preserve the Builder's normal wrapper attributes and theme styles.
$element = $this->el('article', ['class' => $classes, 'data-ytb-poc02a' => 'native']);
echo $element($props, $attrs ?? []);
echo Preview::content($props, true);
echo $element->end();
