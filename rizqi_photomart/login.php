<?php
require_once __DIR__.'/functions.php';
if(role()==='admin')go('admin/dashboard.php');
if(role()==='user')go('user/catalog.php');
if(($_GET['rent']??'')==='1') $_SESSION['after_login_rent']=true;
$error='';
if($_SERVER['REQUEST_METHOD']==='POST') {
    postOnly(); $username=textval($_POST['username']??''); $pw=is_string($_POST['password']??null)?$_POST['password']:'';
    $account=one('SELECT * FROM users WHERE username=?',[$username]);
    if($account && password_verify($pw,$account['password'])) {
        session_regenerate_id(true); $_SESSION['id_user']=(int)$account['id_user']; $_SESSION['nama']=$account['nama']; $_SESSION['role']=$account['role']; $_SESSION['csrf']=bin2hex(random_bytes(32));
        $rent=!empty($_SESSION['after_login_rent']); unset($_SESSION['after_login_rent']);
        if(role()==='admin'){$_SESSION['cart']=[];go('admin/dashboard.php');}
        go('user/catalog.php'.($rent && $_SESSION['cart']?'#booking':''));
    }
    $error='Username atau password salah.';
}
pageHead('Login','','auth'); ?>
<main class="auth-layout"><section class="auth-card"><?php brandLogo(); ?><h1>Welcome back</h1><p>Login untuk melanjutkan rental.</p><?php showFlash(); if($error): ?><div class="notice error"><?=e($error)?></div><?php endif; ?>
<form method="post"><?=csrf()?><label>Username<input name="username" required autocomplete="username" maxlength="50"></label><label>Password<input type="password" name="password" required autocomplete="current-password"></label><button class="primary">Login</button></form><p>Belum punya akun? <a href="register.php">Register</a></p><a href="index.php">← Kembali ke katalog</a></section></main></body></html>
