<?php
declare(strict_types=1);

/**
 * Zero-dependency unit test runner.
 *
 * Usage: php tests/run.php
 * Exit code 0 = all passed, 1 = failures.
 *
 * Covers pure logic that needs no database: PricingEngine (page ranges,
 * slab pricing, binding/lamination, delivery/express fees, rounding),
 * SignedUrlService (token create/verify/expiry/tamper), Security helpers
 * (phone normalization, signing, encryption), Validator, Csrf/Session
 * flash handling and the global functions in app/helpers/functions.php.
 * DB-backed code (models, controllers, rate limiting, audit log) is
 * intentionally not covered here — it needs a MySQL fixture.
 */

$root = dirname(__DIR__);

// Minimal config fixture so config()/SignedUrlService/Security work
// without app/config/config.local.php. Test-only key, never a real secret.
$GLOBALS['__APP_CONFIG__'] = [
    'app' => [
        'app_key'   => 'test-only-key-not-a-real-secret-0123456789abcdef',
        'base_path' => '',
        'env'       => 'testing',
    ],
];

require $root . '/app/helpers/functions.php';
require $root . '/app/core/Session.php';
require $root . '/app/core/Csrf.php';
require $root . '/app/core/Validator.php';
require $root . '/app/core/Security.php';
require $root . '/app/services/PricingEngine.php';
require $root . '/app/services/SignedUrlService.php';

// Start the session before any output, or PHP warns headers already sent.
Session::start(['save_path' => sys_get_temp_dir()]);

$passed = 0;
$failed = 0;

function check(string $name, bool $condition): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  PASS  {$name}\n";
    } else {
        $failed++;
        echo "  FAIL  {$name}\n";
    }
}

echo "PricingEngine::parsePageRange\n";
$r = PricingEngine::parsePageRange('', 10);
check('empty means all pages', $r['ok'] && $r['count'] === 10 && $r['normalized'] === '1-10');
$r = PricingEngine::parsePageRange('all', 7);
check('"all" means all pages', $r['ok'] && $r['count'] === 7);
$r = PricingEngine::parsePageRange('1-5, 8', 10);
check('range plus single page', $r['ok'] && $r['count'] === 6 && $r['normalized'] === '1-5,8');
$r = PricingEngine::parsePageRange('1-3,2-4', 10);
check('overlapping pages counted once', $r['ok'] && $r['count'] === 4);
$r = PricingEngine::parsePageRange(' 2 , 4 - 6 ', 10);
check('spaces tolerated', $r['ok'] && $r['count'] === 4);
check('letters rejected', !PricingEngine::parsePageRange('1-a', 10)['ok']);
check('page beyond document rejected', !PricingEngine::parsePageRange('11', 10)['ok']);
check('reversed range rejected', !PricingEngine::parsePageRange('5-2', 10)['ok']);
check('page zero rejected', !PricingEngine::parsePageRange('0', 10)['ok']);
check('only commas rejected', !PricingEngine::parsePageRange(',', 10)['ok']);

echo "PricingEngine::calculate\n";
$rateCards = [
    ['color_mode' => 'bw',    'side' => 'single', 'paper_size' => 'A4', 'min_pages' => 1,  'max_pages' => 50,   'price_paise' => 200],
    ['color_mode' => 'bw',    'side' => 'single', 'paper_size' => 'A4', 'min_pages' => 51, 'max_pages' => null, 'price_paise' => 150],
    ['color_mode' => 'color', 'side' => 'single', 'paper_size' => 'A4', 'min_pages' => 1,  'max_pages' => null, 'price_paise' => 1000],
    ['color_mode' => 'bw',    'side' => 'double', 'paper_size' => 'A4', 'min_pages' => 1,  'max_pages' => 5,    'price_paise' => 300],
    ['color_mode' => 'bw',    'side' => 'double', 'paper_size' => 'A4', 'min_pages' => 6,  'max_pages' => null, 'price_paise' => 250],
];
$services = [
    ['id' => 1, 'name' => 'Spiral binding', 'category' => 'binding',    'price_paise' => 5000, 'is_active' => 1],
    ['id' => 2, 'name' => 'Lamination',     'category' => 'lamination', 'price_paise' => 1000, 'is_active' => 1],
    ['id' => 3, 'name' => 'Old binding',    'category' => 'binding',    'price_paise' => 4000, 'is_active' => 0],
];

// color_mode/paper_size default to bw/A4 when omitted (regression-tested
// below); OrderController always sets both keys explicitly.
function item(array $overrides = []): array
{
    return array_merge(
        ['page_count' => 10, 'color_mode' => 'bw', 'side' => 'single', 'paper_size' => 'A4'],
        $overrides
    );
}

