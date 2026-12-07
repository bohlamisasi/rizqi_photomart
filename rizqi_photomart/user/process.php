<?php
require_once __DIR__.'/../functions.php';
postOnly();if(role()==='admin'){http_response_code(403);exit('Akses ditolak.');}
$back=role()==='user'?'catalog.php':'../index.php';$filter=$_SESSION['catalog_filter']??[];if($filter)$back.='?'.http_build_query($filter);
$action=textval($_POST['action']??'');$id=filter_var($_POST['id_item']??null,FILTER_VALIDATE_INT);$qty=(int)($_SESSION['cart'][$id]??0);
if($action==='add_cart') {
    $item=$id?one('SELECT stok FROM items WHERE id_item=?',[$id]):null;
    if($item && $qty<(int)$item['stok'])$_SESSION['cart'][$id]=$qty+1;else flash('Jumlah item melebihi stok fisik atau item tidak ditemukan.');
} elseif($action==='decrease_cart') { if($qty>1)$_SESSION['cart'][$id]=$qty-1;else unset($_SESSION['cart'][$id]); }
elseif($action==='remove_cart') { unset($_SESSION['cart'][$id]); }
elseif($action==='whatsapp') {
    if(role()!=='user'){$_SESSION['after_login_rent']=true;go('../login.php?rent=1');}
    $cart=cartItems();$date=textval($_POST['tanggal']??'');$hour=textval($_POST['jam']??'');$start=dateInput($date.'T'.$hour);
    if(!$cart||!$start||$start<new DateTimeImmutable()||$start>new DateTimeImmutable('+13 months')||$start->format('i')!=='00'){flash('Jadwal tidak valid atau Item List kosong.');go($back);}
    $end=$start->modify('+'.RENTAL_HOURS.' hours');
    foreach($cart as $i)if(availableStock((int)$i['id_item'],$start,$end,(int)$i['stok'])<(int)$i['jumlah']){flash('Stok '.$i['nama_item'].' tidak tersedia untuk jadwal ini. Pilih jadwal lain.');go($back);}
    $u=one('SELECT nama,username,no_hp FROM users WHERE id_user=?',[(int)$_SESSION['id_user']]);if(!$u){http_response_code(403);exit('Akun tidak ditemukan.');}
    $msg="Halo Admin Rizqi Photomart, saya ingin melakukan rental.\n\nNama: {$u['nama']}\nUsername: {$u['username']}\nID User: {$_SESSION['id_user']}\nNomor HP: {$u['no_hp']}\n\nList item:\n";
    foreach($cart as $i)$msg.='- '.$i['nama_item'].' × '.$i['jumlah'].' unit — '.money($i['harga_sewa']*$i['jumlah'])."/6 jam\n";
    $msg.="\nTanggal pengajuan: ".indoDate(date('Y-m-d H:i:s'))."\nJadwal pengambilan: ".indoDate(sqlDate($start))."\nEstimasi per 6 jam: ".money(cartTotal($cart))."\nDurasi dan tanggal kembali: dikonfirmasi dengan admin.\n\nMohon konfirmasi ketersediaan, pembayaran dan jaminan. Terima kasih.";
    $url=waLink($msg);if($url)go($url);$_SESSION['wa_preview']=$msg;go($back. (str_contains($back,'?')?'&':'?').http_build_query(['month'=>$start->format('Y-m'),'day'=>$date]).'#booking');
} else {http_response_code(400);exit('Action tidak valid.');}
go($back);
