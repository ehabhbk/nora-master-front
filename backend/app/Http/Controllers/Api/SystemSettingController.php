<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
class SystemSettingController extends Controller {
    public function index(){ return response()->json(SystemSetting::orderBy('group')->orderBy('key')->get()); }
    public function bulkUpdate(Request $request){
        $data = $request->validate(['settings'=>'required|array','settings.*.key'=>'required|string','settings.*.value'=>'nullable']);
        foreach($data['settings'] as $s){ SystemSetting::updateOrCreate(['key'=>$s['key']], ['value'=>$s['value'] ?? null, 'type'=>$s['type'] ?? 'string', 'group'=>$s['group'] ?? 'general', 'description'=>$s['description'] ?? null]); }
        return response()->json(SystemSetting::orderBy('group')->orderBy('key')->get());
    }
}
