<?php

namespace Database\Seeders;

use App\Models\Quiz;
use App\Models\User;
use App\Models\Answer;
use App\Models\Careers;
use App\Models\Skills;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\Enrollment;
use App\Models\Creators;
use Illuminate\Support\Str;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        // --------------------------
        // USERS
        // --------------------------
        $student = User::firstOrCreate(
            ['email' => 'perryweb17@gmail.com'],
            ['name' => 'John Doe', 'password' => bcrypt('password'), 'role' => 'user']
        );

        $creatorUser = User::firstOrCreate(
            ['email' => 'creator@example.com'],
            ['name' => 'Sarah Instructor', 'password' => bcrypt('password'), 'role' => 'creator']
        );

        $creator = Creators::firstOrCreate(
            ['user_id' => $creatorUser->id],
            [
                'phone' => '+1234567890',
                'bio' => 'Senior Web Developer with 8+ years experience',
                'balance' => 0,
                'avatar' => 'https://images.unsplash.com/photo-1522075469751-3a6694fb2f61',
                'meta' => json_encode([
                    'twitter' => 'https://twitter.com/sarahdev',
                    'linkedin' => 'https://linkedin.com/in/sarahdev'
                ])
            ]
        );

        // --------------------------
        // COURSE
        // --------------------------
        $career = Careers::firstOrCreate(
            ['slug' => 'software-development'],
            ['name' => 'Software Development']
        );

        $skill = Skills::firstOrCreate(
            ['slug' => 'web-development'],
            ['name' => 'Web Development', 'career_id' => $career->id]
        );

        $course = Course::create([
            'creator_id' => $creator->id,
            'career_id' => $career->id,
            'skill_id' => $skill->id,
            'name' => 'Full Stack Web Development with HTML, CSS & JavaScript',
            'slug' => 'fullstack-web-dev-v1',
            'description' => 'Build modern responsive websites using HTML, CSS and JavaScript from scratch.',
            'thumbnail' => 'https://images.unsplash.com/photo-1518779578993-ec3579fee39f',
            'price' => 59.99,
            'published' => true,
            'meta' => json_encode(['level' => 'beginner', 'language' => 'English'])
        ]);

        // --------------------------
        // MODULES & LESSONS
        // --------------------------
        $modulesData = [
            'HTML Fundamentals' => [
                [
                    'title' => 'HTML Basics - Lesson 1',
                    'content_type' => 'video',
                    'video_type' => 'youtube',
                    'video_source' => '<iframe width="560" height="315" src="https://www.youtube.com/embed/dD2EISBDjWM?si=CWySPUxKvEXSAfMy" title="YouTube video player" frameborder="0" allowfullscreen></iframe>',
                    'content' => json_encode([
                        ['type' => 'text', 'data' => ['text' => 'Learn the basic structure of an HTML document.']],
                        ['type' => 'code', 'data' => ['code' => "<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n<meta charset=\"UTF-8\">\n<title>My First Webpage</title>\n</head>\n<body>\n<h1>Welcome</h1>\n<p>HTML is essential for every website.</p>\n</body>\n</html>", 'language' => 'html']],
                        ['type' => 'note', 'data' => ['text' => 'Always start HTML files with <!DOCTYPE html>.']],
                        ['type' => 'list', 'data' => ['items' => ['<html> wraps all content', '<head> contains metadata', '<body> contains visible content']]]
                    ]),
                    'attachments' => json_encode([]),
                    'order' => 1,
                    'duration_seconds' => 300
                ],
                [
                    'title' => 'HTML Basics - Lesson 2',
                    'content_type' => 'video',
                    'video_type' => 'file',
                    'video_source' => 'https://13b5d575-aa79-456a-a097-93b7e1acfb63.mdnplay.dev/shared-assets/videos/flower.webm',
                    'content' => json_encode([
                        ['type' => 'text', 'data' => ['text' => 'HTML semantic elements and responsive design.']],
                        ['type' => 'code', 'data' => ['code' => "<section class=\"hero-container\">\n<h1>Welcome</h1>\n<p>Future of Web</p>\n</section>", 'language' => 'html']]
                    ]),
                    'attachments' => json_encode([]),
                    'order' => 2,
                    'duration_seconds' => 400
                ]
            ],
            'CSS Fundamentals' => [
                [
                    'title' => 'CSS Styling - Lesson 1',
                    'content_type' => 'file',
                    'video_type' => null,
                    'video_source' => null,
                    'content' => json_encode([
                        ['type' => 'text', 'data' => ['text' => 'CSS controls layout, colors, typography, and animations.']],
                        ['type' => 'code', 'data' => ['code' => "body { background: #f5f5f5; }", 'language' => 'css']]
                    ]),
                    'attachments' => json_encode([]),
                    'order' => 1,
                    'duration_seconds' => 300
                ],
                [
                    'title' => 'CSS Styling - Lesson 2',
                    'content_type' => 'text',
                    'video_type' => null,
                    'video_source' => null,
                    'content' => json_encode([['type' => 'text', 'data' => ['text' => 'Flexbox and Grid layout basics']]]),
                    'attachments' => json_encode([]),
                    'order' => 2,
                    'duration_seconds' => 400
                ]
            ],
            'JavaScript Basics' => [
                [
                    'title' => 'JavaScript Fundamentals - Lesson 1',
                    'content_type' => 'text',
                    'video_type' => null,
                    'video_source' => null,
                    'content' => json_encode([['type' => 'text', 'data' => ['text' => 'Learn JS variables, types and basic operations.']]]),
                    'attachments' => json_encode([]),
                    'order' => 1,
                    'duration_seconds' => 300
                ],
                [
                    'title' => 'JavaScript Fundamentals - Lesson 2',
                    'content_type' => 'text',
                    'video_type' => null,
                    'video_source' => null,
                    'content' => json_encode([['type' => 'text', 'data' => ['text' => 'Functions, loops and conditions in JS.']]]),
                    'attachments' => json_encode([]),
                    'order' => 2,
                    'duration_seconds' => 400
                ],
                [
                    'title' => 'Laravel Routing Basics',
                    'content_type' => 'text',
                    'video_type' => null,
                    'video_source' => null,
                    'content' => json_encode([
                        ['type' => 'text', 'data' => ['text' => 'Laravel routing maps URLs to logic easily.']],
                        ['type' => 'code', 'data' => ['code' => "Route::get('/', fn() => view('welcome'));", 'language' => 'php']]
                    ]),
                    'attachments' => json_encode([]),
                    'order' => 3,
                    'duration_seconds' => 300
                ]
            ]
        ];

        // Create modules and lessons
        foreach ($modulesData as $moduleTitle => $lessons) {
            $module = Module::create([
                'course_id' => $course->id,
                'title' => $moduleTitle,
                'slug' => Str::slug($moduleTitle),
                'description' => "Learn $moduleTitle",
                'order' => 1,
                'published' => true
            ]);

            foreach ($lessons as $lessonData) {
                $lesson = Lesson::create(array_merge($lessonData, [
                    'module_id' => $module->id,
                    'slug' => Str::slug($lessonData['title']),
                    'published' => true,
                    'created_at' => now(),
                    'updated_at' => now()
                ]));

                // Quiz for each lesson
                $quiz = Quiz::create([
                    'lesson_id' => $lesson->id,
                    'title' => $lesson->title . ' Quiz',
                    'passing_score' => 70,
                    'time_limit_seconds' => 600,
                    'attempts_allowed' => 3
                ]);

                $questions = [
                    ['q' => 'What does HTML stand for?', 'answers' => [['Hyper Text Markup Language', true], ['High Text Machine Language', false]]],
                    ['q' => 'Which tag is used for a paragraph?', 'answers' => [['<p>', true], ['<div>', false]]],
                    ['q' => 'Which symbol is used for variables in JavaScript?', 'answers' => [['let', true], ['var', false]]]
                ];

                foreach ($questions as $qIndex => $qData) {
                    $question = Question::create([
                        'quiz_id' => $quiz->id,
                        'text' => $qData['q'],
                        'points' => 1,
                        'order' => $qIndex + 1
                    ]);

                    foreach ($qData['answers'] as $aIndex => $ans) {
                        Answer::create([
                            'question_id' => $question->id,
                            'text' => $ans[0],
                            'is_correct' => $ans[1],
                            'order' => $aIndex + 1
                        ]);
                    }
                }
            }
        }

        // Enroll student
        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'price_paid' => $course->price,
            'purchased_at' => now(),
            'active' => true,
            'certificate_issued' => false
        ]);
    }
}
