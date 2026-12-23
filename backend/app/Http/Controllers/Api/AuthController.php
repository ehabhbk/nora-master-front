<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => ['required', 'confirmed', Password::min(6)],
            'phone' => 'nullable|string|max:30',
            'role' => 'required|string|in:farmer,trader,consumer,authority,researcher',
            'organization' => 'nullable|string|max:255',
            'region_id' => 'nullable|exists:regions,id',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'phone' => $data['phone'] ?? null,
            'organization' => $data['organization'] ?? null,
            'region_id' => $data['region_id'] ?? null,
            'status' => 'active',
        ]);

        $role = \App\Models\Role::where('slug', $data['role'])->first();
        if ($role) $user->roles()->sync([$role->id]);

        // Auto create profile for farmer/consumer
        if ($data['role'] === 'farmer') {
            \App\Models\Farmer::create([
                'user_id' => $user->id,
                'region_id' => $user->region_id,
                'full_name' => $user->name,
                'phone' => $user->phone,
            ]);
        }
        if ($data['role'] === 'consumer') {
            \App\Models\ConsumerProfile::create([
                'user_id' => $user->id,
                'region_id' => $user->region_id,
                'full_name' => $user->name,
                'phone' => $user->phone,
            ]);
        }

        $token = $user->createToken('api')->plainTextToken;
        $user->load('roles');

        return response()->json(['token' => $token, 'user' => $this->userPayload($user)], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $data['email'])->with('roles')->first();
        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'بيانات الدخول غير صحيحة'], 422);
        }
        if ($user->status !== 'active') {
            return response()->json(['message' => 'الحساب غير مفعل'], 403);
        }

        $user->update(['last_login_at' => now()]);
        AuditLog::create(['user_id'=>$user->id,'action'=>'login','entity_type'=>'User','entity_id'=>$user->id,'ip_address'=>$request->ip(),'user_agent'=>substr((string)$request->userAgent(),0,500)]);
        $token = $user->createToken('api')->plainTextToken;

        return response()->json(['token' => $token, 'user' => $this->userPayload($user)]);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $this->userPayload($request->user()->load('roles','region'))]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'تم تسجيل الخروج']);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string|max:30',
            'organization' => 'nullable|string|max:255',
            'region_id' => 'nullable|exists:regions,id',
            'password' => ['nullable','confirmed', Password::min(6)],
        ]);
        if (!empty($data['password'])) $data['password'] = Hash::make($data['password']);
        else unset($data['password']);
        $user->update($data);
        return response()->json(['user' => $this->userPayload($user->fresh('roles','region'))]);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'status' => $user->status,
            'organization' => $user->organization,
            'region_id' => $user->region_id,
            'region' => $user->relationLoaded('region') ? $user->region : null,
            'roles' => $user->roles->map(fn($r)=>['id'=>$r->id,'name'=>$r->name,'slug'=>$r->slug])->values(),
            'role_slugs' => $user->roles->pluck('slug')->values(),
            'last_login_at' => $user->last_login_at,
        ];
    }
}
