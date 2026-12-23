<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
class NotificationController extends Controller {
    public function index(Request $request){
        $q = Notification::where('user_id',$request->user()->id)->orderByDesc('id');
        if($request->query('unread')) $q->where('is_read',false);
        return response()->json($q->paginate(min((int)$request->query('per_page',20),100)));
    }
    public function markRead(Request $request, Notification $notification){
        if($notification->user_id !== $request->user()->id) abort(403);
        $notification->update(['is_read'=>true,'read_at'=>now()]);
        return response()->json($notification);
    }
    public function markAllRead(Request $request){
        Notification::where('user_id',$request->user()->id)->where('is_read',false)->update(['is_read'=>true,'read_at'=>now()]);
        return response()->json(['message'=>'ok']);
    }
}
