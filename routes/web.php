<?php

use App\Http\Controllers\ResizeImageController;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/



Route::group([
    // 'middleware' => ['redirect_301']
], function () {
    Route::get('/',  [App\Http\Controllers\HomeController::class, 'dashboard'])->name('home')->middleware('cacheResponse:300');
    Route::get('/gio-hang', [App\Http\Controllers\HomeController::class, 'gioHang'])->name('gio-hang');
    Route::get('/gio-hang/them-san-pham/{slug}', [App\Http\Controllers\HomeController::class, 'addProductToCart'])->name('product.cart.add');
    Route::post('/gio-hang/cap-nhat-san-pham', [App\Http\Controllers\HomeController::class, 'updateProductCart'])->name('product.cart.update');
    Route::get('/gio-hang/them-qua-tet/{code}', [App\Http\Controllers\HomeController::class, 'addQuaTetToCart'])
        ->where('code', 'qua_tet_[0-9]+')
        ->name('qua-tet.cart.add');
    Route::post('/gio-hang/cap-nhat-qua-tet', [App\Http\Controllers\HomeController::class, 'updateQuaTetCart'])->name('qua-tet.cart.update');
    Route::get('/ruou-vang', [App\Http\Controllers\HomeController::class, 'ruouVang'])->name('ruou-vang')->middleware('cacheResponse:300');
    // Route::get('/ruou-vang/{slug}', [App\Http\Controllers\HomeController::class, 'product'])->name('product.show');
    Route::post('/booking',  [App\Http\Controllers\HomeController::class, 'booking'])->name('booking');
    Route::get('/uu-dai-dac-biet', [App\Http\Controllers\HomeController::class, 'page'])->name('page')->where(['slug' => '[a-z0-9-_]+']);
    Route::get('/khuyen-mai', [App\Http\Controllers\HomeController::class, 'khuyenMai']);
    Route::get('/qua-tet', [App\Http\Controllers\HomeController::class, 'quaTet']);
    Route::get('/chinh-sach-bao-mat', [App\Http\Controllers\HomeController::class, 'chinhSachBaoMat']);
    Route::get('/chinh-sach-thanh-toan', [App\Http\Controllers\HomeController::class, 'chinhSachThanhToan']);
    Route::get('/chinh-sach-ve-gia', [App\Http\Controllers\HomeController::class, 'chinhSachVeGia']);
    Route::get('/chinh-sach-van-chuyen-va-doi-tra-hang', [App\Http\Controllers\HomeController::class, 'chinhSachVanChuyenVaDoiTraHang']);
    Route::get('/phuong-thuc-tiep-can-va-khieu-nai', [App\Http\Controllers\HomeController::class, 'phuongThucTiepCanVaKhieuNai']);
    Route::get('/dieu-kien-han-che-trong-viec-cung-cap-hang-hoa', [App\Http\Controllers\HomeController::class, 'dieuKienHanCheTrongViecCungCapHangHoa']);
});
