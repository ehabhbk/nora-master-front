<?php
namespace App\Http\Controllers\Api;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UserController extends CrudController
{
    protected string $model = User::class;
    protected array $with = ['roles','region'];
    protected array $searchable = ['name','email','phone'];
    protected array $filterable = ['status','region_id'];
    protected array $rules = [
        'name'=>'required|string|max:255',
        'email'=>'required|email|unique:users,email',
        'password'=>['required', 'min:6'],
        'phone'=>'nullable|string|max:30',
        'status'=>'nullable|in:active,inactive,suspended',
        'region_id'=>'nullable|exists:regions,id',
        'organization'=>'nullable|string|max:255',
        'role_slugs'=>'nullable|array',
        'role_slugs.*'=>'string|exists:roles,slug',
    ];

    public function store(Request $request)
    {
        $data = $request->validate($this->rules);
        $roles = $data['role_slugs'] ?? [];
        unset($data['role_slugs']);
        $data['password'] = Hash::make($data['password']);
        $user = User::create($data);
        if ($roles) $user->roles()->sync(Role::whereIn('slug',$roles)->pluck('id'));
        return response()->json($user->load($this->with), 201);
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $data = $request->validate([
            'name'=>'sometimes|string|max:255',
            'email'=>'sometimes|email|unique:users,email,'.$id,
            'password'=>['nullable','min:6'],
            'phone'=>'nullable|string|max:30',
            'status'=>'nullable|in:active,inactive,suspended',
            'region_id'=>'nullable|exists:regions,id',
            'organization'=>'nullable|string|max:255',
            'role_slugs'=>'nullable|array',
            'role_slugs.*'=>'string|exists:roles,slug',
        ]);
        $roles = $data['role_slugs'] ?? null;
        unset($data['role_slugs']);
        if (!empty($data['password'])) $data['password'] = Hash::make($data['password']); else unset($data['password']);
        $user->update($data);
        if (is_array($roles)) $user->roles()->sync(Role::whereIn('slug',$roles)->pluck('id'));
        return response()->json($user->load($this->with));
    }
}
