<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Course;
use App\Models\User;
use App\Models\UserChapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChapterWatchAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_completed_chapter_can_be_rewatched_without_being_blocked(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Ali',
            'last_name' => 'Khan',
            'email' => 'ali@example.com',
            'password' => bcrypt('password'),
        ]);

        $course = Course::create([
            'title' => 'Safety Course',
            'slug' => 'safety-course',
            'short_des' => 'Course short description',
            'course_img' => 'course.jpg',
            'description' => 'Course description',
            'price' => 100,
            'status' => 'published',
        ]);

        $chapter = Chapter::create([
            'course_id' => $course->id,
            'title' => 'Intro Chapter',
            'slug' => 'intro-chapter',
            'video' => 'https://example.com/video.mp4',
            'description' => 'Demo chapter',
            'video_length' => 300,
            'status' => 'published',
        ]);

        UserChapter::create([
            'user_id' => $user->id,
            'chapter_id' => $chapter->id,
            'watch_time' => 300,
            'completed' => true,
        ]);

        $this->actingAs($user);

        $response = $this->postJson('/api/v1/chapter/store-watch-time/' . $chapter->slug, [
            'watch_time' => 180,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('user_chapters', [
            'user_id' => $user->id,
            'chapter_id' => $chapter->id,
            'watch_time' => 180,
        ]);
    }
}
