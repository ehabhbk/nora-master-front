<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\ConsumerSurvey;
use App\Models\SurveyQuestion;
use App\Models\SurveyResponse;
use Illuminate\Http\Request;

class ConsumerSurveyController extends Controller
{
    public function index(Request $request){
        $q = ConsumerSurvey::withCount(['questions','responses'])->with('region')->orderByDesc('id');
        if ($s=$request->query('search')) $q->where('title','like',"%$s%");
        if ($status=$request->query('status')) $q->where('status',$status);
        return response()->json($q->paginate(min((int)$request->query('per_page',15),100)));
    }
    public function show(ConsumerSurvey $survey){ return response()->json($survey->load(['questions','region'])); }
    public function store(Request $request){
        $data = $request->validate([
            'title'=>'required|string|max:255','description'=>'nullable|string','target_region_id'=>'nullable|exists:regions,id','start_date'=>'nullable|date','end_date'=>'nullable|date','status'=>'nullable|in:draft,active,closed',
            'questions'=>'nullable|array',
            'questions.*.question_text'=>'required|string','questions.*.type'=>'required|in:text,single_choice,multiple_choice,scale,number','questions.*.options'=>'nullable|array','questions.*.is_required'=>'boolean','questions.*.order'=>'nullable|integer'
        ]);
        $questions = $data['questions'] ?? []; unset($data['questions']);
        $data['created_by']=$request->user()->id;
        $survey = ConsumerSurvey::create($data);
        foreach($questions as $i=>$q){ $q['order']=$q['order'] ?? $i; $survey->questions()->create($q); }
        return response()->json($survey->load('questions'),201);
    }
    public function update(Request $request, ConsumerSurvey $survey){
        $data = $request->validate(['title'=>'sometimes|string|max:255','description'=>'nullable|string','target_region_id'=>'nullable|exists:regions,id','start_date'=>'nullable|date','end_date'=>'nullable|date','status'=>'nullable|in:draft,active,closed',
            'questions'=>'nullable|array','questions.*.id'=>'nullable|integer','questions.*.question_text'=>'required|string','questions.*.type'=>'required|in:text,single_choice,multiple_choice,scale,number','questions.*.options'=>'nullable|array','questions.*.is_required'=>'boolean','questions.*.order'=>'nullable|integer']);
        $questions = $data['questions'] ?? null; unset($data['questions']);
        $survey->update($data);
        if (is_array($questions)) {
            $keep = [];
            foreach ($questions as $i=>$q) {
                $q['order']=$q['order'] ?? $i;
                if (!empty($q['id'])) { $sq = SurveyQuestion::where('survey_id',$survey->id)->find($q['id']); if($sq){ $sq->update($q); $keep[]=$sq->id; } }
                else { $keep[] = $survey->questions()->create($q)->id; }
            }
            $survey->questions()->whereNotIn('id',$keep)->delete();
        }
        return response()->json($survey->load('questions'));
    }
    public function destroy(ConsumerSurvey $survey){ $survey->delete(); return response()->json(['message'=>'تم الحذف']); }

    public function submitResponses(Request $request, ConsumerSurvey $survey){
        $data = $request->validate([
            'consumer_profile_id'=>'nullable|exists:consumer_profiles,id',
            'answers'=>'required|array|min:1',
            'answers.*.question_id'=>'required|exists:survey_questions,id',
            'answers.*.answer_text'=>'nullable|string',
            'answers.*.answer_number'=>'nullable|numeric',
            'answers.*.answer_json'=>'nullable|array',
        ]);
        foreach ($data['answers'] as $a) {
            SurveyResponse::create([
                'survey_id'=>$survey->id,
                'question_id'=>$a['question_id'],
                'consumer_profile_id'=>$data['consumer_profile_id'] ?? null,
                'user_id'=>$request->user()->id,
                'answer_text'=>$a['answer_text'] ?? null,
                'answer_number'=>$a['answer_number'] ?? null,
                'answer_json'=>$a['answer_json'] ?? null,
            ]);
        }
        return response()->json(['message'=>'تم حفظ الاستجابة']);
    }

    public function results(ConsumerSurvey $survey){
        $survey->load('questions');
        $results = $survey->questions->map(function($q) use ($survey){
            $responses = SurveyResponse::where('survey_id',$survey->id)->where('question_id',$q->id)->get();
            $summary = null;
            if (in_array($q->type,['single_choice','multiple_choice'])) {
                $counts = [];
                foreach($responses as $r){
                    $vals = $r->answer_json ?? ($r->answer_text ? [$r->answer_text] : []);
                    foreach((array)$vals as $v){ $counts[$v] = ($counts[$v] ?? 0) + 1; }
                }
                $summary = $counts;
            } elseif (in_array($q->type,['scale','number'])) {
                $nums = $responses->pluck('answer_number')->filter(fn($v)=>$v!==null);
                $summary = ['avg'=>round((float)$nums->avg(),2),'min'=>$nums->min(),'max'=>$nums->max(),'count'=>$nums->count()];
            } else {
                $summary = ['samples'=>$responses->take(10)->pluck('answer_text')->filter()->values()];
            }
            return [
                'question_id'=>$q->id,
                'question_text'=>$q->question_text,
                'type'=>$q->type,
                'responses_count'=>$responses->count(),
                'summary'=>$summary,
            ];
        });
        return response()->json(['survey'=>$survey->only(['id','title','status']),'results'=>$results]);
    }
}