$r = PricingEngine::calculate([], [], $rateCards, $services, [item()], 'evening');
check('simple B&W order', $r['ok'] && $r['summary']['subtotal_paise'] === 2000 && $r['summary']['total_paise'] === 2000);
check('line sides/sheets/rate', $r['lines'][0]['total_sides'] === 10 && $r['lines'][0]['physical_sheets'] === 10 && $r['lines'][0]['unit_rate_paise'] === 200);
check('price confirmed by default', $r['summary']['price_confirmed'] === 1);

$r = PricingEngine::calculate([], [], $rateCards, $services, [item(['page_count' => 60])], 'evening');
check('bulk slab rate applies', $r['ok'] && $r['lines'][0]['unit_rate_paise'] === 150 && $r['summary']['subtotal_paise'] === 9000);

$r = PricingEngine::calculate([], [], $rateCards, $services, [item(['page_count' => 5, 'color_mode' => 'color'])], 'evening');
check('colour rate applies', $r['ok'] && $r['summary']['subtotal_paise'] === 5000);

$r = PricingEngine::calculate([], [], $rateCards, $services, [item(['page_count' => 8, 'pages_per_sheet' => 2, 'copies' => 2])], 'evening');
check('N-up + copies sides', $r['ok'] && $r['lines'][0]['total_sides'] === 8 && $r['summary']['subtotal_paise'] === 1600);

$r = PricingEngine::calculate([], [], $rateCards, $services, [item(['page_count' => 10, 'side' => 'double'])], 'evening');
check('double-sided physical sheets', $r['ok'] && $r['lines'][0]['physical_sheets'] === 5);
check('page-basis slab uses sides', $r['lines'][0]['unit_rate_paise'] === 250);
$r = PricingEngine::calculate(['slab_basis' => 'sheet'], [], $rateCards, $services, [item(['page_count' => 10, 'side' => 'double'])], 'evening');
check('sheet-basis slab uses sheets', $r['ok'] && $r['lines'][0]['unit_rate_paise'] === 300);

$r = PricingEngine::calculate([], [], $rateCards, $services, [item(['page_count' => 10, 'binding_service_id' => 1, 'lamination' => 1])], 'evening');
check('binding + lamination added', $r['ok'] && $r['summary']['subtotal_paise'] === 2000 + 5000 + 10000);

$hostelFee = ['delivery_fee_paise' => 3000, 'free_delivery_above_paise' => 10000];
$r = PricingEngine::calculate([], $hostelFee, $rateCards, $services, [item(['page_count' => 60])], 'evening');
check('delivery charged below threshold', $r['ok'] && $r['summary']['delivery_fee_paise'] === 3000 && $r['summary']['free_delivery'] === false);
$r = PricingEngine::calculate([], $hostelFee, $rateCards, $services, [item(['page_count' => 100])], 'evening');
check('free delivery above threshold', $r['ok'] && $r['summary']['delivery_fee_paise'] === 0 && $r['summary']['free_delivery'] === true);

$r = PricingEngine::calculate(['express_fee_paise' => 5000], [], $rateCards, $services, [item(['page_count' => 10])], 'asap');
check('express fee on asap slot', $r['ok'] && $r['summary']['express_fee_paise'] === 5000 && $r['summary']['total_paise'] === 7000);
$r = PricingEngine::calculate(['express_fee_paise' => 5000], [], $rateCards, $services, [item(['page_count' => 10])], 'evening');
check('no express fee on normal slot', $r['ok'] && $r['summary']['express_fee_paise'] === 0);

$r = PricingEngine::calculate([], [], $rateCards, $services, [item(['page_count' => 10])], 'evening', 150, 100);
check('platform fee, discount, rupee rounding', $r['ok'] && $r['summary']['raw_total_paise'] === 2050 && $r['summary']['total_paise'] === 2100);

$r = PricingEngine::calculate([], [], $rateCards, $services, [item(['page_count' => 10, 'needs_page_confirm' => 1])], 'evening');
check('unconfirmed pages flagged', $r['ok'] && $r['summary']['price_confirmed'] === 0);

$r = PricingEngine::calculate([], [], $rateCards, $services, [item(['page_count' => 10, 'copies' => 9999])], 'evening');
check('copies clamped to 500', $r['ok'] && $r['lines'][0]['copies'] === 500);

