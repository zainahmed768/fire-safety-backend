<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreQuizRequest;
use App\Http\Requests\Admin\UpdateQuizRequest;
use App\Models\Chapter;
use App\Models\Quize;
use Illuminate\Support\Facades\DB;

class QuizController extends Controller
{
    private $quiz;
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(Quize $quiz)
    {
        $this->middleware('auth:admin');
        $this->quiz = $quiz;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $data = $this->quiz->allQuizes();

            return view('admin.quiz.index', compact('data'));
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
        $data = new Quize();
        $chapters = Chapter::all();
        $form = [
            'type' => 'create',
            'heading' => 'Create Quiz',
            'method' => 'POST',
            'action' => route('admin.quiz.store'),
            'cancel_url' => route('admin.quiz.index'),
        ];

        return view('admin.quiz.form', compact('data', 'form', 'chapters'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreQuizRequest $request)
    {

        try {
            DB::beginTransaction();

            $data = $request->except(
                [
                    '_method',
                    '_token',
                ]
            );
            // dd($request->all());
            $data['attempt'] = 0;
            $this->quiz->storeQuiz($data);
            DB::commit();
        } catch (\Exception $exception) {
            DB::rollBack();
            return redirect()
                ->back()
                ->with('error', $exception->getMessage());
        }
        return redirect()
            ->route('admin.quiz.index')
            ->with('success', 'Quiz has been added successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $data = $this->quiz->findQuiz($id);
        return view('admin.quiz.show', compact('data'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $data = $this->quiz->findQuiz($id);
        $chapters = Chapter::all();
        $form = [
            'type' => 'create',
            'heading' => 'Edit Quiz',
            'method' => 'PUT',
            'action' => route('admin.quiz.update', $id),
            'cancel_url' => route('admin.quiz.index'),
        ];
        return view('admin.quiz.form', compact('data', 'form', 'chapters'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateQuizRequest $request)
    {
        try {
            DB::beginTransaction();
            $quiz = Quize::findOrFail($request->id);
            $data = $request->except(
                [
                    '_method',
                    '_token',
                ]
            );
            $quiz->update($data);
            DB::commit();
        } catch (\Exception $exception) {
            DB::rollBack();
            return redirect()
                ->back()
                ->with('error', $exception->getMessage());
        }
        return redirect()
            ->route('admin.quiz.index')
            ->with('success', 'Quiz has been Updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $this->quiz->deleteQuiz($id);
            return redirect()
                ->route('admin.quiz.index')
                ->with('success', 'Quiz has been deleted successfully.');
        } catch (\Exception $exception) {
            return redirect()
                ->back()
                ->with('error', $exception->getMessage());
        }
    }
}
