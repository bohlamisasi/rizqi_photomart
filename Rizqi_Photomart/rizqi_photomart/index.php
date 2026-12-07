<?php
require_once __DIR__.'/functions.php';
if(role()==='admin') go('admin/dashboard.php');
if(role()==='user') go('user/catalog.php');
define('PUBLIC_CATALOG',true);
require __DIR__.'/user/catalog.php';
