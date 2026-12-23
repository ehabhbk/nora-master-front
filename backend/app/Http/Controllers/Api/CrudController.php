<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Model;

class CrudController extends Controller
{
    protected string $model;
    protected array $with = [];
    protected array $searchable = [];
    protected array $rules = [];
    protected array $orderBy = ['id','desc'];

    public function index(Request $request)
    {
        $q = ($this->model)::query()->with($this->with);
        if ($s = $request->query('search')) {
            $q->where(function($w) use ($s) {
                foreach ($this->searchable as $col) $w->orWhere($col, 'like', "%$s%");
            });
        }
        foreach ($request->query() as $k => $v) {
            if (in_array($k, ['search','page','per_page','sort','dir'])) continue;
            if ($v === null || $v === '') continue;
            if (in_array($k, $this->filterable ?? [])) $q->where($k, $v);
        }
        $sort = $request->query('sort', $this->orderBy[0]);
        $dir = $request->query('dir', $this->orderBy[1]);
        $q->orderBy($sort, $dir);
        $perPage = min((int)$request->query('per_page', 15), 100);
        return response()->json($q->paginate($perPage));
    }

    public function show($id)
    {
        return response()->json(($this->model)::with($this->with)->findOrFail($id));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules);
        $item = ($this->model)::create($data);
        $this->afterSave($item, $request);
        return response()->json($item->load($this->with), 201);
    }

    public function update(Request $request, $id)
    {
        $item = ($this->model)::findOrFail($id);
        $rules = $this->rulesForUpdate($id);
        $data = $request->validate($rules);
        $item->update($data);
        $this->afterSave($item, $request);
        return response()->json($item->load($this->with));
    }

    public function destroy($id)
    {
        $item = ($this->model)::findOrFail($id);
        $item->delete();
        return response()->json(['message' => 'تم الحذف بنجاح']);
    }

    protected function rulesForUpdate($id): array { return $this->rules; }
    protected function afterSave(Model $item, Request $request): void {}
}
