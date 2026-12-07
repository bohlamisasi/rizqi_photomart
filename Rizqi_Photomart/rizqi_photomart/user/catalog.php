<?php
require_once __DIR__.'/../functions.php';
$public=defined('PUBLIC_CATALOG'); if(!$public)requireRole('user');
$prefix=$public?'':'../';$self=$public?'index.php':'catalog.php';$process=$prefix.'user/process.php';
$items=allItems();$cart=cartItems();$total=cartTotal($cart);$now=new DateTimeImmutable();$today=$now->setTime(0,0);
$search=textval($_GET['search']??'');$availability=textval($_GET['tersedia']??'');
function filterValues($v): array { return array_values(array_unique(array_filter(array_map('textval',is_array($v)?$v:[$v])))); }
$categories=filterValues($_GET['kategori']??[]);$brands=filterValues($_GET['brand']??[]);
$filter=['search'=>$search,'kategori'=>$categories,'brand'=>$brands,'tersedia'=>$availability];
$filter=array_filter($filter,fn($v)=>$v!==''&&$v!==[]);
$categoryList=array_values(array_unique(array_column($items,'kategori')));sort($categoryList);$brandList=array_values(array_unique(array_column($items,'brand')));sort($brandList);
// Ketersediaan katalog saat ini (bukan jumlah barang di keranjang).
$active=rows("SELECT d.id_item,SUM(d.jumlah) AS used FROM booking_detail d JOIN booking b ON b.id_booking=d.id_booking WHERE b.status_booking='confirmed' AND b.tanggal_ambil<=? AND b.tanggal_kembali>? GROUP BY d.id_item",[sqlDate($now),sqlDate($now)]);
$used=array_column($active,'used','id_item');
function catalogLink(array $extra=[], string $fragment=''): string { global $self,$filter; $q=http_build_query(array_merge($filter,$extra));return $self.($q?'?'.$q:'').($fragment?'#'.$fragment:''); }
function filterHidden(): void { global $filter;foreach($filter as $key=>$value){foreach((array)$value as $v)echo '<input type="hidden" name="'.e($key.(is_array($value)?'[]':'')).'" value="'.e($v).'">';} }
// Pertahankan filter saat menambah atau menghapus item (PRG).
$_SESSION['catalog_filter']=$filter;
pageHead('Catalog',$prefix,'user'); ?>
<header class="navbar">
  <?php brandLogo($prefix,$self); ?>
  <div class="search-section">
    <form class="search-box" method="get" action="<?=e($self)?>">
      <button aria-label="Cari item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="10" r="7"/><path d="M15 15L22 22"/></svg></button>
      <input type="search" name="search" placeholder="Search" value="<?=e($search)?>" aria-label="Search" maxlength="100">
      <?php foreach($categories as $v):?><input type="hidden" name="kategori[]" value="<?=e($v)?>"><?php endforeach;foreach($brands as $v):?><input type="hidden" name="brand[]" value="<?=e($v)?>"><?php endforeach;?><input type="hidden" name="tersedia" value="<?=e($availability)?>">
    </form>
    <div class="subnav"><a class="underlined" href="#filter">Filter <span class="chevron down"></span></a><?php if(!$public):?><a class="underlined" href="book_list.php">Book list</a><?php endif;?></div>
  </div>
  <nav class="nav-menu">
    <?php if($public):?><a class="underlined" href="login.php">Login</a><?php else:?><form method="post" action="../logout.php"><?=csrf()?><button class="link-button underlined">Sign out</button></form><?php endif;?>
    <a href="#about">About</a><a href="#location">Location</a><a href="#contact">Contact</a>
  </nav>
