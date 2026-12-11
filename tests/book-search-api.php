<?php
// Run from the repository root with an available database; no writes are made.
define('ENVIRONMENT', 'production');
define('FCPATH', getcwd() . '/public/');
require 'app/Config/Paths.php';
$paths = new Config\Paths();
require $paths->systemDirectory . '/Boot.php';
CodeIgniter\Boot::bootConsole($paths);
$token = bin2hex(random_bytes(32));
putenv('BOOK_SEARCH_TOKEN_SHA256=' . hash('sha256', $token));
$_ENV['BOOK_SEARCH_TOKEN_SHA256'] = hash('sha256', $token);
function callSearch(array $params): array {
    $request = \Config\Services::incomingrequest(null, false);
    $request->setGlobal('get', $params);
    $response = service('response');
    $response->setStatusCode(200);
    $controller = new App\Controllers\BookSearchApi();
    $controller->initController($request, $response, service('logger'));
    $result = $controller->index();
    return [$result->getStatusCode(), json_decode($result->getBody(), true)];
}
foreach ([[], ['token' => 'wrong'], ['token' => []]] as $params) {
    if (callSearch($params)[0] !== 401) throw new RuntimeException('Authentication failed');
}
foreach (['', [], str_repeat('a', 201)] as $q) {
    $result = callSearch(['token' => $token, 'q' => $q]);
    if ($result[0] !== 400) throw new RuntimeException('Validation failed: ' . json_encode($result));
}
$db = db_connect();
$title = $db->table('books')->select('title')->get(1)->getRow('title');
[$status, $data] = callSearch(['token' => $token, 'q' => $title]);
if ($status !== 200 || $data['total'] < 1 || count($data['items']) > 30) throw new RuntimeException('Search failed');
foreach ($data['items'] as $item) {
    if (array_key_exists('note', $item) || array_key_exists('order_id', $item)) throw new RuntimeException('Private fields leaked');
}
[$status, $last] = callSearch(['token' => $token, 'q' => $title, 'page' => '9999999']);
if ($status !== 200 || $last['page'] !== $last['total_pages']) throw new RuntimeException('Pagination failed');
foreach (["' OR 1=1 --", '%_!'] as $q) {
    if (callSearch(['token' => $token, 'q' => $q])[0] !== 200) throw new RuntimeException('Escaping failed');
}
echo "PASS: authentication, validation, search, pagination, escaping, field allowlist\n";
