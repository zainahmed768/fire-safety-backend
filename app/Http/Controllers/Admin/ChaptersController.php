<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreChapterRequest;
use App\Http\Requests\Admin\UpdateChapterRequest;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\UserCourse;
use App\Services\CourseProgressService;
use getID3;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ChaptersController extends Controller
{
    private $chapter;
    protected $courseProgressService;

    public function __construct(Chapter $chapter, CourseProgressService $courseProgressService)
    {
        $this->middleware('auth:admin');
        $this->chapter = $chapter;
        $this->courseProgressService = $courseProgressService;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $data = $this->chapter->allChapters();

            return view('admin.chapters.index', compact('data'));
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
        $data = new Chapter();
        $courses = Course::all();
        $form = [
            'type' => 'create',
            'heading' => 'Create Chapter',
            'method' => 'POST',
            'action' => route('admin.chapters.store'),
            'cancel_url' => route('admin.chapters.index'),
        ];

        return view('admin.chapters.form', compact('data', 'form', 'courses'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreChapterRequest $request)
    {

        try {
            DB::beginTransaction();

            $data = $request->except(
                [
                    '_method',
                    '_token',
                ]
            );
            $data['is_document'] = $request->boolean('is_document');

            if ($request->hasFile('video')) {
                $file = $request->file('video');
                $data['video'] = $this->uploadFile($file, 'chapter-video');

                // Get the full path of the uploaded file
                $videoPath = public_path('storage/' . $data['video']);

                // Fetch video duration using getID3
                $getID3 = new getID3();
                $fileInfo = $getID3->analyze($videoPath);
                if (isset($fileInfo['playtime_string'])) {
                    // Replace ':' with '.' to format the duration as a decimal
                    $duration = str_replace(':', '.', $fileInfo['playtime_string']);
                    $data['video_length'] = $duration; // Store the formatted value directly

                } else {
                    $data['video_length'] = '0.00'; // Default to 0.00 if duration not available
                }
            }

            // Save the chapter along with questions
            $this->chapter->storeChapter($data);

            $userCourses = UserCourse::whereCourseId($request->course_id)->get();
            foreach ($userCourses as $key => $userCourse) {
                $this->courseProgressService->updateProgress($userCourse->course_id, $userCourse->user_id);
            }

            DB::commit();
            return redirect()
                ->route('admin.chapters.index')
                ->with('success', 'Chapter have been added successfully.');
        } catch (\Exception $exception) {
            DB::rollBack();
            Log::error($exception->getMessage());
            Log::info($exception->getTraceAsString());
            return redirect()
                ->back()
                ->withInput() // Retain user input for corrections
                ->with('error', 'Failed to add the Chapter: ' . $exception->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $data = $this->chapter->findChapter($id);
        return view('admin.chapters.show', compact('data'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $data = $this->chapter->findChapter($id);
        $selectedCourseId = $data->course_id ?? null;
        $courses = Course::all();
        $form = [
            'type' => 'create',
            'heading' => 'Edit Chapters',
            'method' => 'PUT',
            'action' => route('admin.chapters.update', $id),
            'cancel_url' => route('admin.chapters.index'),
        ];
        return view('admin.chapters.form', compact('data', 'form', 'courses', 'selectedCourseId'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateChapterRequest $request)
    {
        try {
            DB::beginTransaction();
            //            $chapter = Chapter::findOrFail($request->all());
            $data = $request->except(
                [
                    '_method',
                    '_token',
                ]
            );
            $data['is_document'] = $request->boolean('is_document');

            if ($request->hasFile('video')) {
                $file = $request->file('video');
                $data['video'] = $this->uploadFile($file, 'chapter-video');

                // Get the full path of the uploaded file
                $videoPath = public_path('storage/' . $data['video']);

                // Fetch video duration using getID3
                $getID3 = new getID3();
                $fileInfo = $getID3->analyze($videoPath);
                if (isset($fileInfo['playtime_string'])) {
                    // Replace ':' with '.' to format the duration as a decimal
                    $duration = str_replace(':', '.', $fileInfo['playtime_string']);
                    $data['video_length'] = $duration; // Store the formatted value directly
                } else {
                    $data['video_length'] = '0.00'; // Default to 0.00 if duration not available
                }
            }
            $this->chapter->whereUpdate(['id' => $request->id], $data);
            $userCourses = UserCourse::whereCourseId($request->course_id)->get();
            foreach ($userCourses as $key => $userCourse) {
                $this->courseProgressService->updateProgress($userCourse->course_id, $userCourse->user_id);
            }
            //            $chapter->update($data);
            DB::commit();
        } catch (\Exception $exception) {
            DB::rollBack();
            return redirect()
                ->back()
                ->with('error', $exception->getMessage());
        }
        return redirect()
            ->route('admin.chapters.index')
            ->with('success', 'Chapter has been Updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */

    public function destroy(string $id)
    {
        $result = $this->chapter->deleteChapter($id);

        if ($result['success']) {
            return redirect()
                ->route('admin.chapters.index')
                ->with('success', $result['message']);
        }

        return redirect()
            ->back()
            ->with('error', $result['message']);
    }


    public function uploadFile($file, $name = 'image')
    {
        $directory = public_path('storage/course');

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $extension = $file->getClientOriginalExtension();
        $filename = $name . '-' . time() . '.' . $extension;

        $file->move($directory, $filename);

        return 'course/' . $filename;
    }

    public function updateFile($file, $previous, $name = 'image')
    {
        if (!empty($previous)) {
            $previousPath = public_path('storage/' . $previous);

            if (is_file($previousPath)) {
                unlink($previousPath);
            }
        }

        return $this->uploadFile($file, $name);
    }
}
