<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
class AuditLogController extends Controller {
    public function index(Request $request){
        $q = AuditLog::with('user')->orderByDesc('id');
        if($a=$request->query('action')) $q->where('action',$a);
        if($e=$request->query('entity_type')) $q->where('entity_type',$e);
        return response()->json($q->paginate(min((int)$request->query('per_page',20),100)));
    }
}
