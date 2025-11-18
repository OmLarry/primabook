<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;

class PermissionController extends Controller
{
    public function index() {
        return Permission::select('id','code','name')->orderBy('code')->get();
    }
}