</header>
<main class="main-layout">
  <section class="catalog-section" aria-label="Katalog produk">
    <?php showFlash(); ?>
    <div class="scroll-arrow"><a href="#catalog-top" aria-label="Ke atas"><span class="chevron up"></span></a></div>
    <div class="catalog-container" tabindex="0" aria-label="Daftar barang, dapat digulir">
      <span id="catalog-top" class="scroll-anchor"></span>
      <?php $found=false;foreach($items as $item):
        $stock=max(0,(int)$item['stok']-(int)($used[$item['id_item']]??0));
        if($search!=='' && stripos($item['nama_item'].' '.$item['brand'].' '.$item['spesifikasi'],$search)===false)continue;
        if($categories&&!in_array($item['kategori'],$categories,true))continue;
        if($brands&&!in_array($item['brand'],$brands,true))continue;
        if(($availability==='yes'&&$stock===0)||($availability==='no'&&$stock>0))continue;
        $found=true;$qty=(int)($_SESSION['cart'][$item['id_item']]??0); ?>
        <article class="item-card">
          <div class="item-image"><img src="<?=e(imageUrl($item,$prefix))?>" alt="<?=e($item['nama_item'])?>"></div>
          <div class="item-info"><h2><?=e($item['nama_item'])?></h2><p class="specification"><?=nl2br(e($item['spesifikasi']))?></p><p class="stock">Stock: <?=$stock?></p></div>
          <div class="item-price"><p>Price</p><strong><?=e(rtrim(rtrim(number_format((float)$item['harga_sewa']/1000,2,'.',''),'0'),'.'))?>k/6H</strong>
            <form method="post" action="<?=e($process)?>"><?=csrf()?><input type="hidden" name="action" value="add_cart"><input type="hidden" name="id_item" value="<?=(int)$item['id_item']?>"><button class="add-button" <?=$qty>=(int)$item['stok']?'disabled':''?>>Add to cart <span class="plus-icon">+</span></button></form>
          </div>
        </article>
      <?php endforeach;if(!$found):?><div class="empty-message">Tidak ada item yang cocok. <a href="<?=e($self)?>">Atur ulang filter</a></div><?php endif;?>
      <span id="catalog-bottom" class="scroll-anchor"></span>
    </div>
    <div class="scroll-arrow"><a href="#catalog-bottom" aria-label="Ke bawah"><span class="chevron down"></span></a></div>
  </section>
  <aside class="cart-container">
    <div class="cart-header"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M1 1h3l1 4h18l-4 11H8L3 3H1z"/><circle cx="10" cy="21" r="2"/><circle cx="18" cy="21" r="2"/></svg><h2>Item list</h2></div>
    <div class="cart-divider"></div>
    <div class="cart-items">
      <?php if(!$cart):?><div class="empty-cart">0</div><?php endif; foreach($cart as $i):?>
      <div class="cart-item"><div><h3><?=e($i['nama_item'])?></h3><p><?=(int)$i['jumlah']?> unit × <?=money($i['harga_sewa'])?></p><strong><?=money($i['harga_sewa']*$i['jumlah'])?></strong></div>
        <div class="cart-controls"><form method="post" action="<?=e($process)?>"><?=csrf()?><input type="hidden" name="action" value="decrease_cart"><input type="hidden" name="id_item" value="<?=(int)$i['id_item']?>"><button class="round" aria-label="Kurangi jumlah">−</button></form><form method="post" action="<?=e($process)?>"><?=csrf()?><input type="hidden" name="action" value="remove_cart"><input type="hidden" name="id_item" value="<?=(int)$i['id_item']?>"><button class="round" aria-label="Hapus item">×</button></form></div>
      </div><?php endforeach;?>
    </div>
    <div class="cart-footer"><div class="cart-total"><span>Total</span><strong><?=money($total)?></strong></div><?php if($cart):?><a class="rent-button" href="<?=$public?'login.php?rent=1':e(catalogLink([], 'booking'))?>">Rent</a><?php else:?><button class="rent-button" disabled>Rent</button><?php endif;?></div>
  </aside>
</main>
<?php require __DIR__.'/popup.php'; ?>
</body></html>
