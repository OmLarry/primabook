<?php

use Illuminate\Support\Facades\Route;

// ========== PUBLIC & AUTH CONTROLLERS ==========
use App\Http\Controllers\{
    PublicController,
    BookingController,
    AuthController
};

// ========== ADMIN CRUD CONTROLLERS ==========
use App\Http\Controllers\Admin\{
    ItemAdminController,
    OptionAdminController,
    BannerAdminController,
    PostAdminController,
    PageAdminController
};

// ========== ROLE & PERMISSION CONTROLLERS ==========
use App\Http\Controllers\Api\Admin\{
    RoleController,
    PermissionController,
    AdminStatsController,
    UserAdminController
};

/*
|--------------------------------------------------------------------------
| 🔐 AUTH (Register, Login, Me, Logout)
|--------------------------------------------------------------------------
*/
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login',    [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| 🌐 API PUBLIK (tanpa login)
|--------------------------------------------------------------------------
*/
// 📦 Items & Options
Route::get('/items',                    [PublicController::class, 'items']);
Route::get('/items/{slug}',             [PublicController::class, 'itemDetail']);
Route::get('/options/{id}',             [PublicController::class, 'optionDetail']);
Route::get('/options/{id}/booked-times', [PublicController::class, 'bookedTimes']);

// 🖼️ Banners
Route::get('/banners',                  [PublicController::class, 'banners']);

// 📰 Posts
Route::get('/posts',                    [PublicController::class, 'posts']);
Route::get('/posts/{slug}',             [PublicController::class, 'post']);

// 📄 Pages (About, Visi Misi, dll.)
Route::get('/pages/{key}',              [PublicController::class, 'page']);

// 🔽 Role yang boleh dipilih di SIGNUP (is_signup_visible = true)
Route::get('/roles/signup-options', function () {
    return \App\Models\Role::where('is_signup_visible', true)
        ->select('id', 'name')
        ->orderBy('name')
        ->get();
});

/*
|--------------------------------------------------------------------------
| 📅 BOOKING (publik)
|--------------------------------------------------------------------------
    */
    Route::get('/bookings/code/{code}', [\App\Http\Controllers\BookingController::class, 'showByCode']);
     // Route::post('/bookings', [BookingController::class, 'store']);

/*
|--------------------------------------------------------------------------
| 🔒 ADMIN AREA (wajib login Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum'])->group(function () {


    // 👤 User info & logout
    Route::get('/auth/me',      [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    /*
    |--------------------------------------------------------------------------
    | 🧩 CRUD dasar (Items, Options, Banner, Post, Page)
    |--------------------------------------------------------------------------
    */
    // Items
    Route::get('/admin/items',    [ItemAdminController::class, 'index']);
    Route::post('/items',         [ItemAdminController::class, 'store']);
    Route::put('/items/{id}',     [ItemAdminController::class, 'update']);
    Route::delete('/items/{id}',  [ItemAdminController::class, 'destroy']);

    // Options
    Route::get('/admin/options',  [OptionAdminController::class, 'index']);
    Route::post('/options',       [OptionAdminController::class, 'store']);
    Route::delete('/options/{id}',[OptionAdminController::class, 'destroy']);

    // Banners
    Route::get('/admin/banners',  [BannerAdminController::class, 'index']);
    Route::post('/banners',       [BannerAdminController::class, 'store']);
    Route::delete('/banners/{id}',[BannerAdminController::class, 'destroy']);

    // Posts
    Route::get('/admin/posts',    [PostAdminController::class, 'index']);
    Route::post('/posts',         [PostAdminController::class, 'store']);
    Route::put('/posts/{id}',     [PostAdminController::class, 'update']);
    Route::delete('/posts/{id}',  [PostAdminController::class, 'destroy']);

    // Pages
    Route::get('/admin/pages',    [PageAdminController::class, 'index']);
    Route::post('/pages',         [PageAdminController::class, 'store']);
    Route::put('/pages/{id}',     [PageAdminController::class, 'update']);
    Route::delete('/pages/{id}',  [PageAdminController::class, 'destroy']);

    // Bookings
    Route::post('/bookings', [\App\Http\Controllers\BookingController::class, 'store']);
    Route::post('/bookings/{id}/pay',   [\App\Http\Controllers\BookingController::class, 'pay']);
    
    /*
    |--------------------------------------------------------------------------
    | 🧱 ROLE & PERMISSION MANAGEMENT
    |--------------------------------------------------------------------------
    */
    Route::middleware('permission:manage_roles')->group(function () {
        Route::get('/admin/roles',        [RoleController::class, 'index']);
        Route::post('/admin/roles',       [RoleController::class, 'store']);
        Route::put('/admin/roles/{id}',   [RoleController::class, 'update']);
        Route::delete('/admin/roles/{id}',[RoleController::class, 'destroy']);

        // daftar permission untuk checklist di UI
        Route::get('/admin/permissions',  [PermissionController::class, 'index']);
    });

    // Dashboard statistik
    Route::middleware('permission:view_dashboard')
        ->get('/admin/stats', [AdminStatsController::class, 'index']);

    /*
    |--------------------------------------------------------------------------
    | 👥 USERS MANAGER
    |--------------------------------------------------------------------------
    | Akses hanya untuk role yang punya permission manage_users
    */
    Route::middleware('permission:manage_users')->group(function () {
        Route::get('/admin/users',             [UserAdminController::class, 'index']);
        Route::post('/admin/users',            [UserAdminController::class, 'store']);
        Route::put('/admin/users/{id}',        [UserAdminController::class, 'update']);
        Route::delete('/admin/users/{id}',     [UserAdminController::class, 'destroy']);
        Route::post('/admin/users/{id}/reset-password', [UserAdminController::class, 'resetPassword']);
    });
   Route::middleware('permission:manage_bookings')->group(function () {
    // list / filter / paginate
    Route::get('/admin/bookings', [\App\Http\Controllers\Admin\BookingAdminController::class,'index']);

    // update booking (status / payment / paid_amount)
    Route::put('/admin/bookings/{id}', [\App\Http\Controllers\Admin\BookingAdminController::class,'update']);

    // export CSV sesuai filter (query params)
    Route::get('/admin/bookings/export', [\App\Http\Controllers\Admin\BookingAdminController::class,'export']);

    // convenience actions (optional; controller can simply call update internally)
    Route::post('/admin/bookings/{id}/mark-paid',  [\App\Http\Controllers\Admin\BookingAdminController::class,'markPaid']);
    Route::post('/admin/bookings/{id}/mark-failed',[\App\Http\Controllers\Admin\BookingAdminController::class,'markFailed']);
});
});
