<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Role;
class RoleController extends Controller {
    public function index() { return response()->json(Role::withCount('users')->get()); }
    public function show(Role $role) { return response()->json($role->load('permissions')); }
}
