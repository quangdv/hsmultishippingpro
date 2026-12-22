<?php
/**
 * Business contract tests for hsmultishippingpro (no installed shop required).
 */

define('_PS_VERSION_', '9.0.0');

$module_root = dirname(__DIR__) . '/src/hsmultishippingpro';
require_once $module_root . '/classes/HsMsAllocation.php';
require_once $module_root . '/classes/HsMsCartService.php';

$failures = array();

function assertSame($expected, $actual, $label, &$failures)
{
    if ($expected !== $actual) {
        $failures[] = $label . ' | expected: ' . var_export($expected, true) . ' | actual: ' . var_export($actual, true);
    }
}

function assertTrue($condition, $label, &$failures)
{
    if (!$condition) {
        $failures[] = $label . ' | expected true';
    }
}

// 1. Composite item key contract
assertSame('12:34:0', HsMsAllocation::makeItemKey(12, 34, 0), 'makeItemKey basic', $failures);
assertSame('12:0:5', HsMsAllocation::makeItemKey('12', 0, '5'), 'makeItemKey casts ints', $failures);

// 2. Proportional product slicing contract
$base = array(
    'id_product' => 10,
    'id_product_attribute' => 2,
    'id_address_delivery' => 1,
    'cart_quantity' => 5,
    'quantity' => 5,
    'total' => 100.0,
    'total_wt' => 120.0,
    'total_customization' => 25.0,
    'total_customization_wt' => 30.0,
    'weight' => 0.75,
);
$slice = HsMsCartService::sliceProductLine($base, 2, 99);
assertSame(99, $slice['id_address_delivery'], 'slice updates address', $failures);
assertSame(2, $slice['cart_quantity'], 'slice updates cart_quantity', $failures);
assertSame(2, $slice['quantity'], 'slice updates quantity', $failures);
assertSame(40.0, $slice['total'], 'slice scales total excl tax', $failures);
assertSame(48.0, $slice['total_wt'], 'slice scales total incl tax', $failures);
assertSame(10.0, $slice['total_customization'], 'slice scales customization excl tax', $failures);
assertSame(12.0, $slice['total_customization_wt'], 'slice scales customization incl tax', $failures);
assertSame(0.75, $slice['weight'], 'slice preserves unit weight', $failures);

// 3. Carrier compatibility package grouping contract
$products = array(
    array('id_product' => 1, 'carrier_list' => array(2 => 2, 3 => 3)),
    array('id_product' => 2, 'carrier_list' => array(3 => 3, 4 => 4)),
    array('id_product' => 3, 'carrier_list' => array(9 => 9)),
);
$packages = HsMsCartService::groupProductsByCommonCarriers($products);
assertSame(2, count($packages), 'groups compatible carriers into 2 minimal packages', $failures);
assertSame(2, count($packages[0]['product_list']), 'first package combines products sharing carrier 3', $failures);
assertSame(array(3 => 3), $packages[0]['carrier_list'], 'first package intersects carrier list to carrier 3', $failures);
assertSame(1, count($packages[1]['product_list']), 'second package isolates incompatible product 3', $failures);

// 4. resolvePackageAddressId contract (using lightweight stub)
class Cart
{
    public $id_address_delivery = 7;
}
$stub_cart = new Cart();
assertSame(42, HsMsCartService::resolvePackageAddressId($stub_cart, array(array('id_address_delivery' => 42))), 'resolvePackageAddressId uses product address', $failures);
assertSame(7, HsMsCartService::resolvePackageAddressId($stub_cart, array()), 'resolvePackageAddressId falls back to cart address', $failures);

// 5. Security & packaging hygiene checks inside src/hsmultishippingpro
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($module_root, RecursiveDirectoryIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);
$missing_index = array();
$found_config_xml = false;
$crlf_files = array();

if (!file_exists($module_root . '/index.php')) {
    $missing_index[] = $module_root;
}
foreach ($iterator as $item) {
    $path = $item->getPathname();
    if ($item->isDir()) {
        if (!file_exists($path . '/index.php')) {
            $missing_index[] = $path;
        }
    } elseif ($item->isFile()) {
        if (strtolower($item->getFilename()) === 'config.xml') {
            $found_config_xml = true;
        }
        $ext = strtolower($item->getExtension());
        if (in_array($ext, array('php', 'tpl', 'js', 'css', 'txt', 'md'), true)) {
            $content = file_get_contents($path);
            if (strpos($content, "\r\n") !== false) {
                $crlf_files[] = $path;
            }
        }
    }
}
assertSame(array(), $missing_index, 'every directory has index.php guard', $failures);
assertTrue(!$found_config_xml, 'no runtime config.xml in source tree', $failures);
assertSame(array(), $crlf_files, 'all text files use LF line endings', $failures);

// 6. CSS hygiene: no arbitrary !important
$css = file_get_contents($module_root . '/views/css/front.css');
assertTrue(strpos($css, '!important') === false, 'front.css contains no !important', $failures);

// 7. Override hygiene: Cart override stays minimal and delegates to HsMsCartService
$override = file_get_contents($module_root . '/override/classes/Cart.php');
assertTrue(strpos($override, 'HsMsCartService::isCartMultiShipping') !== false, 'Cart override delegates multi-shipping check', $failures);
assertTrue(strpos($override, 'HsMsCartService::buildPackageList') !== false, 'Cart override delegates package list building', $failures);
assertTrue(strpos($override, 'HsMsCartService::resolvePackageAddressId') !== false, 'Cart override resolves package address', $failures);
assertTrue(strpos($override, "Module::isEnabled('hsmultishippingpro')") !== false, 'Cart override guards module enabled state', $failures);

if (!empty($failures)) {
    echo "FAIL (" . count($failures) . "):\n - " . implode("\n - ", $failures) . "\n";
    exit(1);
}

echo "PASS: all hsmultishippingpro contract checks succeeded.\n";
exit(0);
