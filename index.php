<?php
if (!isset($_GET['a'])) { header('Content-Type: text/html; charset=utf-8'); readfile(__DIR__ . '/index.html'); exit; }
header('Content-Type: application/json');
session_start();
mysqli_report(MYSQLI_REPORT_OFF);
$cf = __DIR__ . '/config.php';
$a = $_GET['a'] ?? '';
$in = json_decode(file_get_contents('php://input'), true) ?: [];
function out($d){ echo json_encode($d); exit; }
function cfg(){ global $cf; return is_file($cf) ? include $cf : null; }
function auth(){ if (empty($_SESSION['ok'])) out(['err' => 'Login dulu', 'login' => 1]); }
function conn($h, $u, $p, $d){
  $m = @new mysqli($h, $u, $p, $d);
  if ($m->connect_error) out(['err' => 'DB gagal: ' . $m->connect_error]);
  $m->set_charset('utf8mb4');
  $m->query("CREATE TABLE IF NOT EXISTS site(id INT PRIMARY KEY, data LONGTEXT)");
  return $m;
}
function db(){ $c = cfg(); if (!$c) out(['err' => 'Belum setup']); return conn($c['h'], $c['u'], $c['p'], $c['d']); }

if ($a === 'status') out(['setup' => !!cfg(), 'login' => !empty($_SESSION['ok'])]);

if ($a === 'setup') {
  $c = cfg(); if ($c) auth();
  conn($in['h'], $in['u'], $in['p'], $in['d']); // tes koneksi
  $pw = $in['pw'] ?? '';
  if ($pw !== '') $hash = password_hash($pw, PASSWORD_DEFAULT);
  elseif ($c) $hash = $c['pw'];
  else out(['err' => 'Isi password admin']);
  file_put_contents($cf, '<?php return ' . var_export(['h' => $in['h'], 'u' => $in['u'], 'p' => $in['p'], 'd' => $in['d'], 'pw' => $hash], true) . ';');
  $_SESSION['ok'] = 1;
  out(['ok' => 1]);
}

if ($a === 'login') {
  $c = cfg();
  if ($c && password_verify($in['pw'] ?? '', $c['pw'])) { $_SESSION['ok'] = 1; out(['ok' => 1]); }
  out(['err' => 'Password salah']);
}
if ($a === 'logout') { session_destroy(); out(['ok' => 1]); }

if ($a === 'get') {
  $r = db()->query("SELECT data FROM site WHERE id=1")->fetch_row();
  out(['data' => $r ? json_decode($r[0], true) : null]);
}

if ($a === 'save') {
  auth();
  $m = db(); $j = json_encode($in['data'], JSON_UNESCAPED_UNICODE);
  $s = $m->prepare("REPLACE INTO site(id,data) VALUES(1,?)"); $s->bind_param('s', $j); $s->execute();
  out(['ok' => 1]);
}

if ($a === 'upload') {
  auth();
  $f = $_FILES['f'] ?? null;
  if (!$f || $f['error']) out(['err' => 'Upload gagal (cek upload_max_filesize di php.ini)']);
  $e = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
  if (!in_array($e, ['jpg','jpeg','png','gif','webp','mp4','webm','mov','mp3'])) out(['err' => 'Format tidak diizinkan']);
  @mkdir(__DIR__ . '/uploads', 0755, true);
  $n = 'uploads/' . bin2hex(random_bytes(6)) . '.' . $e;
  move_uploaded_file($f['tmp_name'], __DIR__ . '/' . $n);
  out(['url' => $n]);
}
out(['err' => 'aksi tidak dikenal']);