// Regression: omitted color_mode/paper_size must fall back to bw/A4
// defaults (previously warned and produced empty mode/size).
$r = PricingEngine::calculate([], [], $rateCards, $services, [['page_count' => 10]], 'evening');
check('omitted color_mode/paper_size default to bw/A4', $r['ok'] && $r['summary']['subtotal_paise'] === 2000 && $r['lines'][0]['unit_rate_paise'] === 200);
$r = PricingEngine::calculate([], [], $rateCards, $services, [['page_count' => 10, 'color_mode' => 'neon', 'paper_size' => 'A5']], 'evening');
check('invalid color_mode/paper_size fall back to bw/A4', $r['ok'] && $r['summary']['subtotal_paise'] === 2000);

check('empty items rejected', !PricingEngine::calculate([], [], $rateCards, $services, [], 'evening')['ok']);
check('missing rate card rejected', !PricingEngine::calculate([], [], $rateCards, $services, [item(['page_count' => 5, 'color_mode' => 'color_photo'])], 'evening')['ok']);
check('unknown binding rejected', !PricingEngine::calculate([], [], $rateCards, $services, [item(['page_count' => 5, 'binding_service_id' => 99])], 'evening')['ok']);
check('inactive binding rejected', !PricingEngine::calculate([], [], $rateCards, $services, [item(['page_count' => 5, 'binding_service_id' => 3])], 'evening')['ok']);
$r = PricingEngine::calculate([], [], $rateCards, $services, [item(['page_count' => 5, 'page_range' => '9'])], 'evening');
check('bad page range rejected with file label', !$r['ok'] && str_contains($r['error'], 'File 1'));

echo "SignedUrlService\n";
$token = SignedUrlService::createToken(42, 7);
check('token has two parts', count(explode('.', $token)) === 2);
$v = SignedUrlService::verifyToken($token);
check('valid token verifies', $v['ok'] && $v['payload']['fid'] === 42 && $v['payload']['uid'] === 7 && $v['payload']['inline'] === 0);
check('expiry in future', $v['payload']['exp'] > time());
$v = SignedUrlService::verifyToken(SignedUrlService::createToken(42, 7, true));
check('inline flag preserved', $v['ok'] && $v['payload']['inline'] === 1);
check('urlFor builds /file/ path', str_starts_with(SignedUrlService::urlFor(42, 7), '/file/'));
[$b64, $sig] = explode('.', $token);
check('tampered signature rejected', !SignedUrlService::verifyToken($b64 . '.' . strrev($sig))['ok']);
$other = SignedUrlService::createToken(43, 7);
check('swapped payload rejected', !SignedUrlService::verifyToken(explode('.', $other)[0] . '.' . $sig)['ok']);
check('malformed token rejected', SignedUrlService::verifyToken('not-a-token')['status'] === 403);
check('three-part token rejected', !SignedUrlService::verifyToken('a.b.c')['ok']);
// Hand-craft an expired but correctly signed token with the test key.
$expiredPayload = rtrim(strtr(base64_encode((string) json_encode(
    ['fid' => 42, 'uid' => 7, 'exp' => time() - 60, 'inline' => 0]
)), '+/', '-_'), '=');
$expiredSig = rtrim(strtr(base64_encode(hash_hmac(
    'sha256', $expiredPayload, (string) config('app.app_key'), true
)), '+/', '-_'), '=');
check('expired token returns 410', SignedUrlService::verifyToken($expiredPayload . '.' . $expiredSig)['status'] === 410);
$before = time();
$v = SignedUrlService::verifyToken(SignedUrlService::createToken(42, 7, false, 1));
check('ttl clamped to minimum 30s', $v['ok'] && $v['payload']['exp'] >= $before + 30 && $v['payload']['exp'] <= time() + 30);

echo "Security\n";
check('phone plain', Security::normalizePhone('9876543210') === '9876543210');
check('phone +91 spaced', Security::normalizePhone('+91 98765 43210') === '9876543210');
check('phone 91 prefix', Security::normalizePhone('919876543210') === '9876543210');
check('phone landline-ish rejected', Security::normalizePhone('1234567890') === null);
check('phone short rejected', Security::normalizePhone('98765') === null);
check('mask phone', Security::maskPhone('9876543210') === '98XXXXXX10');
check('mask short phone', Security::maskPhone('123') === '******');
$t1 = Security::randomToken();
check('random token url-safe', (bool) preg_match('/^[A-Za-z0-9_-]+$/', $t1) && strlen($t1) >= 40);
check('random tokens differ', Security::randomToken() !== Security::randomToken());
$sig = Security::sign('payload');
check('sign/verify round-trip', Security::verifySignature('payload', $sig));
check('verify rejects tamper', !Security::verifySignature('payload2', $sig));
$enc = Security::encrypt('1234');
check('encrypt/decrypt round-trip', Security::decrypt($enc) === '1234');
$raw = base64_decode($enc, true);
$raw[strlen($raw) - 1] = $raw[strlen($raw) - 1] === 'A' ? 'B' : 'A';
check('decrypt rejects tampered', Security::decrypt(base64_encode($raw)) === null);
check('decrypt empty is null', Security::decrypt('') === null && Security::decrypt(null) === null);
$hash = Security::hashPassword('secret-password');
check('password hash verifies', Security::verifyPassword('secret-password', $hash));
check('password hash rejects wrong', !Security::verifyPassword('wrong-password', $hash));

