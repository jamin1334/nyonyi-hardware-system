<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
$done = false; $message = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
  $confirm = (string)($_POST['confirm'] ?? '');
  $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true);
  if (!$local) { http_response_code(403); $message='Run installation directly on the server computer using http://localhost/hardware-shop/install.php.'; }
  elseif (!in_array($confirm, ['INSTALL HARDWARE SHOP','RESET AND INSTALL HARDWARE SHOP'], true)) { $message='Confirmation text did not match.'; }
  else {
    try {
      $pdo = new PDO('mysql:host='.HS_DB_HOST.';charset=utf8mb4', HS_DB_USER, HS_DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
      $pdo->exec('CREATE DATABASE IF NOT EXISTS `'.str_replace('`','',HS_DB_NAME).'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
      $pdo->exec('USE `'.str_replace('`','',HS_DB_NAME).'`');
      $pdo->exec("CREATE TABLE IF NOT EXISTS app_state (id TINYINT NOT NULL PRIMARY KEY, state_json LONGTEXT NULL, revision BIGINT NOT NULL DEFAULT 0, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB");
      $pdo->exec("CREATE TABLE IF NOT EXISTS auth_users (id VARCHAR(80) NOT NULL PRIMARY KEY, username VARCHAR(80) NOT NULL UNIQUE, name VARCHAR(160) NOT NULL, role VARCHAR(40) NOT NULL, active TINYINT(1) NOT NULL DEFAULT 1, password_hash VARCHAR(255) NOT NULL, must_change_password TINYINT(1) NOT NULL DEFAULT 1, failed_attempts INT NOT NULL DEFAULT 0, locked_until DATETIME NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB");
      $pdo->exec("INSERT IGNORE INTO app_state (id,state_json,revision) VALUES (1,'null',0)");
      if ($confirm === 'RESET AND INSTALL HARDWARE SHOP') {
        $pdo->exec('DELETE FROM auth_users');
        $pdo->exec("UPDATE app_state SET state_json='null',revision=revision+1 WHERE id=1");
        $st=$pdo->prepare('INSERT INTO auth_users (id,username,name,role,active,password_hash,must_change_password) VALUES (?,?,?,?,1,?,1)');
        $st->execute(['admin-default','admin','System Administrator','system_admin',password_hash('54321', PASSWORD_DEFAULT)]);
      } else {
        $n=(int)$pdo->query('SELECT COUNT(*) FROM auth_users')->fetchColumn();
        if ($n===0) {
          $st=$pdo->prepare('INSERT INTO auth_users (id,username,name,role,active,password_hash,must_change_password) VALUES (?,?,?,?,1,?,1)');
          $st->execute(['admin-default','admin','System Administrator','system_admin',password_hash('54321', PASSWORD_DEFAULT)]);
        }
      }
      if (!is_dir(HS_PRIVATE_DIR)) @mkdir(HS_PRIVATE_DIR,0700,true);
      $done=true; $message='Installation completed. The database starts empty. Sign in with admin / 54321; you will be required to change the password immediately.';
    } catch (Throwable $e) { http_response_code(500); $message='Installation failed: '.htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8'); }
  }
}
?><!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Hardware Shop Installer</title><style>body{font:16px Arial;background:#f3f6fb;color:#172033;margin:0;padding:30px}.box{max-width:680px;margin:5vh auto;background:white;padding:28px;border-radius:16px;box-shadow:0 8px 32px #0001}input,button{font:inherit;padding:12px;border-radius:8px}input{border:1px solid #ccd3df;width:100%;box-sizing:border-box}button{border:0;background:#315efb;color:white;font-weight:bold;margin-top:12px}.notice{background:#fff2d5;padding:12px;border-radius:8px}.success{background:#e4f8ec;padding:12px;border-radius:8px}code{background:#edf1f7;padding:3px}</style><div class="box"><h1>Hardware Shop — XAMPP Installer</h1><p>This initializes the MariaDB tables and creates the default administrator. To preserve an existing installation, type INSTALL HARDWARE SHOP. To erase all application data and reset every account to the default administrator, type RESET AND INSTALL HARDWARE SHOP. Run this page from the server computer only.</p><?php if ($message!==''): ?><p class="<?= $done?'success':'notice' ?>"><?= htmlspecialchars($message,ENT_QUOTES,'UTF-8') ?></p><?php endif; ?><?php if (!$done): ?><p class="notice"><b>Destructive setup note:</b> this creates the application tables. It does not erase an existing database or overwrite an existing administrator account. For a truly fresh install, use a new/empty <code>hardware_shop</code> database.</p><form method="post"><label>Type <b>INSTALL HARDWARE SHOP</b> to preserve existing data, or <b>RESET AND INSTALL HARDWARE SHOP</b> to erase all data and reset accounts</label><p><input name="confirm" required autocomplete="off"></p><button>Install system</button></form><?php else: ?><p><a href="index.html">Open Hardware Shop</a></p><?php endif; ?><p>After installation, do not leave installer access available on a network. Keep this folder accessible only to trusted shop users.</p></div></html>
