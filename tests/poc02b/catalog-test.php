<?php
// PHP mock-only harness; actual theme service/schema/Builder requires the designated WP test site.
declare(strict_types=1);
namespace {
    define('ABSPATH', __DIR__);
    function __(string $text, string $domain = ''): string { return $text; }
    function esc_html(string $text): string { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8', false); }
    function esc_url_raw(string $url): string { return $url; }
    function plugins_url(string $path, string $plugin): string { return 'https://test.invalid/wp-content/plugins/yt-booking/' . $path; }
    function wp_make_link_relative(string $url): string { return (string)parse_url($url, PHP_URL_PATH); }
    function check(bool $v, string $id): void { if (!$v) { throw new \RuntimeException($id); } }
}
namespace YTBooking\POC02A {
    final class NativeAdapter { public static bool $active = true; public static function status(): array {
        return ['active'=>self::$active,'state'=>self::$active ? 'registered' : 'inactive']; } }
}
namespace {
    use YTBooking\POC02A\NativeAdapter;
    use YTBooking\POC02B\{DemoCatalog,SourceAdapter};
    foreach (['POC02A/Preview','POC02B/DemoCatalog','POC02B/SourceAdapter'] as $name) require __DIR__ . '/../../yt-booking/src/' . $name . '.php';
    $locations=DemoCatalog::locations();
    $offers=DemoCatalog::offers();
    check(count($locations)===3 && count($offers)===4,'counts');
    foreach($locations as $row) check(array_keys($row)===DemoCatalog::LOCATION_FIELDS,'location fields');
    foreach($offers as $row) check(array_keys($row)===DemoCatalog::OFFER_FIELDS,'offer fields');
    check(array_column(DemoCatalog::offers('portugal'),'demo_id')===['studio','room'],'scope Portugal');
    check(array_column(DemoCatalog::offers('usa'),'demo_id')===['suite'],'scope USA');
    check(array_column(DemoCatalog::offers('spain'),'demo_id')===['cottage'],'scope Spain');
    check(DemoCatalog::offers('all',1)===[$offers[0]],'limit one');
    check(DemoCatalog::offers('all',PHP_INT_MAX)===$offers,'upper limit');
    foreach([0,-1,false,null,[], '4'] as $bad) check(DemoCatalog::offers('all',$bad)===[],'invalid limit');
    foreach(['',null,[],true,'../../x'] as $bad) check(DemoCatalog::offers($bad)===[],'invalid scope');
    check(DemoCatalog::offer('suite','spain')===null,'mismatch scope');
    check(DemoCatalog::location('all')===null,'invalid single scope');
    check(SourceAdapter::resolveOffer(null,['id'=>null])===null,'explicit null does not default');
    check(SourceAdapter::resolveLocationOffers($locations[0],[])===DemoCatalog::offers('portugal'),'parent scoped');
    check(SourceAdapter::resolveLocationOffers(['demo_id'=>'all'],[])===[],'parent all rejected');
    check(DemoCatalog::offer('cottage')['sample_rate']==='Example rate: EUR 900.00 per month','exact example rate');
    check(DemoCatalog::offer('studio')['image']==='/wp-content/plugins/yt-booking/assets/demo-accommodation.png','local image');
    check(DemoCatalog::offer('studio')['link']==='#ytb-demo-offer-studio','local anchor');
    $source=new class {
        public array $types=[]; public array $query=[]; public int $calls=0;
        public function hasType(string $type): bool { return isset($this->types[$type]); }
        public function objectType(string $type,array $config): void { $this->types[$type]=$config; $this->calls++; }
        public function queryType(array $config): void { $this->query=$config; $this->calls++; }
    };
    NativeAdapter::$active=false; SourceAdapter::register($source);
    check($source->calls===0 && SourceAdapter::status()==='native_unavailable','inactive native gate');
    NativeAdapter::$active=true; SourceAdapter::register($source); SourceAdapter::register($source);
    check($source->calls===3 && SourceAdapter::status()==='registered','register once per service');
    check(array_keys($source->query['fields'])===SourceAdapter::QUERY_FIELDS,'unique queries');
    check(array_keys($source->types[SourceAdapter::LOCATION_TYPE]['fields'])===array_merge(DemoCatalog::LOCATION_FIELDS,['offers']),'location schema');
    check(array_keys($source->types[SourceAdapter::OFFER_TYPE]['fields'])===DemoCatalog::OFFER_FIELDS,'offer schema');
    foreach($source->query['fields'] as $field) check(is_callable($field['extensions']['call']),'static callable');
    $collision=clone $source; $before=$collision->calls; SourceAdapter::register($collision);
    check($collision->calls===$before && SourceAdapter::status()==='type_collision','collision no overwrite');
    echo "Catalog and mock registration checks passed. Actual GraphQL/Builder not executed.\n";
}
