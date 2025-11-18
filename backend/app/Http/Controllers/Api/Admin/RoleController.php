<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Role;
use App\Models\Permission;

class RoleController extends Controller
{
    public function index() {
        return Role::with('permissions:id,code,name')->get();
    }

    public function store(Request $request) {
        $data = $request->validate([
            'name' => 'required|string|unique:roles,name',
            'is_signup_visible' => 'boolean',
            'permission_ids' => 'array',
            'permission_ids.*' => 'uuid|exists:permissions,id',
        ]);

        $role = Role::create([
            'id'=>Str::uuid(),
            'name'=>$data['name'],
            'is_signup_visible'=>$data['is_signup_visible'] ?? false,
        ]);

        if (!empty($data['permission_ids'])) {
            $role->permissions()->sync($data['permission_ids']);
        }

        return response()->json(['success'=>true,'data'=>$role->load('permissions')]);
    }

    public function update(Request $request, string $id) {
        $role = Role::findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|unique:roles,name,'.$role->id.',id',
            'is_signup_visible' => 'boolean',
            'permission_ids' => 'array',
            'permission_ids.*' => 'uuid|exists:permissions,id',
        ]);

        $role->update([
            'name'=>$data['name'],
            'is_signup_visible'=>$data['is_signup_visible'] ?? false,
        ]);

        if (isset($data['permission_ids'])) {
            $role->permissions()->sync($data['permission_ids']);
        }

        return response()->json(['success'=>true]);
    }

    public function destroy(string $id) {
        Role::findOrFail($id)->delete();
        return response()->json(['success'=>true]);
    }
}
