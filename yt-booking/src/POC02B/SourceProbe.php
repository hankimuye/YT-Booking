<?php
declare(strict_types=1);
namespace YTBooking\POC02B;

use YTBooking\POC02A\NativeAdapter;
use YTBooking\POC01A\Diagnostics;

if (!defined('ABSPATH')) { exit; }

/** Fixed administrator-only proof; no arbitrary GraphQL input or emitted raw results. */
final class SourceProbe
{
    private const ACTION = 'ytb_poc02b_sources';

    public static function register(): void
    {
        add_action('admin_post_' . self::ACTION, [self::class, 'download']);
    }

    public static function controls(): void
    {
        echo '<h2>' . esc_html__('Dynamic content qualification (POC-02B)', 'yt-booking') . '</h2>';
        echo '<p>' . esc_html__('On a draft YOOtheme page, select a native element or Grid item, enable Dynamic Content and choose a source in YT Booking (Demo). Map public demo fields such as Title, Example rate, Demo image and Demo anchor link. This is not live availability or booking.', 'yt-booking') . '</p>';
        echo '<p>' . esc_html__('The report exercises the fixed synthetic catalog, native schema, queries and Builder mapping. It does not assess the actual visual editor, image display or saved layouts.', 'yt-booking') . '</p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="' . esc_attr(self::ACTION) . '">';
        wp_nonce_field(self::ACTION);
        submit_button(__('Run dynamic content checks and download JSON', 'yt-booking'));
        echo '</form>';
    }

    public static function download(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Access denied.', 'yt-booking'), '', ['response' => 403]);
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            wp_die(esc_html__('POST required.', 'yt-booking'), '', ['response' => 405]);
        }
        check_admin_referer(self::ACTION);
        if (!is_ssl()) {
            wp_die(esc_html__('HTTPS required.', 'yt-booking'), '', ['response' => 400]);
        }
        $json = wp_json_encode(self::report(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) { wp_die(esc_html__('Could not encode source report.', 'yt-booking'), '', ['response' => 500]); }
        nocache_headers();
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="YT_Booking_POC_02B_sources.json"');
        echo $json . "\n";
        exit;
    }

    private static function check(array &$checks, string $id, callable $fn): void
    {
        try { $checks[$id] = $fn() === true ? 'ready' : 'blocked'; }
        catch (\Throwable $ignored) { $checks[$id] = 'blocked'; }
    }

    private static function sameKeys(array $actual, array $expected): bool
    {
        sort($actual); sort($expected);
        return $actual === $expected;
    }

    private static function gql(mixed $source, string $query): array
    {
        $result = $source->query($query)->toArray();
        if (!empty($result['errors']) || !is_array($result['data'] ?? null)) {
            throw new \RuntimeException('source_query_failed');
        }
        return $result['data'];
    }

    private static function fieldMetadata(mixed $field): array
    {
        return is_array($field->config['metadata'] ?? null) ? $field->config['metadata'] : [];
    }

    private static function mappedNode(string $type, string $query, array $args, array $mapping, array $props = []): array
    {
        $map = [];
        foreach ($mapping as $target => $field) { $map[$target] = ['name' => $field]; }
        return ['type' => $type, 'props' => $props, 'source' => [
            'query' => ['name' => $query, 'arguments' => $args], 'props' => $map,
        ]];
    }

