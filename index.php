<?php 
session_start();
use Cocur\Slugify\Slugify;
require 'vendor/autoload.php';

// import config & database
require 'config.php';
require ABSPATH . 'connectDB.php';

// import models
require ABSPATH . 'bootstrap.php';
// import controller
require ABSPATH_SITE . 'load.php';

$slugify = new Slugify();

$router = new AltoRouter();

// route trang chủ
$router->map( 'GET', '/', function() {
	$controller = new HomeController();
    $controller->index();
}, "home");

// route trang sản phẩm
$router->map( 'GET', '/san-pham.html', function() {
	$controller = new ProductController();
    $controller->index();
}, "product");

// route chính sách thanh toán
$router->map( 'GET', '/chinh-sach-thanh-toan.html', function() {
	$controller = new PolicyController();
    $controller->payment();
}, "payment");

// route chính sách đổi trả
$router->map( 'GET', '/chinh-sach-doi-tra.html', function() {
	$controller = new PolicyController();
    $controller->return();
}, "return");

// route chính sách giao hàng
$router->map( 'GET', '/chinh-sach-giao-hang.html', function() {
	$controller = new PolicyController();
    $controller->delivery();
}, "delivery");

// route liên hệ
$router->map( 'GET', '/lien-he.html', function() {
	$controller = new ContactController();
    $controller->form();
}, "contact");

// route danh mục sản phẩm
$router->map( 'GET', '/danh-muc/[*:slug]-c[i:id].html', function($slug, $id) {
	$controller = new ProductController();
    $controller->index($id);
}, "category");

// route chi tiết sản phẩm
// /san-pham/nuoc-hoa-nu-armaf-club-de-nuit-woman-105ml-119860.html
$router->map( 'GET', '/san-pham/[*:slug]-[i:id].html', function($slug, $id) {
	$controller = new ProductController();
    $controller->detail($id);
}, "productDetail");

// match current request url
$match = $router->match();
$routeName = is_array($match) ? $match['name']: '';

// call closure or throw 404 status
if( is_array($match) && is_callable( $match['target'] ) ) {
	call_user_func_array( $match['target'], $match['params'] );
} else {
	$c = $_GET['c'] ?? 'home';
    $a = $_GET['a'] ?? 'index';

    $strController = ucfirst($c) . 'Controller';

    $ctr = new $strController();
    $ctr->$a();
}
?>