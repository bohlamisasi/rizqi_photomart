<?php
require_once __DIR__.'/functions.php';
if(role()==='admin')go('admin/dashboard.php');if(role()==='user')go('user/catalog.php');
$error='';$name=$username=$phone='';
if($_SERVER['REQUEST_METHOD']==='POST') {
 postOnly();$name=textval($_POST['nama']??'');$username=textval($_POST['username']??'');$phone=textval($_POST['no_hp']??'');$pw=is_string($_POST['password']??null)?$_POST['password']:'';$confirm=$_POST['confirm']??'';
 if($name===''||strlen($name)>100||!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/',$username)||!preg_match('/^[0-9]{8,15}$/',$phone)||strlen($pw)<8||strlen($pw)>72||$pw!==$confirm) $error='Periksa nama, username (3–50 karakter), nomor HP, dan password (8–72 karakter serta konfirmasi).';
 else { try{db("INSERT INTO users(nama,username,password,no_hp,role) VALUES(?,?,?,?,'user')",[$name,$username,password_hash($pw,PASSWORD_DEFAULT),$phone]);flash('Registrasi berhasil. Silakan login.',true);go('login.php');}catch(mysqli_sql_exception $x){if($x->getCode()===1062)$error='Username sudah digunakan.';else {error_log($x->getMessage());$error='Registrasi gagal.';}} }
}
pageHead('Register','','auth'); ?>
<main class="auth-layout"><section class="auth-card"><?php brandLogo(); ?><h1>Create account</h1><p>Daftarkan akun rental Anda.</p><?php if($error):?><div class="notice error"><?=e($error)?></div><?php endif;?><form method="post"><?=csrf()?><label>Nama lengkap<input name="nama" maxlength="100" required value="<?=e($name)?>"></label><label>Username<input name="username" maxlength="50" required value="<?=e($username)?>"></label><label>Nomor WhatsApp<input name="no_hp" inputmode="tel" maxlength="15" required value="<?=e($phone)?>"></label><label>Password<input name="password" type="password" minlength="8" maxlength="72" required></label><label>Konfirmasi password<input name="confirm" type="password" required></label><button class="primary">Register</button></form><p>Sudah memiliki akun? <a href="login.php">Login</a></p><a href="index.php">← Kembali ke katalog</a></section></main></body></html>
