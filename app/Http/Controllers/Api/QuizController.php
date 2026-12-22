<?php

namespace App\Http\Controllers\Api;

use App\Models\Quize;
use App\Models\QuizResult;
use App\Services\CourseProgressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class QuizController extends BaseController
{
    protected $courseProgressService;

    public function __construct(CourseProgressService $courseProgressService)
    {
        $this->courseProgressService = $courseProgressService;
    }

    public function getQuizDetail(Quize $quize)
    {
        if (!$quize) {
            return $this->respond([], __('Quiz Not Found'), false, __('Quiz Not Found'));
        }

        $quize->load(['questions.options', 'questions.answerValue']);
        return $this->respond($quize, [], true, __('Data Retrieved'));
    }

    public function takeQuiz(Request $request)
    {
        $request->validate([
            'quiz_id' => 'required|exists:quizes,id',
            'answers' => 'required|array',
            'answers.*.question_id' => 'required|exists:questions,id',
            'answers.*.option_id' => 'required|exists:options,id',
        ]);

        DB::beginTransaction();

        try {
            $userId = auth()->id();
            $quiz = Quize::with('chapter')->findOrFail($request->quiz_id);

            $questions = $quiz->questions()->with('answerValue')->get();
            $totalMarks = $quiz->total_marks;
            $marksObtained = 0;

            foreach ($request->answers as $answer) {
                $question = $questions->where('id', $answer['question_id'])->first();

                if ($question && $question->answerValue->id == $answer['option_id']) {
                    $marksObtained += $question->marks ?? 1;
                }
            }

            $quizResult = QuizResult::updateOrCreate(
                ['quiz_id' => $quiz->id, 'user_id' => $userId],
                [
                    'marks_obtained' => $marksObtained > $totalMarks ? $totalMarks : $marksObtained,
                    'total_marks' => $totalMarks,
                    'completed' => true,
                ]
            );

            $this->courseProgressService->updateProgress($quiz->chapter->course_id, $userId);

            DB::commit();

            return $this->respond([
                'quiz_result_id' => $quizResult->id,
                'marks_obtained' => $quizResult->marks_obtained,
                'total_marks' => $quizResult->total_marks,
            ], [], true, __('Quiz Submitted Successfully'));

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getMessage());
            Log::error($e->getTraceAsString());
            return $this->respondInternalError(__('An error occurred while submitting the quiz.'));
        }
    }
}
