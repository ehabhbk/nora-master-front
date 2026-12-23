<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DataQualityReport;
use App\Models\DataSource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DataQualityController extends Controller
{
    public function index(Request $request)
    {
        $q = DataQualityReport::with('dataSource')->orderByDesc('generated_at');
        if ($entity = $request->query('entity_type')) $q->where('entity_type',$entity);
        return response()->json($q->paginate(min((int)$request->query('per_page',20),100)));
    }

    public function evaluate(Request $request)
    {
        $entities = [
            'crops' => ['table'=>'crops','columns'=>['name','crop_category_id','unit']],
            'market_prices' => ['table'=>'market_prices','columns'=>['market_id','crop_id','price_date','retail_price']],
            'production_records' => ['table'=>'production_records','columns'=>['farm_id','crop_id','actual_quantity','harvest_date']],
            'demand_records' => ['table'=>'demand_records','columns'=>['crop_id','demand_quantity','period_start','period_end']],
            'sales_records' => ['table'=>'sales_records','columns'=>['crop_id','sale_date','quantity','unit_price']],
        ];

        $reports = [];
        foreach ($entities as $name => $cfg) {
            $table = $cfg['table'];
            $total = DB::table($table)->count();
            $missing = 0;
            foreach ($cfg['columns'] as $col) {
                $missing += DB::table($table)->whereNull($col)->orWhere($col,'')->count();
            }
            // simple duplicate heuristic: count rows beyond distinct on key columns
            $keyCols = array_slice($cfg['columns'], 0, min(3, count($cfg['columns'])));
            $distinct = DB::table($table)->distinct()->count(DB::raw('CONCAT('.implode(",\"|\",", array_map(fn($c)=>"COALESCE($c,'')",$keyCols)).')'));
            $duplicates = max(0, $total - $distinct);

            $cells = $total * count($cfg['columns']);
            $completeness = $cells > 0 ? round((($cells - $missing) / $cells) * 100, 2) : 100;
            $status = $completeness >= 90 ? 'good' : ($completeness >= 70 ? 'warning' : 'critical');
            $issues = [];
            if ($missing > 0) $issues[] = "قيم مفقودة: $missing";
            if ($duplicates > 0) $issues[] = "سجلات مكررة محتملة: $duplicates";
            if ($total === 0) $issues[] = "لا توجد بيانات مسجلة";

            $reports[] = DataQualityReport::create([
                'data_source_id'=>null,
                'entity_type'=>$name,
                'total_records'=>$total,
                'complete_records'=>max(0,$total - (int)ceil($missing / max(1,count($cfg['columns'])))),
                'missing_values'=>$missing,
                'duplicate_records'=>$duplicates,
                'completeness_percent'=>$completeness,
                'issues'=>$issues,
                'status'=>$status,
                'generated_by'=>$request->user()->id,
                'generated_at'=>now(),
            ]);
        }

        return response()->json(['message'=>'تم تقييم جودة البيانات','reports'=>$reports]);
    }
}
