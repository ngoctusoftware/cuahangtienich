<?php

use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\CustomerGroupController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HeaderMenuController;
use App\Http\Controllers\Admin\LanguageController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PartnerController;
use App\Http\Controllers\Admin\PartnerGroupController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StoreBenefitController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AdminAuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ADMIN ROUTES
|--------------------------------------------------------------------------
| Đăng nhập dùng guard mặc định "web" (App\Models\User).
| Toàn bộ route quản trị đặt trong prefix/name "admin.", bảo vệ bởi middleware
| "auth" (bắt buộc đăng nhập); các thao tác nhạy cảm bọc thêm "permission:xxx".
*/

Route::prefix('admin')->name('admin.')->group(function () {

    // Đăng nhập / đăng xuất Admin (không cần middleware auth)
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.post');

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('search', SearchController::class)->name('search');

        // Hồ sơ cá nhân của người đang đăng nhập (mọi vai trò đều xem/sửa được của chính mình)
        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

        // Cấu hình chung
        Route::get('settings', [SettingController::class, 'index'])->name('settings.index')->middleware('permission:settings.view');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update')->middleware('permission:settings.update');

        // Menu header đa ngôn ngữ
        Route::resource('header-menu', HeaderMenuController::class)->parameters(['header-menu' => 'headerMenuItem'])->except(['show'])
            ->middleware('permission:settings.view');

        // Nội dung (CMS)
        Route::resource('contents', ContentController::class)->except(['show'])
            ->middleware('permission:contents.view');

        // Cảm nhận khách hàng
        Route::resource('testimonials', TestimonialController::class)->except(['show'])
            ->parameters(['testimonials' => 'testimonial'])
            ->middleware('permission:contents.view');

        // Banner trang chủ
        Route::resource('banners', BannerController::class)->except(['show'])
            ->middleware('permission:banners.view');

        // Cam kết của cửa hàng
        Route::resource('store-benefits', StoreBenefitController::class)->except(['show'])
            ->middleware('permission:store-benefits.view');

        // Ngôn ngữ
        Route::resource('languages', LanguageController::class)->except(['show'])
            ->middleware('permission:languages.view');

        // Danh mục
        Route::get('categories/import-template', [CategoryController::class, 'downloadTemplate'])->name('categories.import-template')->middleware('permission:categories.view');
        Route::post('categories/import', [CategoryController::class, 'import'])->name('categories.import')->middleware('permission:categories.view');
        Route::get('categories/export/current', [CategoryController::class, 'exportCurrent'])->name('categories.export.current')->middleware('permission:categories.view');
        Route::get('categories/export/all', [CategoryController::class, 'exportAll'])->name('categories.export.all')->middleware('permission:categories.view');
        Route::delete('categories/bulk-delete', [CategoryController::class, 'bulkDestroy'])->name('categories.bulk-destroy')->middleware('permission:categories.view');
        Route::resource('categories', CategoryController::class)->except(['show'])
            ->middleware('permission:categories.view');

        // Đối tác
        Route::get('partner-groups/import-template', [PartnerGroupController::class, 'downloadTemplate'])->name('partner-groups.import-template')->middleware('permission:partners.view');
        Route::post('partner-groups/import', [PartnerGroupController::class, 'import'])->name('partner-groups.import')->middleware('permission:partners.view');
        Route::get('partner-groups/export/current', [PartnerGroupController::class, 'exportCurrent'])->name('partner-groups.export.current')->middleware('permission:partners.view');
        Route::get('partner-groups/export/all', [PartnerGroupController::class, 'exportAll'])->name('partner-groups.export.all')->middleware('permission:partners.view');
        Route::delete('partner-groups/bulk-delete', [PartnerGroupController::class, 'bulkDestroy'])->name('partner-groups.bulk-destroy')->middleware('permission:partners.view');
        Route::resource('partner-groups', PartnerGroupController::class)->except(['show'])
            ->middleware('permission:partners.view');
        Route::get('partners/import-template', [PartnerController::class, 'downloadTemplate'])->name('partners.import-template')->middleware('permission:partners.view');
        Route::post('partners/import', [PartnerController::class, 'import'])->name('partners.import')->middleware('permission:partners.view');
        Route::get('partners/export/current', [PartnerController::class, 'exportCurrent'])->name('partners.export.current')->middleware('permission:partners.view');
        Route::get('partners/export/all', [PartnerController::class, 'exportAll'])->name('partners.export.all')->middleware('permission:partners.view');
        Route::delete('partners/bulk-delete', [PartnerController::class, 'bulkDestroy'])->name('partners.bulk-destroy')->middleware('permission:partners.view');
        Route::resource('partners', PartnerController::class)->except(['show'])
            ->middleware('permission:partners.view');

        // Sản phẩm
        Route::get('products/import-template', [ProductController::class, 'downloadTemplate'])->name('products.import-template')->middleware('permission:products.view');
        Route::post('products/import', [ProductController::class, 'import'])->name('products.import')->middleware('permission:products.view');
        Route::get('products/export/current', [ProductController::class, 'exportCurrent'])->name('products.export.current')->middleware('permission:products.view');
        Route::get('products/export/all', [ProductController::class, 'exportAll'])->name('products.export.all')->middleware('permission:products.view');
        Route::delete('products/bulk-delete', [ProductController::class, 'bulkDestroy'])->name('products.bulk-destroy')->middleware('permission:products.view');
        Route::resource('products', ProductController::class)->except(['show'])
            ->middleware('permission:products.view');

        // Đơn hàng
        Route::get('orders', [OrderController::class, 'index'])->name('orders.index')->middleware('permission:orders.view');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show')->middleware('permission:orders.view');
        Route::put('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.updateStatus')->middleware('permission:orders.update');

        // Thanh toán
        Route::get('payments', [PaymentController::class, 'index'])->name('payments.index')->middleware('permission:payments.view');
        Route::put('payments/{payment}/status', [PaymentController::class, 'updateStatus'])->name('payments.updateStatus')->middleware('permission:payments.update');

        // Nhóm khách hàng & khách hàng
        Route::get('customer-groups/import-template', [CustomerGroupController::class, 'downloadTemplate'])->name('customer-groups.import-template')->middleware('permission:customers.view');
        Route::post('customer-groups/import', [CustomerGroupController::class, 'import'])->name('customer-groups.import')->middleware('permission:customers.view');
        Route::delete('customer-groups/bulk-delete', [CustomerGroupController::class, 'bulkDestroy'])->name('customer-groups.bulk-destroy')->middleware('permission:customers.view');
        Route::resource('customer-groups', CustomerGroupController::class)->except(['show'])
            ->middleware('permission:customers.view');
        Route::get('customers/import-template', [CustomerController::class, 'downloadTemplate'])->name('customers.import-template')->middleware('permission:customers.view');
        Route::post('customers/import', [CustomerController::class, 'import'])->name('customers.import')->middleware('permission:customers.view');
        Route::delete('customers/bulk-delete', [CustomerController::class, 'bulkDestroy'])->name('customers.bulk-destroy')->middleware('permission:customers.view');
        Route::resource('customers', CustomerController::class)->except(['show'])
            ->middleware('permission:customers.view');

        // Người dùng & phân quyền
        Route::delete('users/bulk-delete', [UserController::class, 'bulkDestroy'])->name('users.bulk-destroy')->middleware('permission:users.view');
        Route::resource('users', UserController::class)->except(['show'])
            ->middleware('permission:users.view');
        Route::resource('roles', RoleController::class)->except(['show'])
            ->middleware('permission:users.view');
    });
});
