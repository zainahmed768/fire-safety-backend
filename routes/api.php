<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Auth\ForgetPasswordController;
use App\Http\Controllers\Api\ChapterController;
use App\Http\Controllers\Api\Course\CourseApiController;
use App\Http\Controllers\Api\QuizController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\WishlistController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
 */

Route::group(['prefix' => 'v1'], function () {
    Route::group(['prefix' => 'auth', 'namespace' => 'Auth'], function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('social-login', [AuthController::class, 'SocialLogin']);
        Route::get('verification/resend/{id}', [AuthController::class, 'sendVerificationEmail']);
        Route::post('send-otp', [AuthController::class, 'sendOtp']);
        Route::post('check-otp', [AuthController::class, 'submitOtp']);
        Route::post('verify-otp', [AuthController::class, 'verifyOtp']);
        Route::post('reset-password', [AuthController::class, 'reset_password_submit']);
        Route::post('forget-password', [ForgetPasswordController::class, 'sendMail']);
        Route::post('check-code', [ForgetPasswordController::class, 'checkCode']);
        Route::post('update-new-password', [ForgetPasswordController::class, 'resetPassword']);
    });

    Route::group(['middleware' => 'auth:sanctum'], function () {

        Route::post('auth/change-password', [AuthController::class, 'changePassword']);

        Route::group(['prefix' => 'user'], function () {
            route::get('info', 'UserController@info');
            route::post('changePassword', 'UserController@changePassword');
            route::post('profile-image', 'UserController@profile_image');
            route::post('update', 'UserController@update');
            route::get('update-status', 'UserController@updateStatus');

            Route::get('my-students', 'UserController@myStudents');
            Route::get('student-detail/{id}', 'UserController@getStudentDetail');
            Route::post('add-student', 'UserController@addStudent');
        });

        Route::group(['prefix' => 'chat', 'namespace' => 'Chat'], function () {
            route::post('store', 'ChatController@store');
            Route::get('show', 'ChatController@index');
            Route::get('unread', 'ChatController@unreadChats');
            Route::post('update', 'ChatController@updateReadStatus')->name('update');
            Route::post('deleteMessage', 'ChatController@deleteMessage')->name('delete-message');
            Route::get('showSingleChat', 'ChatController@showSingleChat');
        });

        Route::group(['prefix' => 'notification'], function () {
            route::get('show', 'NotificationController@index');
            route::get('read-all', 'NotificationController@readAll');
            route::get('read/{id}', 'NotificationController@read');
        });

        // Property Owner Apis
        Route::middleware('check.property_type')->group(function () {
            Route::group(['prefix' => 'property-listing', 'namespace' => 'Property'], function () {
                route::get('get', 'ListingController@index');
                route::get('by-miles', 'ListingController@listingByMiles');
                route::get('show', 'ListingController@show');
                route::get('delete', 'ListingController@delete');
                route::post('store', 'ListingController@store');
                route::post('update', 'ListingController@update');
                route::post('delete-file', 'ListingController@deleteFile');
            });

            Route::group(['prefix' => 'bids', 'namespace' => 'Property'], function () {
                route::get('get', 'BidsController@index');
                route::get('show', 'BidsController@show');
                route::post('update-status', 'BidsController@updateBid');
            });

            Route::group(['prefix' => 'home', 'namespace' => 'Property'], function () {
                route::get('get', 'BidsController@homeApi');
            });

            Route::group(['prefix' => 'bookings', 'namespace' => 'Property'], function () {
                route::get('get', 'BookingsController@index');
                route::get('show', 'BookingsController@show');
                route::get('unavailable-properties', 'BookingsController@getUnAvailableProperties');
                route::post('update-unavailable', 'BookingsController@updatePropertyStatus');
            });
        });

        // Traveller Apis
        Route::middleware('traveller_type')->group(function () {
            Route::group(['prefix' => 'traveller-bids', 'namespace' => 'Traveller'], function () {
                route::get('get', 'BidsController@index');
                route::get('get-current-bid', 'BidsController@getCurrentBid');
                route::get('get-properties', 'BidsController@getProperties');
                route::get('show', 'BidsController@show');
                route::post('store', 'BidsController@store');
                route::post('cancelled-bid', 'BidsController@cancelBid');
                route::post('update-pre', 'BidsController@updatePrefences');
                route::get('get-pre', 'BidsController@getPrefences');
            });

            Route::group(['prefix' => 'traveller-bookings', 'namespace' => 'Traveller'], function () {
                route::get('get', 'BookingsController@index');
                route::get('show', 'BookingsController@show');
                route::post('store', 'BookingsController@store');
                route::get('cancel', 'BookingsController@cancel');
            });
        });

        // Order the courses
        Route::post('order-store', 'OrderController@store');
        Route::get('my-orders', 'OrderController@myOrders');
        Route::post('check-promo-code', 'OrderController@checkPromoCode');

        Route::post('charge-price', 'OrderController@chargePrice');

        // Wishlist Routes
        Route::controller(WishlistController::class)->group(function () {
            Route::get('my-wishlist', 'index');
            Route::post('wishlist/add', 'add');
            Route::post('wishlist/remove', 'remove');
        });

        //Quiz Routes
        Route::controller(QuizController::class)->group(function () {
            Route::get('get-quiz-detail/{quize:slug}', 'getQuizDetail');
            Route::post('take-quiz', 'takeQuiz');
        });

        //Review Routes
        Route::controller(ReviewController::class)->group(function () {
            Route::get('my-reviews', 'myReviews');
            Route::post('review/store', 'store');
        });

        //Review Routes
        Route::controller(CourseApiController::class)->group(function () {
            Route::get('my-courses', 'myCourses');
            Route::get('my-course-detail/{course:slug}', 'courseDetail');

            //certificate
            Route::get('my-certificates', 'myCertificate');
        });

        Route::controller(ChapterController::class)->prefix('chapter')->group(function () {
            Route::get('detail/{chapter:slug}', 'chapterDetail');
            Route::post('store-watch-time/{chapter:slug}', 'storeWatchTime');
        });
    });

    Route::get('/property-dropdown', 'SiteController@getPropertyDropdown');
    Route::get('/site-settings', 'SiteController@getSite');
    // Route::get('/pages/{slug?}', 'PageController@index');
    Route::get('/faqs', 'SiteController@showFaq')->name('faqs');
    Route::get('/about-us', 'SiteController@getAboutUs')->name('about-us');
    Route::get('/reviews', 'SiteController@getReviews')->name('reviews');
    Route::get('/testimonial', 'SiteController@showTestimonial')->name('testimonial');
    Route::get('/blogs', 'SiteController@showBlog')->name('blogs');
    Route::get('/pages', 'SiteController@showPages')->name('pages');
    Route::get('/page/{slug}', 'SiteController@showSinglePage');
    Route::post('/contact-us', 'SiteController@contactUs')->name('contact-us');

    Route::get('/certificates/download', [CourseApiController::class, 'downloadCertificate'])
        ->name('certificates.download')
        ->middleware('signed');

    // get all course starts here
    Route::get('/get-all-course', [CourseApiController::class, 'getAllCourses']);
    Route::get('/get-single-course', [CourseApiController::class, 'getSingleCourse']);
});
