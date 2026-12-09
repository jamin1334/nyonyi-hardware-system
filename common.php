<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
function hs_headers(): void {
  header('X-Content-Type-Options: nosniff');
  header('Referrer-Policy: no-referrer');
  header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
  header('Pragma: no-cache');
  header('X-Frame-Options: DENY');
}
function hs_session(): void {
  if (session_status() === PHP_SESSION_ACTIVE) return;
  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');
  session_name('HSSESSID');
  session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Strict']);
  session_start();
}
function hs_db(): PDO {
  static $pdo = null;
  if ($pdo instanceof PDO) return $pdo;
  $dsn = 'mysql:host=' . HS_DB_HOST . ';dbname=' . HS_DB_NAME . ';charset=utf8mb4';
  $pdo = new PDO($dsn, HS_DB_USER, HS_DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
  return $pdo;
}
function hs_json(array $data, int $status=200) {
  http_response_code($status); header('Content-Type: application/json; charset=utf-8');
  echo json_encode($data, JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE); exit;
}
function hs_read_body(): array {
  $raw = file_get_contents('php://input');
  if ($raw === false || strlen($raw) > 60*1024*1024) hs_json(['ok'=>false,'error'=>'Request is empty or too large.'],413);
  $value = json_decode($raw, true);
  if (!is_array($value)) hs_json(['ok'=>false,'error'=>'Invalid JSON request.'],400);
  return $value;
}
function hs_require_ajax_origin(): void {
  $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
  if ($origin !== '') {
    $originHost = parse_url($origin, PHP_URL_HOST);
    $requestHost = explode(':', $_SERVER['HTTP_HOST'] ?? '')[0];
    if (!$originHost || strcasecmp($originHost, $requestHost)!==0) hs_json(['ok'=>false,'error'=>'Cross-origin request rejected.'],403);
  }
  if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'HardwareShop') {
    hs_json(['ok'=>false,'error'=>'Missing request validation header.'],403);
  }
}
function hs_current_user(bool $required=true): ?array {
  hs_session();
  if (empty($_SESSION['hs_uid'])) { if ($required) hs_json(['ok'=>false,'error'=>'Please sign in again.'],401); return null; }
  try { $st=hs_db()->prepare('SELECT id,username,name,role,active,must_change_password,failed_attempts,locked_until FROM auth_users WHERE id=? LIMIT 1'); $st->execute([$_SESSION['hs_uid']]); $u=$st->fetch(); }
  catch (Throwable $e) { if ($required) hs_json(['ok'=>false,'error'=>'Database unavailable. Run install.php and check config.php.'],503); return null; }
  if (!$u || !(int)$u['active']) { $_SESSION=[]; session_destroy(); if ($required) hs_json(['ok'=>false,'error'=>'Account is disabled.'],403); return null; }
  if ($required && !empty($u['must_change_password']) && ($_GET['action'] ?? '') !== 'change_password') hs_json(['ok'=>false,'error'=>'Change the default password before continuing.'],403);
  return $u;
}
function hs_is_admin(array $u): bool { return in_array($u['role'] ?? '', ['admin','system_admin'], true); }
function hs_private_dir(): string {
  $p = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, HS_PRIVATE_DIR);
  if (!is_dir($p) && !mkdir($p, 0700, true) && !is_dir($p)) throw new RuntimeException('Cannot create private backup folder.');
  return $p;
}
