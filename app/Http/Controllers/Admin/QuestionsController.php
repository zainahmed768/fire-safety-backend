<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quize;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class QuestionsController extends Controller
{
    private $question;
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(Question $question)
    {
        $this->middleware('auth:admin');
        $this->question = $question;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $data = $this->question->allQuestions();
            return view('admin.questions.index', compact('data'));
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $data = new Question();
        $quizes = Quize::all();
        $form = [
            'type' => 'create',
            'heading' => 'Create Questions & Answer',
            'method' => 'POST',
            'action' => route('admin.questions.store'),
            'cancel_url' => route('admin.questions.index'),
        ];

        return view('admin.questions.form', compact('data', 'form', 'quizes'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $quiz = new Quize();
        $validator = Validator::make($request->all(), [
            'quiz_id' => 'required|exists:quizes,id',
            'questions.*.question' => 'required|string',
            'questions.*.options' => 'required|array|size:4',
            'questions.*.options.*' => 'required|string',
            'questions.*.answer' => 'required|string',
            'questions.*.marks' => 'required|numeric|min:1',
        ]);

        $getQuiz = $quiz->findQuiz($request->get('quiz_id'));

        $validator->after(function ($validator) use ($request, $getQuiz) {
            $questions = $request->input('questions', []);

            foreach ($questions as $index => $questionData) {
                if (!isset($questionData['options']) || !isset($questionData['answer'])) {
                    continue;
                }

                if (!in_array($questionData['answer'], $questionData['options'])) {
                    $validator->errors()->add(
                        "questions.$index.answer",
                        "The answer must match one of the options for question " . ($index + 1) . "."
                    );
                }
            }

            // $totalMarks = array_sum(array_column($questions, 'marks'));

            // if ($totalMarks != $getQuiz->total_marks) {
            //     $validator->errors()->add(
            //         'questions',
            //         "The total marks of all questions ($totalMarks) must equal the quiz total marks ({$getQuiz->total_marks})."
            //     );
            // }
        });

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();

        try {

            foreach ($request->input('questions') as $questionData) {
                // Step 1: Create the question with a default answer placeholder
                $question = Question::create([
                    'quiz_id' => $request->get('quiz_id'),
                    'question' => $questionData['question'],
                    'marks' => $questionData['marks'],
                    'answer' => 0, // Default value for non-nullable field
                ]);

                // Step 2: Prepare the options array for createMany
                $options = array_map(function ($optionValue) {
                    return ['value' => $optionValue];
                }, $questionData['options']);

                // Step 3: Create multiple options and get their IDs
                $createdOptions = $question->options()->createMany($options);

                // Step 4: Find the correct option ID
                $correctOption = $createdOptions->firstWhere('value', $questionData['answer']);

                // Step 5: Update the question's answer field with the correct option ID
                if ($correctOption) {
                    $question->update(['answer' => $correctOption->id]);
                } else {
                    // If no matching answer found, set a default option as the answer
                    $question->update(['answer' => $createdOptions->first()->id]);
                }
            }

            DB::commit();
            return redirect()->route('admin.questions.index')->with('success', 'Quiz created successfully!');
        } catch (\Exception $e) {
            DB::rollback();
            Log::error($e->getTraceAsString());
            return redirect()
                ->back()
                ->with('error', 'Something went wrong. Please try again.')
                ->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $question = $this->question->findQuestion($id);
        $data = $this->question->findQuestion($id);
        $quizes = Quize::all();
        $form = [
            'type' => 'create',
            'heading' => 'Update Questions & Answer',
            'method' => 'PUT',
            'action' => route('admin.questions.update', $id),
            'cancel_url' => route('admin.questions.index'),
        ];

        return view('admin.questions.edit', compact('data', 'form', 'quizes', 'question'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Question $question)
    {
        $quiz = new Quize();
        $validator = Validator::make($request->all(), [
            'quiz_id' => 'required|exists:quizes,id',
            'question' => 'required|string',
            'options' => 'required|array|size:4',
            'options.*' => 'required|string',
            'answer' => 'required|string',
            'marks' => 'required|numeric|min:1',
        ]);

        $getQuiz = $quiz->findQuiz($request->get('quiz_id'));

        // $validator->after(function ($validator) use ($request, $getQuiz) {
        //     $questions = $request->input('questions', []);

        //     foreach ($questions as $index => $questionData) {
        //         if (!isset($questionData['options']) || !isset($questionData['answer'])) {
        //             continue;
        //         }

        //         if (!in_array($questionData['answer'], $questionData['options'])) {
        //             $validator->errors()->add(
        //                 "questions.$index.answer",
        //                 "The answer must match one of the options for question " . ($index + 1) . "."
        //             );
        //         }
        //     }

        //     $totalMarks = array_sum(array_column($questions, 'marks'));

        //     if ($totalMarks != $getQuiz->total_marks) {
        //         $validator->errors()->add(
        //             'questions',
        //             "The total marks of all questions ($totalMarks) must equal the quiz total marks ({$getQuiz->total_marks})."
        //         );
        //     }
        // });

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();

        try {

            $question->update([
                'quiz_id' => $request->get('quiz_id'),
                'question' => $request->question,
                'marks' => $request->marks,
                'answer' => 0, // Default value for non-nullable field
            ]);

            // Step 1: Delete existing options
            $question->options()->delete();

            // Step 2: Prepare the options array for createMany
            $options = array_map(function ($optionValue) {
                return ['value' => $optionValue];
            }, $request->options);

            // Step 3: Create new options
            $createdOptions = $question->options()->createMany($options);

            // Step 4: Find the correct option ID
            $correctOption = $createdOptions->firstWhere('value', $request->answer);

            // Step 5: Update the question's answer field with the correct option ID
            if ($correctOption) {
                $question->update(['answer' => $correctOption->id]);
            } else {
                // If no matching answer found, set a default option as the answer
                $question->update(['answer' => $createdOptions->first()->id]);
            }

            DB::commit();
            return redirect()->route('admin.questions.index')->with('success', 'Quiz created successfully!');
        } catch (\Exception $e) {
            DB::rollback();
            Log::error($e->getTraceAsString());
            return redirect()
                ->back()
                ->with('error', 'Something went wrong. Please try again.')
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $this->question->deleteQuestion($id);
            return redirect()
                ->route('admin.questions.index')
                ->with('success', 'Questions has been deleted successfully.');
        } catch (\Exception $exception) {
            return redirect()
                ->back()
                ->with('error', $exception->getMessage());
        }
    }
}
