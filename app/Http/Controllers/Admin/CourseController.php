<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Controller as AdminController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCourseRequest;
use App\Http\Requests\Admin\UpdateCourseRequest;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CourseController extends AdminController
{
    private $course;
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(Course $course)
    {
        $this->middleware('auth:admin');
        $this->course = $course;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $data = $this->course->allCourses();
            return view('admin.courses.index', compact('data'));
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
        $data = new Course();

        $form = [
            'type' => 'create',
            'heading' => 'Create Course',
            'method' => 'POST',
            'action' => route('admin.courses.store'),
            'cancel_url' => route('admin.courses.index'),
        ];

        return view('admin.courses.form', compact('data', 'form'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCourseRequest $request)
    {
        try {
            DB::beginTransaction();

            $data = $request->except(
                [
                    '_method',
                    '_token',
                    'video',
                ]
            );
            $data['is_document'] = $request->boolean('is_document');

            if ($request->hasFile('course_img')) {
                $file = $request->file('course_img');
                $data['course_img'] = $this->uploadFile($file, 'page');
            }

            if ($request->hasFile('thumbnail')) {
                $file = $request->file('thumbnail');
                $data['thumbnail'] = $this->uploadFile($file, 'page');
            }

            // if ($request->hasFile('video')) {
            //     $file = $request->file('video');
            //     $data['introductory_video'] = $this->uploadFile($file, 'page');
            // }

            if ($request->input('what_you_will_learn')) {
                $data['what_you_will_learn'] = json_encode($data['what_you_will_learn']);
            }

            if ($request->input('course_includes')) {
                $data['course_includes'] = json_encode($data['course_includes']);
            }
            // dd($data);

            $this->course->storeCourse($data);
            DB::commit();
        } catch (\Exception $exception) {
            DB::rollBack();

            return redirect()
                ->back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }
        return redirect()
            ->route('admin.courses.index')
            ->with('success', 'Course has been added successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $data = $this->course->findCourse($id);
        return view('admin.courses.show', compact('data'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $data = $this->course->findCourse($id);
        $form = [
            'type' => 'create',
            'heading' => 'Edit Course',
            'method' => 'PUT',
            'action' => route('admin.courses.update', $id),
            'cancel_url' => route('admin.courses.index'),
        ];
        return view('admin.courses.form', compact('data', 'form'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCourseRequest $request)
    {
        //dd($request->all());
        try {
            DB::beginTransaction();
            $course = Course::findOrFail($request->id);
            $data = $request->except(
                [
                    '_method',
                    '_token',
                ]
            );
            $data['is_document'] = $request->boolean('is_document');

            if ($request->hasFile('course_img')) {
                $file = $request->file('course_img');
                $data['course_img'] = $this->updateFile($file, $request->previous_course_img, 'page');
            }

            if ($request->hasFile('thumbnail')) {
                $file = $request->file('thumbnail');
                $data['thumbnail'] = $this->updateFile($file, $request->previous_thumbnail, 'page');
            }

            if ($request->input('what_you_will_learn')) {
                $data['what_you_will_learn'] = json_encode($data['what_you_will_learn']);
            }

            if ($request->input('course_includes')) {
                $data['course_includes'] = json_encode($data['course_includes']);
            }
            // dd($data);

            $course->update($data);
            DB::commit();
        } catch (\Exception $exception) {
            DB::rollBack();
            return redirect()
                ->back()
                ->with('error', $exception->getMessage());
        }
        return redirect()
            ->route('admin.courses.index')
            ->with('success', 'Course has been Updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            // Start a transaction to ensure all operations are atomic
            DB::beginTransaction();

            // Find the course
            $course = $this->course->find($id);
            if (!$course) {
                throw new \Exception('Course not found.');
            }

            // Delete all related data
            // 1. Chapters and related data
            if ($course->chapters) {
                foreach ($course->chapters as $chapter) {
                    // Delete quizes and their related data
                    if ($chapter->quizes) {
                        foreach ($chapter->quizes as $quiz) {
                            // Delete quiz results
                            if ($quiz->result) {
                                $quiz->result()->delete();
                            }

                            // Delete questions and their options
                            if ($quiz->questions) {
                                foreach ($quiz->questions as $question) {
                                    if ($question->options) {
                                        $question->options()->delete();
                                    }
                                    $question->delete();
                                }
                            }

                            // Delete the quiz
                            $quiz->delete();
                        }
                    }

                    // Delete user-chapter relationships
                    if ($chapter->userChapters) {
                        $chapter->userChapters()->delete();
                    }

                    // Delete the chapter
                    $chapter->delete();
                }
            }

            // 2. Delete user-course relationships
            if ($course->userCourses) {
                $course->userCourses()->delete();
            }

            // 3. Delete certificates associated with the course
            if ($course->certificates) {
                $course->certificates()->delete();
            }

            // 4. Delete course results
            if ($course->courseResults) {
                $course->courseResults()->delete();
            }

            if ($course->reviews) {
                $course->reviews()->delete();
            }

            // Finally, delete the course
            $course->delete();

            // Commit the transaction
            DB::commit();

            return redirect()
                ->route('admin.courses.index')
                ->with('success', 'Course and all related data have been deleted successfully.');
        } catch (\Exception $exception) {
            // Rollback the transaction on error
            DB::rollBack();

            return redirect()
                ->back()
                ->with('error', $exception->getMessage());
        }
    }

    public function uploadVideo(Request $request)
    {
        try {
            if (!$request->hasFile('video')) {
                return response()->json(['success' => false, 'message' => 'No video uploaded'], 400);
            }

            $file = $request->file('video');
            $filename = $this->uploadFile($file, 'video');

            return response()->json(['success' => true, 'filename' => $filename, 'message' => 'Video uploaded successfully']);
        } catch (\Exception $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage()], 500);
        }
    }

    // function uploadFile($file, $name = 'image')
    // {
    //     $extension = $file->getClientOriginalExtension(); // getting image extension
    //     $filename  = $name . '-' . time() . '.' . $extension;
    //     $file->move(uploadsDir('front'), $filename);
    //     return $filename;
    // }

    // function updateFile($file, $previous, $name = 'image')
    // {
    //     //check if upload successfully
    //     if (!empty($previous && file_exists(uploadsDir('front') . $previous))) {
    //         unlink(uploadsDir('front') . $previous);
    //     }

    //     return $this->uploadFile($file, $name);
    // }
    // function uploadFile($file, $name = 'image')
    // {
    //     $extension = $file->getClientOriginalExtension(); // Getting file extension
    //     $filename = $name . '-' . time() . '.' . $extension;
    //     $path = $file->storeAs('public/course', $filename);

    //     return str_replace('public/', '', $path); // Return relative path
    // }

    // function updateFile($file, $previous, $name = 'image')
    // {
    //     // Check if the previous file exists and delete it
    //     if (!empty($previous) && Storage::exists('public/' . $previous)) {
    //         Storage::delete('public/' . $previous);
    //     }

    //     // Upload the new file
    //     return $this->uploadFile($file, $name);
    // }
}