echo "Validator\n";
check('required fails on empty', Validator::make(['name' => ''], ['name' => 'required'])->fails());
check('required passes with value', Validator::make(['name' => 'Asha'], ['name' => 'required'])->passes());
check('email rejects invalid', Validator::make(['e' => 'not-an-email'], ['e' => 'email'])->fails());
check('email accepts valid', Validator::make(['e' => 'a@b.in'], ['e' => 'email'])->passes());
check('phone accepts +91 mobile', Validator::make(['ph' => '+91 98765 43210'], ['ph' => 'phone'])->passes());
check('phone rejects bad start digit', Validator::make(['ph' => '1234567890'], ['ph' => 'phone'])->fails());
check('min length', Validator::make(['p' => '123'], ['p' => 'min:6'])->fails());
check('max length', Validator::make(['p' => '1234567'], ['p' => 'max:6'])->fails());
check('int rejects decimal', Validator::make(['n' => '1.5'], ['n' => 'int'])->fails());
check('numeric + min_val', Validator::make(['price' => '99.5'], ['price' => 'numeric|min_val:1'])->passes());
check('max_val rejects above', Validator::make(['n' => '600'], ['n' => 'max_val:500'])->fails());
check('in list accepts', Validator::make(['t' => 'bw'], ['t' => 'in:bw,color'])->passes());
check('in list rejects', Validator::make(['t' => 'sepia'], ['t' => 'in:bw,color'])->fails());
check('time accepts HH:MM', Validator::make(['t' => '18:30'], ['t' => 'time'])->passes());
check('time rejects 25:00', Validator::make(['t' => '25:00'], ['t' => 'time'])->fails());
check('optional blank skipped', Validator::make(['e' => ''], ['e' => 'email'])->passes());
$v = Validator::make(['name' => '  Asha  ', 'extra' => 'x'], ['name' => 'required']);
check('validated trims and filters', $v->validated() === ['name' => 'Asha']);
check('firstError present', Validator::make([], ['name' => 'required'])->firstError() !== null);

echo "Csrf / Session\n";
$token = Csrf::token();
check('token is 64-char hex', (bool) preg_match('/^[0-9a-f]{64}$/', $token));
check('token stable in session', Csrf::token() === $token);
check('verify accepts own token', Csrf::verify($token));
check('verify rejects wrong token', !Csrf::verify(strrev($token)));
check('verify rejects null/empty', !Csrf::verify(null) && !Csrf::verify(''));
check('field renders hidden input', str_contains(Csrf::field(), 'name="_csrf"'));
check('meta renders token', str_contains(Csrf::meta(), 'name="csrf-token"'));
check('rotate changes token', Csrf::rotate() !== $token);
Session::flash('success', 'Order placed');
$flashes = Session::pullFlashes();
check('flash queued and pulled', ($flashes['success'][0] ?? null) === 'Order placed');
check('flash cleared after pull', Session::pullFlashes() === []);
Session::flashOld(['name' => 'Asha', 'password' => 'x', '_csrf' => 'y', 'otp' => '1234']);
check('old input kept', Session::old('name') === 'Asha');
check('old input strips secrets', Session::old('password', null) === null && Session::old('_csrf', null) === null && Session::old('otp', null) === null);

echo "functions.php\n";
check('config dot-notation', config('app.env') === 'testing');
check('config default', config('nope.deep', 'fallback') === 'fallback');
check('e escapes html', e('<b>"x"</b>') === '&lt;b&gt;&quot;x&quot;&lt;/b&gt;');
check('e null is empty', e(null) === '');
check('money with paise', money(1550) === '₹15.50');
check('money whole rupees', money(1500) === '₹15');
check('money forced decimals', money(1500, true) === '₹15.00');
check('money zero', money(0) === '₹0');
check('url builds path', url('/orders') === '/orders');
check('url root', url('') === '/');
check('asset builds path', asset('css/app.css') === '/assets/css/app.css');

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
