<?php
declare(strict_types=1);
namespace YTBooking\POC02C;

if (!defined('ABSPATH')) { exit; }

/** Two immutable, plugin-owned examples. Never read arbitrary/user-supplied JSON. */
final class PresetCatalog
{
    public const FORMAT = 'yt-booking-poc02c-presets-v1';
    public const MAPPING = ['title'=>'title','meta'=>'sample_rate','content'=>'description','image'=>'image','image_alt'=>'image_alt'];

    public static function read(): array
    {
        $path = dirname(__DIR__, 2) . '/yootheme/presets/manifest.json';
        $raw = is_readable($path) ? file_get_contents($path, false, null, 0, 32769) : false;
        if (!is_string($raw) || strlen($raw) > 32768) { throw new \RuntimeException('preset_manifest_unavailable'); }
        $data = json_decode($raw, true, 24, JSON_THROW_ON_ERROR);
        if (!is_array($data) || !self::valid($data)) { throw new \RuntimeException('preset_manifest_invalid'); }
        return $data;
    }

    /** This proof admits only the two expected trees and their bounded public mapping. */
    public static function valid(array $data): bool
    {
        if (array_keys($data) !== ['format','element','layout'] || $data['format'] !== self::FORMAT) { return false; }
        $e = $data['element']; $l = $data['layout'];
        if (!is_array($e) || !is_array($l) || array_keys($e) !== ['id','node'] ||
            array_keys($l) !== ['id','node'] || $e['id'] !== 'ytb-long-stay-example' ||
            $l['id'] !== 'ytb-accommodation-directory-example') { return false; }
        if ($e['node'] !== ['type'=>'ytb_booking_preview','props'=>['fixture'=>'cottage','heading'=>'',
            'show_rate'=>true,'style'=>'card','heading_tag'=>'h3']]) { return false; }

        $mapping = [];
        foreach (self::MAPPING as $target=>$field) { $mapping[$target] = ['name'=>$field]; }
        // Exact allowed structure and fields; no executable, arbitrary HTML, remote URLs, link or hidden nodes.
        return $l['node'] === ['type'=>'layout','version'=>'5.0.60','children'=>[
            ['type'=>'section','props'=>['style'=>'default'],'children'=>[
                ['type'=>'row','props'=>['layout'=>''],'children'=>[
                    ['type'=>'column','props'=>[],'children'=>[
                        ['type'=>'headline','props'=>['content'=>'Demo accommodations','title_element'=>'h2']],
                        ['type'=>'text','props'=>['content'=>'Fictional rental examples and sample rates only. Booking is not available.']],
                        ['type'=>'grid','props'=>['grid_default'=>'1','grid_medium'=>'2','show_link'=>false],'children'=>[
                            ['type'=>'grid_item','props'=>[],'source'=>[
                                'query'=>['name'=>'ytb_demo_offers','arguments'=>['location'=>'all','limit'=>4]],
                                'props'=>$mapping,
                            ]],
                        ]],
                    ]],
                ]],
            ]],
        ]];
    }

    /** JSON preserves the native object shape for empty props. Labels are translatable. */
    public static function payload(): array
    {
        $manifest = self::read();
        $element = $manifest['element']['node'];
        $layout = $manifest['layout']['node'];
        self::objectProps($layout);
        return ['format'=>self::FORMAT, 'tab'=>__('YT Booking', 'yt-booking'),
            'element'=>['id'=>$manifest['element']['id'], 'title'=>__('Long-stay accommodation (demo)', 'yt-booking'),
                'description'=>__('An editable card with a fictional monthly rental and sample rate.', 'yt-booking'),
                'action'=>__('Insert element', 'yt-booking'), 'node'=>$element],
            'layout'=>['id'=>$manifest['layout']['id'], 'title'=>__('Accommodation directory (demo)', 'yt-booking'),
                'description'=>__('A responsive grid of four fictional offers using native Dynamic Content. Choose append to retain your current page.', 'yt-booking'),
                'action'=>__('Use layout', 'yt-booking'), 'node'=>$layout]];
    }

    private static function objectProps(array &$node): void
    {
        if (array_key_exists('props', $node) && $node['props'] === []) { $node['props'] = (object)[]; }
        if (isset($node['children'])) {
            foreach ($node['children'] as &$child) { self::objectProps($child); }
            unset($child);
        }
    }
}
