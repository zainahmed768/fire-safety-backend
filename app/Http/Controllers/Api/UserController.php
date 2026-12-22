<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\BaseController;
use App\Http\Requests\Api\StoreStudentRequest;
use App\Mail\StudentAssignedMail;
use App\Mail\StudentSignupMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class UserController extends BaseController
{
    public function info(Request $request)
    {

        try {
            $getUserData = User::find($request->user()->id);
            if ($getUserData->role == 0) {
                unset($getUserData->company_name);
            }
            return $this->respond($getUserData, [], true, __('responseMessages.dataRetrieved'));
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function logout(Request $request)
    {
        try {
            $request->user()->currentAccessToken()->delete();
            return $this->respondSuccess(__('responseMessages.logout'));
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function changePassword(Request $request)
    {
        //        try {
        DB::beginTransaction();
        $validator = Validator::make($request->all(), [
            'current_password' => 'required',
            'password' => 'required|min:8|required_with:confirm_password|same:confirm_password|regex:/^.*(?=.{3,})(?=.*[a-zA-Z])(?=.*[0-9])(?=.*[\d\x])(?=.*[!$#%]).*$/',
            'confirm_password' => 'min:8',
        ], [
            'password.required' => 'The password is required.',
            'password.regex' => 'The password must be at least 8 characters long and include at least one uppercase letter, one lowercase letter, one number, and one special character.',
        ]);

        if ($validator->fails()) {
            return $this->respondBadRequest($validator->errors());
        }
        $CheckPass = Hash::check($request->current_password, $request->user()->password);
        if ($CheckPass) {

            $newPassword = Hash::make($request->input('password'));
            User::find($request->user()->id)->update(['password' => $newPassword]);
            DB::commit();
            return $this->respondSuccess('Password Successfully Changed');
        } else {
            return $this->respondMethodNotAllowed('Old Password Not Match');
        }

        //        } catch (\Exception $e) {
        //            DB::rollBack();
        //            return $this->respondInternalError($e->getMessage());
        //        }
    }

    public function update(Request $request)
    {

        try {
            DB::beginTransaction();
            $validator = Validator::make($request->all(), [
                'first_name' => 'required|min:3|max:100',
                'last_name' => 'required|min:3|max:100',
                'phone' => 'min:10|max:15',
                'image' => "image",
                "previous_image" => "nullable",
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest($validator->errors());
            }
            $data = $request->except(
                [
                    '_method',
                    '_token',
                ]
            );
            $previousimage = $request->previous_image;

            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $data['image'] = $this->updateFile($file, $previousimage, 'user');
            } else {
                $data['image'] = $previousimage;
            }

            $user = auth()->user();
            $user->update($data);
            DB::commit();
            return $this->respond($user, [], true, 'Your Profile has been successfully Updated');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function updateStatus(Request $request)
    {
        try {
            $user = User::find($request->user()->id);
            $fieldToUpdate = '';
            if ($user->type == '1') {
                $fieldToUpdate = '0';
                $fieldToUpdate2 = '1';
                $message = 'You Are Now Traveller';
            } elseif ($user->type == '0' || $user->type == null) {
                $fieldToUpdate = '1';
                $fieldToUpdate2 = '0';
                $message = 'You Are Now Property Owner';
            }

            User::where('id', $request->user()->id)->update(['type' => $fieldToUpdate, 'last_type' => $fieldToUpdate2]);
            return $this->respondSuccess($message);
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function get_uploaded_images(Request $request)
    {
        try {

            $getUploadedImages = UserImage::where('user_id', $request->user()->id)->orderBy('created_at', 'DESC')->get();

            return $this->respond($getUploadedImages, [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function profile_image(Request $request)
    {
        try {
            DB::beginTransaction();

            if (!$request->hasFile('image')) {
                return $this->respondBadRequest([], false, 'File Not Found');
            }

            $allowedfileExtension = ['jpeg', 'JPEG', 'jpg', 'JPG', 'png', 'PNG', 'webp'];
            $file = $request->file('image');
            $errors = [];

            $extension = $file->getClientOriginalExtension();

            $check = in_array($extension, $allowedfileExtension);
            if ($check) {

                $path = $file->store('user', 'public');
                $type = $file->getClientOriginalExtension();

                $user = User::where('id', $request->user()->id)->update(['image' => $path]);

                $user = User::find($request->user()->id);
                DB::commit();
                return $this->respond($user, [], true, 'Success');
            } else {
                return $this->respondBadRequest([], false, 'Invalid File Format');
            }
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function cover_image(Request $request)
    {
        try {
            DB::beginTransaction();

            if (!$request->hasFile('cover_image')) {
                return $this->respondBadRequest([], false, __('responseMessages.upload_file_not_found'));
            }

            $allowedfileExtension = ['jpeg', 'JPEG', 'jpg', 'JPG', 'png', 'PNG', 'webp'];
            $file = $request->file('cover_image');
            $errors = [];

            $extension = $file->getClientOriginalExtension();

            $check = in_array($extension, $allowedfileExtension);
            if ($check) {
                $path = $file->store('user', 'public');
                $type = $file->getClientOriginalExtension();

                User::where('id', $request->user()->id)->update(['cover_image' => $path]);

                $user = User::find($request->user()->id);
                DB::commit();
                return $this->respond($user, [], true, __('responseMessages.updateSuccessfully'));
            } else {
                return $this->respondBadRequest([], false, __('responseMessages.invalid_file_format'));
            }
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondInternalError($e->getMessage());
        }
    }

    // public function myStudents()
    // {
    //     try {

    //         if (auth()->user()->role != User::TEAMMEMBER) {
    //             return $this->respondForbidden(["You are not allowed to access this route"], false, __('You are not allowed to access this route'));
    //         }

    //         $search = request('search');
    //         $students = User::where('created_by', auth()->id())
    //             ->whereRole(User::STUDENT)
    //             ->with('courses.chapters.quizes.result')
    //             ->when($search, function ($query) use ($search) {
    //                 $query->where('first_name', 'LIKE', '%' . $search . '%')
    //                     ->orWhere('last_name', 'LIKE', '%' . $search . '%')
    //                     ->orWhere('email', 'LIKE', '%' . $search . '%');
    //             })
    //             ->get();

    //         if ($students->isNotEmpty()) {
    //             return $this->respond($students, [], true, __('Data Retrieved'));
    //         } else {
    //             return $this->respond([], "Students Not Found", false, __('Students Not Found'));
    //         }
    //     } catch (\Exception $e) {
    //         Log::info($e->getTraceAsString());
    //         return $this->respondInternalError($e->getMessage());
    //     }
    // }

    public function myStudents()
    {
        try {
            if (auth()->user()->role != User::TEAMMEMBER) {
                return $this->respondForbidden(["You are not allowed to access this route"], false, __('You are not allowed to access this route'));
            }

            $search = request('search');
            $students = User::where('created_by', auth()->id())
                ->whereRole(User::STUDENT)
                ->with('courses.chapters.quizes.result')
                ->when($search, function ($query) use ($search) {
                    $query->where('first_name', 'LIKE', '%' . $search . '%')
                        ->orWhere('last_name', 'LIKE', '%' . $search . '%')
                        ->orWhere('email', 'LIKE', '%' . $search . '%');
                })
                ->get();

            if ($students->isEmpty()) {
                return $this->respond([], "Students Not Found", false, __('Students Not Found'));
            }
            return $this->respond($students, [], true, __('Data Retrieved'));
        } catch (\Exception $e) {
            Log::info($e->getTraceAsString());
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function getStudentDetail($userId)
    {
        try {
            // Fetch the student along with their courses and related data
            $student = User::where('id', $userId)
                ->whereRole(User::STUDENT)
                ->with('courses.chapters.quizes.result')
                ->first();

            if (!$student) {
                return $this->respond([], "Student Not Found", false, __('Student Not Found'));
            }

            // Prepare data for each course
            $coursesData = $student->courses->map(function ($course) use ($student) {
                return [
                    'course' => $course,
                    'chaptersCovered' => $course->getChaptersCoveredForUser($student),
                    'quizTotalMarks' => $course->getQuizTotalMarksForUser($student),
                    'achievedMarks' => $course->getAchievedMarksForUser($student),
                    'quizPercentage' => $course->getQuizPercentageForUser($student),
                    'chapterScores' => $course->getChapterScoresForUser($student),
                ];
            });

            $studentData = [
                'student' => [
                    'id' => $student->id,
                    'first_name' => $student->first_name,
                    'last_name' => $student->last_name,
                    'name' => $student->name,
                    'email' => $student->email,
                    'image' => $student->image_url,
                ],
                'courses' => $coursesData,
            ];

            return $this->respond($studentData, [], true, __('Data Retrieved'));
        } catch (\Exception $e) {
            Log::info($e->getTraceAsString());
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function addStudent(StoreStudentRequest $request)
    {
        try {
            $validated = $request->validated();

            // Check if the student already exists by email
            $student = User::where('email', $validated['email'])->first();

            if ($student) {
                // Scenario 1: Student exists
                $student->created_by = $validated['created_by'];
                $student->save();

                // Send email notification to the existing student
                Mail::to($student->email)->send(new StudentAssignedMail($student));

                return $this->respond($student, [], true, __('Student assigned to team member successfully.'));
            } else {
                // Scenario 2: Student does not exist
                $signupLink = 'https://safety-build-api.developer-ourbase-camp.com/sign-up'
                    . '?role=0'
                    . '&created_by=' . $validated['created_by'];

                // Send email to the student with signup link
                Mail::to($validated['email'])->send(new StudentSignupMail($validated['email'], $signupLink));

                return $this->respond([], [], true, __('Signup link sent to the student.'));
            }
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            Log::info($e->getTraceAsString());
            return $this->respondInternalError($e->getMessage());
        }

    }

}
