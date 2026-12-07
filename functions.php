<?php
require_once __DIR__ . '/conn.php';
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','path'=>'/']);
    session_start();
}
$_SESSION['cart'] ??= [];
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function textval($v): string { return is_string($v) ? trim($v) : ''; }
function money($n): string { return 'Rp' . number_format((float)$n, 0, ',', '.'); }
function db(string $sql, array $params = []): mysqli_stmt {
    global $koneksi;
    $st = $koneksi->prepare($sql);
    $st->execute($params);
    return $st;
}
function rows(string $sql, array $params = []): array { $s=db($sql,$params); $r=$s->get_result()->fetch_all(MYSQLI_ASSOC); $s->close(); return $r; }
function one(string $sql, array $params = []): ?array { return rows($sql,$params)[0] ?? null; }
function go(string $url): never { header('Location: ' . $url, true, 303); exit; }
function csrf(): string { return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">'; }
function postOnly(): void { if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'],$_POST['csrf'])) { http_response_code(403); exit('Permintaan tidak valid.'); } }
function role(): string { return $_SESSION['role'] ?? ''; }
function requireRole(string $r): void { if(role()!==$r || empty($_SESSION['id_user'])) { http_response_code(403); exit('Akses ditolak. Silakan login dengan akun yang sesuai.'); } }
function flash(string $s, bool $ok=false): void { $_SESSION['flash']=['message'=>$s,'ok'=>$ok]; }
function showFlash(): void { if(isset($_SESSION['flash'])) { $f=$_SESSION['flash']; unset($_SESSION['flash']); echo '<div role="status" class="notice '.($f['ok']?'success':'error').'">'.e($f['message']).'</div>'; } }
function dateInput(string $v): ?DateTimeImmutable { $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$v); return $d && $d->format('Y-m-d\TH:i')===$v ? $d : null; }
function dayInput(string $v): ?DateTimeImmutable { $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v); return $d && $d->format('Y-m-d')===$v ? $d : null; }
function sqlDate(DateTimeInterface $d): string { return $d->format('Y-m-d H:i:s'); }
function indoDate(string $s, bool $time=true): string { $d=new DateTimeImmutable($s); $m=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember']; return $d->format('j').' '.$m[(int)$d->format('n')-1].' '.$d->format('Y').($time?', '.$d->format('H:i').' WIB':''); }
function imageUrl(array $item, string $prefix=''): string { return $prefix.'assets/images/items/'.rawurlencode(basename($item['gambar'])); }
function allItems(): array { return rows('SELECT * FROM items ORDER BY id_item'); }
function cartItems(): array { $result=[]; foreach(allItems() as $item) { $n=(int)($_SESSION['cart'][$item['id_item']]??0); if($n>0) { $item['jumlah']=$n; $result[]=$item; } } return $result; }
function cartTotal(array $cart): float { return array_sum(array_map(fn($i)=>(float)$i['harga_sewa']*(int)$i['jumlah'],$cart)); }
function rentalBlocks(DateTimeInterface $a, DateTimeInterface $b): int { if($b <= $a) throw new DomainException('Jadwal kembali harus setelah pengambilan.'); return (int)ceil(($b->getTimestamp()-$a->getTimestamp())/(RENTAL_HOURS*3600)); }
// Stok fisik tidak diubah saat booking. Cari pemakaian maksimum pada interval [ambil,kembali).
function availableStock(int $id, DateTimeInterface $a, DateTimeInterface $b, ?int $physical=null, bool $lock=false): int {
    if($b <= $a) return 0;
    if($physical===null) { $item=one('SELECT stok FROM items WHERE id_item=?',[$id]); if(!$item)return 0; $physical=(int)$item['stok']; }
    $events=rows("SELECT b.tanggal_ambil,b.tanggal_kembali,d.jumlah FROM booking_detail d JOIN booking b ON b.id_booking=d.id_booking WHERE d.id_item=? AND b.status_booking='confirmed' AND b.tanggal_ambil < ? AND b.tanggal_kembali > ?".($lock?' FOR UPDATE':''),[$id,sqlDate($b),sqlDate($a)]);
    return availableFromIntervals($physical,$a,$b,$events);
}
function availableFromIntervals(int $physical, DateTimeInterface $a, DateTimeInterface $b, array $events): int {
    $points=[]; $start=$a->getTimestamp(); $end=$b->getTimestamp();
    foreach($events as $r) { $s=max($start,strtotime($r['tanggal_ambil'])); $t=min($end,strtotime($r['tanggal_kembali'])); if($s >= $t)continue; $n=(int)$r['jumlah']; $points[$s]=($points[$s]??0)+$n; $points[$t]=($points[$t]??0)-$n; }
    ksort($points,SORT_NUMERIC); $running=0;$peak=0;foreach($points as $delta){$running+=$delta;$peak=max($peak,$running);} return max(0,$physical-$peak);
}
// Kandidat jam mulai untuk kalender: per jam, 00:00–23:00, termasuk jam akhir pada hari berikutnya.
function pickupSlots(DateTimeImmutable $day, array $cart, array $byItem, DateTimeImmutable $now): array {
    if(!$cart) return []; $slots=[];
    for($h=0;$h<24;$h++) { $a=$day->setTime($h,0); if($a<$now) continue; $b=$a->modify('+'.RENTAL_HOURS.' hours'); $ok=true;
        foreach($cart as $i) { if(availableFromIntervals((int)$i['stok'],$a,$b,$byItem[$i['id_item']]??[]) < (int)$i['jumlah']) {$ok=false;break;} }
        if($ok)$slots[]=$a->format('H:i');
    } return $slots;
}
function generateRedeemCode(): string { return implode('-',str_split(strtoupper(bin2hex(random_bytes(8))),4)); }
function waLink(string $message=''): ?string { return preg_match('/^62[0-9]{8,13}$/',SHOP_WHATSAPP) ? 'https://wa.me/'.SHOP_WHATSAPP.($message!==''?'?text='.rawurlencode($message):'') : null; }
function safeImageUpload(array $f): string {
    if(($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK || ($f['size']??0)>5*1024*1024 || !is_uploaded_file($f['tmp_name'])) throw new DomainException('Pilih gambar JPG, PNG atau WebP maksimal 5 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']); $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
    if(!$ext || !getimagesize($f['tmp_name']))throw new DomainException('Format gambar tidak valid.');
    $name=bin2hex(random_bytes(12)).'.'.$ext;
    if(!move_uploaded_file($f['tmp_name'],__DIR__.'/assets/images/items/'.$name))throw new DomainException('Gambar gagal disimpan.'); return $name;
}
function pageHead(string $title,string $prefix='',string $extra=''): void { echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).' | Rizqi Photomart</title><link rel="stylesheet" href="'.$prefix.'assets/css/style.css">'.($extra?'<link rel="stylesheet" href="'.$prefix.'assets/css/'.e($extra).'.css">':'').($extra==='user'?'<link rel="stylesheet" href="'.$prefix.'assets/css/popup.css">':'').'</head><body>'; }
function brandLogo(string $prefix='',string $link='index.php'): void { echo '<a class="brand" href="'.e($link).'"><img src="'.$prefix.'assets/images/logo.png" alt="Logo Rizqi Photomart"><div><strong>Rizqi<br>Photomart</strong><small>Take everywhere</small></div></a>'; }
function adminNav(string $active): void { echo '<header class="admin-header">';brandLogo('../','dashboard.php'); echo '<nav>';foreach(['dashboard'=>'Dashboard','items'=>'Data Item','booking'=>'Booking'] as $key=>$label)echo '<a '.($active===$key?'class="active"':'').' href="'.$key.'.php">'.$label.'</a>';echo '<form action="../logout.php" method="post">'.csrf().'<button class="link-button">Sign out</button></form></nav></header>'; }
function bookingRows(int $uid=0): array { return rows('SELECT b.*, u.nama, u.username FROM booking b JOIN users u ON u.id_user=b.id_user '.($uid?'WHERE b.id_user=? ':'').'ORDER BY b.tanggal_booking DESC,b.id_booking DESC',$uid?[$uid]:[]); }
function bookingDetails(int $id): array { return rows('SELECT d.*,i.nama_item,i.gambar FROM booking_detail d JOIN items i ON i.id_item=d.id_item WHERE d.id_booking=? ORDER BY d.id_detail',[$id]); }