    private static function native(array &$checks): void
    {
        $state = NativeAdapter::status();
        if (!$state['active'] || in_array($state['state'], ['inactive','too_old','unsupported_version'], true)) { return; }
        try {
            if (!in_array($state['state'], ['module_queued','registered'], true) || !class_exists('YOOtheme\\Builder\\Source')) {
                $checks['source_registered'] = 'blocked'; return;
            }
            $app = \YOOtheme\Application::getInstance();
            $source = $app(\YOOtheme\Builder\Source::class);
            if (SourceAdapter::status() !== 'registered') { $checks['source_registered'] = 'blocked'; return; }
            $schema = $source->getSchema();
            $queryFields = $schema->getQueryType()->getFields();
            $location = $schema->getType(SourceAdapter::LOCATION_TYPE);
            $offer = $schema->getType(SourceAdapter::OFFER_TYPE);
            $checks['source_registered'] = $location !== null && $offer !== null &&
                count(array_intersect(SourceAdapter::QUERY_FIELDS, array_keys($queryFields))) === 4 ? 'ready' : 'blocked';
            if ($checks['source_registered'] !== 'ready') { return; }
        } catch (\Throwable $ignored) {
            $checks['source_registered'] = 'blocked'; return;
        }

        self::check($checks, 'schema_public_fields', static function () use ($location, $offer, $queryFields): bool {
            if (!self::sameKeys(array_keys($location->getFields()), array_merge(DemoCatalog::LOCATION_FIELDS, ['offers'])) ||
                !self::sameKeys(array_keys($offer->getFields()), DemoCatalog::OFFER_FIELDS)) { return false; }
            foreach (SourceAdapter::QUERY_FIELDS as $field) {
                $args = array_map(static fn($arg) => $arg->name, $queryFields[$field]->args);
                $expected = match ($field) {
                    'ytb_demo_location' => ['id'], 'ytb_demo_locations' => ['limit'],
                    'ytb_demo_offer' => ['id','location'], 'ytb_demo_offers' => ['location','limit'],
                };
                if (!self::sameKeys($args, $expected)) { return false; }
            }
            return true;
        });
        self::check($checks, 'editor_source_metadata', static function () use ($location, $offer, $queryFields): bool {
            foreach (SourceAdapter::QUERY_FIELDS as $id) {
                $metadata = self::fieldMetadata($queryFields[$id]);
                if (empty($metadata['label']) || empty($metadata['group']) || empty($metadata['fields'])) { return false; }
            }
            return ($location->config['metadata']['type'] ?? false) === true &&
                ($offer->config['metadata']['type'] ?? false) === true &&
                !empty(self::fieldMetadata($location->getFields()['offers'])['label']) &&
                !empty(self::fieldMetadata($offer->getFields()['image'])['label']) &&
                !empty(self::fieldMetadata($offer->getFields()['link'])['label']);
        });
        self::check($checks, 'graphql_locations', static function () use ($source): bool {
            $r = self::gql($source, '{ locations: ytb_demo_locations(limit: 999) { demo_id title country } location: ytb_demo_location(id: "spain") { demo_id title } }');
            return array_column($r['locations'], 'demo_id') === ['portugal','usa','spain'] &&
                ($r['location']['demo_id'] ?? null) === 'spain' && !empty($r['location']['title']);
        });
        self::check($checks, 'graphql_offer_filters', static function () use ($source): bool {
            $r = self::gql($source, '{ portugal: ytb_demo_offers(location: "portugal", limit: 4) { demo_id location_id sample_rate } spain: ytb_demo_offers(location: "spain") { demo_id location_id sample_rate } all: ytb_demo_offers(limit: 999) { demo_id } one: ytb_demo_offers(limit: 1) { demo_id } }');
            return array_column($r['portugal'], 'demo_id') === ['studio','room'] &&
                array_column($r['portugal'], 'location_id') === ['portugal','portugal'] &&
                array_column($r['spain'], 'demo_id') === ['cottage'] && str_contains($r['spain'][0]['sample_rate'], '900.00') &&
                array_column($r['all'], 'demo_id') === ['studio','room','suite','cottage'] &&
                array_column($r['one'], 'demo_id') === ['studio'];
        });
        self::check($checks, 'graphql_parent_scope', static function () use ($source): bool {
            $r = self::gql($source, '{ ytb_demo_locations { demo_id offers(limit: 4) { demo_id location_id } } }');
            $expected = ['portugal'=>['studio','room'], 'usa'=>['suite'], 'spain'=>['cottage']];
            $rows = $r['ytb_demo_locations'];
            if (count($rows) !== 3) { return false; }
            foreach ($rows as $row) {
                $id = $row['demo_id'];
                if (!isset($expected[$id]) || array_column($row['offers'], 'demo_id') !== $expected[$id]) { return false; }
                foreach ($row['offers'] as $offer) { if ($offer['location_id'] !== $id) { return false; } }
            }
            return true;
        });
        self::check($checks, 'graphql_invalid_scope', static function () use ($source): bool {
            $r = self::gql($source, '{ wrong: ytb_demo_offer(id: "suite", location: "spain") { demo_id } invalid: ytb_demo_offers(location: "../../missing") { demo_id } none: ytb_demo_location(id: "missing") { demo_id } zero: ytb_demo_offers(limit: 0) { demo_id } valid: ytb_demo_offer(id: "suite", location: "usa") { demo_id } }');
            return array_key_exists('wrong',$r) && $r['wrong'] === null && $r['invalid'] === [] &&
                array_key_exists('none',$r) && $r['none'] === null && $r['zero'] === [] &&
                ($r['valid']['demo_id'] ?? null) === 'suite';
        });
        self::check($checks, 'graphql_private_field_rejected', static function () use ($source): bool {
            // Fixed invented field: validation must reject an undeclared/private field, no query supplied by the administrator.
            $r = $source->query('{ ytb_demo_offer { demo_id private_booking_token } }')->toArray();
            return !empty($r['errors']) && empty($r['data']);
        });
        self::check($checks, 'schema_reuse_scope_isolation', static function () use ($source, $schema, $app): bool {
            $q = 'query DemoOffers($location: String) { ytb_demo_offers(location: $location) { demo_id location_id } }';
            $first = $source->query($q, null, null, ['location'=>'portugal'])->toArray();
            $second = $source->query($q, null, null, ['location'=>'usa'])->toArray();
            $third = $source->query($q, null, null, ['location'=>'portugal'])->toArray();
            return $app(\YOOtheme\Builder\Source::class) === $source && $source->getSchema() === $schema &&
                empty($first['errors']) && empty($second['errors']) && empty($third['errors']) &&
                array_column($first['data']['ytb_demo_offers'], 'demo_id') === ['studio','room'] &&
                array_column($second['data']['ytb_demo_offers'], 'demo_id') === ['suite'] &&
                $first['data'] === $third['data'];
        });

        self::check($checks, 'native_text_mapping', static function () use ($app): bool {
            $builder = $app(\YOOtheme\Builder::class);
            $node = self::mappedNode('text', 'ytb_demo_offer', ['id'=>'cottage','location'=>'spain'], ['content'=>'sample_rate'],
                ['content'=>'', 'html_element'=>'p']);
            $html = $builder->render(json_encode($node, JSON_THROW_ON_ERROR));
            return is_string($html) && str_contains($html, '900.00');
        });
        self::check($checks, 'native_grid_mapping', static function () use ($app): bool {
            $builder = $app(\YOOtheme\Builder::class);
            $type = $builder->getType('grid');
            if (!$type) { return false; }
            // Execute the normal Builder transforms (including list repetition), not its image resize/render pipeline.
            $item = self::mappedNode('grid_item', 'ytb_demo_offers', ['location'=>'portugal','limit'=>4],
                ['title'=>'title','meta'=>'sample_rate','content'=>'description','image'=>'image','image_alt'=>'image_alt','link'=>'link']);
            $node = ['type'=>'grid', 'props'=>$type->defaults, 'children'=>[$item]];
            $grid = $builder->load(json_encode($node, JSON_THROW_ON_ERROR), ['context'=>'render']);
            if (!is_object($grid) || count($grid->children ?? []) !== 2) { return false; }
            $rows = DemoCatalog::offers('portugal');
            foreach ($grid->children as $i=>$child) {
                foreach (['title'=>'title','meta'=>'sample_rate','content'=>'description','image'=>'image','image_alt'=>'image_alt','link'=>'link'] as $prop=>$key) {
                    if (($child->props[$prop] ?? null) !== $rows[$i][$key]) { return false; }
                }
            }
            return true;
        });
        self::check($checks, 'native_image_button_mapping', static function () use ($app): bool {
            $builder = $app(\YOOtheme\Builder::class);
            $row = DemoCatalog::offer('suite','usa');
            $image = self::mappedNode('image','ytb_demo_offer',['id'=>'suite','location'=>'usa'],['image'=>'image','image_alt'=>'image_alt']);
            $imageNode = $builder->load(json_encode($image,JSON_THROW_ON_ERROR),['context'=>'render']);
            if (!is_object($imageNode) || ($imageNode->props['image'] ?? null) !== $row['image'] ||
                ($imageNode->props['image_alt'] ?? null) !== $row['image_alt']) { return false; }
            $button = $builder->getType('button');
            if (!$button) { return false; }
            $item = self::mappedNode('button_item','ytb_demo_offer',['id'=>'suite','location'=>'usa'],
                ['content'=>'title','link'=>'link']);
            $buttonNode = $builder->load(json_encode(['type'=>'button','props'=>$button->defaults,'children'=>[$item]],JSON_THROW_ON_ERROR),['context'=>'render']);
            return is_object($buttonNode) && count($buttonNode->children ?? []) === 1 &&
                ($buttonNode->children[0]->props['content'] ?? null) === $row['title'] &&
                ($buttonNode->children[0]->props['link'] ?? null) === $row['link'];
        });
    }

