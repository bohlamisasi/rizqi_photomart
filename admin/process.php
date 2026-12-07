<?php
require_once __DIR__.'/../functions.php';requireRole('admin');postOnly();
$action=textval($_POST['action']??'');$back=$action==='create_booking'?'booking.php':'items.php';$inTransaction=false;$upload=null;
function integerInput($v,int $min,int $max): int { $n=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]);if($n===false)throw new DomainException('Angka tidak valid.');return $n; }
try {
 if($action==='add_item') {
    $name=textval($_POST['nama_item']??'');$category=textval($_POST['kategori']??'');$brand=textval($_POST['brand']??'');$spec=textval($_POST['spesifikasi']??'');
    if(!$name||strlen($name)>100||!$category||strlen($category)>50||!$brand||strlen($brand)>50||!$spec||strlen($spec)>12000)throw new DomainException('Lengkapi informasi item dengan benar.');
    $price=integerInput($_POST['harga_sewa']??null,1,9999999999);$stock=integerInput($_POST['stok']??null,0,100000);$upload=safeImageUpload($_FILES['gambar']??[]);
    db('INSERT INTO items(nama_item,kategori,brand,spesifikasi,harga_sewa,stok,gambar) VALUES(?,?,?,?,?,?,?)',[$name,$category,$brand,$spec,$price,$stock,$upload]);$upload=null;flash('Item baru berhasil ditambahkan.',true);
 } elseif($action==='add_stock'||$action==='update_price') {
    $id=integerInput($_POST['id_item']??null,1,2147483647);if(!one('SELECT id_item FROM items WHERE id_item=?',[$id]))throw new DomainException('Item tidak ditemukan.');
    if($action==='add_stock'){$n=integerInput($_POST['jumlah']??null,1,100000);db('UPDATE items SET stok=stok+? WHERE id_item=?',[$n,$id]);flash('Stok fisik berhasil ditambahkan.',true);}
    else{$price=integerInput($_POST['harga_sewa']??null,1,9999999999);db('UPDATE items SET harga_sewa=? WHERE id_item=?',[$price,$id]);flash('Harga berhasil diubah. Harga booking lama tetap.',true);}
 } elseif($action==='create_booking') {
    $draft=['id_user'=>textval($_POST['id_user']??''),'tanggal_ambil'=>textval($_POST['tanggal_ambil']??''),'tanggal_kembali'=>textval($_POST['tanggal_kembali']??''),'jumlah'=>[]];
    $quantities=$_POST['jumlah']??[];if(!is_array($quantities))throw new DomainException('Data item tidak valid.');foreach($quantities as $key=>$v)if(is_scalar($v))$draft['jumlah'][$key]=(string)$v;$_SESSION['booking_draft']=$draft;
    if(($_POST['verified']??'')!=='1')throw new DomainException('Verifikasi pembayaran dan jaminan terlebih dahulu.');
    $uid=integerInput($_POST['id_user']??null,1,2147483647);if(!one("SELECT id_user FROM users WHERE id_user=? AND role='user'",[$uid]))throw new DomainException('Akun user tidak valid.');
    $start=dateInput($draft['tanggal_ambil']);$end=dateInput($draft['tanggal_kembali']);$now=new DateTimeImmutable(date('Y-m-d H:i:00'));
    if(!$start||!$end||$start<$now||$end<=$start)throw new DomainException('Jadwal tidak valid. Pengambilan tidak boleh di masa lalu dan pengembalian harus setelahnya.');
    $blocks=rentalBlocks($start,$end);$selected=[];foreach($quantities as $key=>$v){$n=integerInput($v,0,100000);if($n)$selected[integerInput($key,1,2147483647)]=$n;}if(!$selected)throw new DomainException('Pilih minimal satu item.');ksort($selected,SORT_NUMERIC);
    // Lock setiap item dalam urutan tetap. Cek stok dan simpan seluruh booking dalam satu transaksi.
    $koneksi->begin_transaction();$inTransaction=true;$locked=[];
    foreach($selected as $id=>$qty){$item=one('SELECT * FROM items WHERE id_item=? FOR UPDATE',[$id]);if(!$item)throw new DomainException('Item tidak ditemukan.');$locked[$id]=$item;}
    $total=0;$details=[];
    foreach($selected as $id=>$qty){$item=$locked[$id];$available=availableStock($id,$start,$end,(int)$item['stok'],true);if($qty>$available)throw new DomainException('Stok tidak cukup untuk '.$item['nama_item'].'. Tersedia maksimal '.$available.' unit selama periode tersebut.');$price=(int)$item['harga_sewa'];$sub=$price*$qty*$blocks;$total+=$sub;if($total>9999999999)throw new DomainException('Total harga melampaui batas database.');$details[]=[$id,$qty,$price,$sub];}
    $code=generateRedeemCode();$st=db("INSERT INTO booking(id_user,id_admin,tanggal_ambil,tanggal_kembali,total_harga,redeem_code,status_booking) VALUES(?,?,?,?,?,?,'confirmed')",[$uid,(int)$_SESSION['id_user'],sqlDate($start),sqlDate($end),$total,$code]);$bookingId=$st->insert_id;
    foreach($details as $d)db('INSERT INTO booking_detail(id_booking,id_item,jumlah,harga_sewa,subtotal) VALUES(?,?,?,?,?)',array_merge([$bookingId],$d));
    $koneksi->commit();$inTransaction=false;unset($_SESSION['booking_draft']);flash('Booking #'.$bookingId.' berhasil ditambahkan. Redeem code: '.$code,true);
 } else {http_response_code(400);exit('Action tidak valid.');}
} catch(Throwable $x) { if($inTransaction)$koneksi->rollback();if($upload)@unlink(__DIR__.'/../assets/images/items/'.$upload);if($x instanceof DomainException)flash($x->getMessage());else{error_log($x->getMessage());flash('Proses gagal. Periksa data atau coba kembali.');} }
go($back);
