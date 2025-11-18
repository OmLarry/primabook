<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Item;
use App\Models\ItemOption;
use App\Models\Banner;
use App\Models\Post;
use App\Models\Page;
use App\Models\Booking;

class AdminStatsController extends Controller
{
    public function index()
    {
        return response()->json([
            'users'    => User::count(),
            'items'    => Item::count(),
            'options'  => ItemOption::count(),
            'banners'  => Banner::count(),
            'posts'    => Post::count(),
            'pages'    => Page::count(),
            'bookings' => Booking::count(),
        ]);
    }
}