    public static function report(): array
    {
        global $wp_version;
        $checks = array_fill_keys([
            'catalog_public_projection','catalog_scope_bounds','catalog_local_media_and_links',
            'source_registered','schema_public_fields','editor_source_metadata','graphql_locations','graphql_offer_filters',
            'graphql_parent_scope','graphql_invalid_scope','graphql_private_field_rejected','schema_reuse_scope_isolation',
            'native_text_mapping','native_grid_mapping','native_image_button_mapping',
        ], 'not_checked');

        self::check($checks,'catalog_public_projection',static function (): bool {
            $locations = DemoCatalog::locations(); $offers = DemoCatalog::offers();
            if (count($locations) !== 3 || count($offers) !== 4) { return false; }
            foreach ($locations as $row) { if (!self::sameKeys(array_keys($row), DemoCatalog::LOCATION_FIELDS)) { return false; } }
            foreach ($offers as $row) { if (!self::sameKeys(array_keys($row), DemoCatalog::OFFER_FIELDS)) { return false; } }
            return str_contains(DemoCatalog::offer('cottage')['sample_rate'],'900.00');
        });
        self::check($checks,'catalog_scope_bounds',static function (): bool {
            return array_column(DemoCatalog::offers('portugal'),'demo_id') === ['studio','room'] &&
                array_column(DemoCatalog::offers('spain'),'demo_id') === ['cottage'] &&
                count(DemoCatalog::offers('all',PHP_INT_MAX)) === 4 && count(DemoCatalog::offers('all',1)) === 1 &&
                DemoCatalog::offers('missing') === [] && DemoCatalog::offers(['portugal']) === [] &&
                DemoCatalog::offers('all',0) === [] && DemoCatalog::offers('all','1') === [] &&
                DemoCatalog::offer('suite','spain') === null && DemoCatalog::location('all') === null &&
                SourceAdapter::resolveLocationOffers(['demo_id'=>'all'],[]) === [] &&
                SourceAdapter::resolveOffer(null,['id'=>null]) === null;
        });
        self::check($checks,'catalog_local_media_and_links',static function (): bool {
            $asset = dirname(__DIR__,2) . '/assets/demo-accommodation.png';
            $row = DemoCatalog::offer('cottage');
            return is_readable($asset) && str_starts_with($row['image'],'/') && !str_starts_with($row['image'],'//') &&
                str_ends_with($row['image'],'/assets/demo-accommodation.png') &&
                $row['link'] === '#ytb-demo-offer-cottage' && DemoCatalog::location('spain')['link'] === '#ytb-demo-location-spain' &&
                !empty($row['image_alt']) && !empty($row['notice']);
        });
        self::native($checks);
        $state = NativeAdapter::status();
        $passed = count(array_filter($checks, static fn($s) => $s === 'ready'));
        $outcome = 'blocked';
        if ($passed === count($checks)) { $outcome = $state['exact_target'] ? 'source_probe_passed' : 'source_preview_other_version'; }
        elseif ($passed === 3 && in_array($state['state'], ['inactive','too_old','unsupported_version'],true)) {
            $outcome = 'standalone_catalog_passed';
        }
        return [
            'format'=>'yt-booking-poc02b-sources-v1', 'build'=>Diagnostics::VERSION, 'round'=>'POC-02B',
            'generated_utc'=>gmdate('Y-m-d\TH:i:s\Z'),
            'platform'=>['wordpress'=>Diagnostics::numericVersion($wp_version ?? null),
                'php'=>PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION,'yootheme'=>$state],
            'source_state'=>SourceAdapter::status(),
            'outcome'=>$outcome,'ready_checks'=>$passed,'total_checks'=>count($checks),
            'qualification'=>'not_checked','booking_enabled'=>false,'real_data_used'=>false,
            'manual_builder_source_selection_mapping_preview_save'=>'not_checked',
            'manual_standalone_theme'=>'not_checked',
            'checks'=>$checks,
        ];
    }
}
