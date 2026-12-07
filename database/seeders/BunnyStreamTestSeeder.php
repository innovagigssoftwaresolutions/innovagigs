<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Course;
use App\Models\Creators;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Explicit local-only scenario for testing the educator -> learner flow.
 *
 * Run with: php artisan db:seed --class=BunnyStreamTestSeeder
 * It is never called by DatabaseSeeder and does not change existing accounts.
 */
class BunnyStreamTestSeeder extends Seeder
{
    public const COURSE_SLUG = 'everyday-french-confident-conversations';
    public const CREATOR_EMAIL = CreatorTestAccountSeeder::EMAIL;
    public const CREATOR_PASSWORD = CreatorTestAccountSeeder::PASSWORD;
    public const STUDENT_EMAIL = 'student.test@innovagigs.test';
    public const STUDENT_PASSWORD = 'CresciasLocalTest!2026';
    public const TEST_ADMIN_EMAIL = 'admin.test@innovagigs.test';
    public const TEST_ADMIN_PASSWORD = 'CresciasLocalAdmin!2026';

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new \RuntimeException('BunnyStreamTestSeeder is restricted to APP_ENV=local.');
        }

        $this->call(CreatorTestAccountSeeder::class);
        $creator = User::where('email', self::CREATOR_EMAIL)->firstOrFail();
        $creatorProfile = Creators::where('email', self::CREATOR_EMAIL)->firstOrFail();
        $student = $this->ensureTestUser(self::STUDENT_EMAIL, 'Test Student', 'user', self::STUDENT_PASSWORD);

        // Prefer the existing administrator. Only make a separate local test
        // admin when the configured local database has none.
        $admin = User::where('role', 'admin')->first();
        if (! $admin) {
            $admin = $this->ensureTestUser(self::TEST_ADMIN_EMAIL, 'Local Test Admin', 'admin', self::TEST_ADMIN_PASSWORD);
        }

        $existing = Course::where('slug', self::COURSE_SLUG)->first();
        if ($existing) {
            if ((int) $existing->creator_id !== (int) $creatorProfile->id || $existing->published) {
                throw new \RuntimeException('A course with the test slug already exists but is not the expected private course. No course was changed.');
            }

            Enrollment::firstOrCreate(
                ['user_id' => $student->id, 'course_id' => $existing->id],
                ['price_paid' => 0, 'purchased_at' => now(), 'active' => true]
            );

            $this->command?->info('The private French test course already exists; existing course content was left unchanged.');
            $this->reportAccounts($admin);

            return;
        }

        $resourcePath = 'lesson-cells/crescias-french-test/phrase-sheet.txt';
        Storage::disk('public')->makeDirectory('lesson-cells/crescias-french-test');
        if (! Storage::disk('public')->exists($resourcePath)) {
            Storage::disk('public')->put($resourcePath, implode(PHP_EOL, [
                'FRENCH CAFE PHRASE SHEET',
                '',
                'Bonjour ! — Hello!',
                'Je voudrais un café, s’il vous plaît. — I would like a coffee, please.',
                'L’addition, s’il vous plaît. — The bill, please.',
                'Merci beaucoup. — Thank you very much.',
            ]));
        }

        DB::transaction(function () use ($creatorProfile, $student, $resourcePath): void {
            $course = Course::create([
                'creator_id' => $creatorProfile->id,
                'name' => 'Everyday French: Confident Conversations for Travel',
                'slug' => self::COURSE_SLUG,
                'description' => 'Build confidence with useful French greetings, introductions, and café conversations. Short explanations and practice help you use each phrase naturally.',
                'price' => 0,
                'published' => false,
                'meta' => [
                    'level' => 'beginner',
                    'short_description' => 'Practical French for your first conversations.',
                    'development_only' => true,
                ],
            ]);

            $firstConversations = Module::create([
                'course_id' => $course->id,
                'title' => 'First conversations',
                'slug' => 'french-test-first-conversations',
                'description' => 'Learn to greet people and introduce yourself politely.',
                'order' => 1,
                'published' => true,
            ]);

            $atTheCafe = Module::create([
                'course_id' => $course->id,
                'title' => 'At the café',
                'slug' => 'french-test-at-the-cafe',
                'description' => 'Use simple phrases to order and ask for the bill.',
                'order' => 2,
                'published' => true,
            ]);

            $greetings = $this->makeLesson($firstConversations, 'Greetings and introductions', 'french-test-greetings', 1);
            $politePhrases = $this->makeLesson($firstConversations, 'Polite phrases for everyday use', 'french-test-polite-phrases', 2);
            $ordering = $this->makeLesson($atTheCafe, 'Ordering at a café', 'french-test-ordering-cafe', 1);
            $review = $this->makeLesson($atTheCafe, 'Review: your first French conversation', 'french-test-review', 2);

            $greetings->cells()->createMany([
                [
                    'type' => 'heading',
                    'content' => ['text' => 'Start with a friendly hello', 'level' => 1],
                    'sort_order' => 1,
                ],
                [
                    'type' => 'video',
                    'content' => [
                        'provider' => 'bunny_stream',
                        'video_id' => null,
                        'library_id' => null,
                        'title' => 'Greetings in French: listen and repeat',
                        'description' => 'A short pronunciation demonstration for bonjour, salut, and au revoir.',
                        'status' => 'not_uploaded',
                        'encode_progress' => 0,
                    ],
                    'sort_order' => 2,
                ],
                [
                    'type' => 'text',
                    'content' => ['html' => '<p><strong>Bonjour</strong> is a polite greeting you can use during the day. <strong>Salut</strong> is more casual and is best for people you know.</p><p>Say each phrase aloud. In French, the final consonant in <em>salut</em> is usually not pronounced.</p>'],
                    'sort_order' => 3,
                ],
            ]);

            $politePhrases->cells()->createMany([
                [
                    'type' => 'text',
                    'content' => ['html' => '<h2>A few useful expressions</h2><ul><li><strong>Comment vous appelez-vous ?</strong> — What is your name? (formal)</li><li><strong>Je m’appelle…</strong> — My name is…</li><li><strong>Enchanté(e).</strong> — Nice to meet you.</li></ul><p>Use <em>vous</em> when speaking politely to someone you do not know well.</p>'],
                    'sort_order' => 1,
                ],
                [
                    'type' => 'link',
                    'content' => [
                        'title' => 'French pronunciation guide',
                        'url' => 'https://www.lawlessfrench.com/pronunciation/',
                        'description' => 'Optional reference for practising French sounds and pronunciation.',
                    ],
                    'sort_order' => 2,
                ],
            ]);

            $ordering->cells()->createMany([
                [
                    'type' => 'text',
                    'content' => ['html' => '<p>At a café, begin with <strong>Bonjour</strong>, then say what you would like. <strong>Je voudrais…</strong> means “I would like…” and <strong>s’il vous plaît</strong> means “please.”</p><p>For example: <em>Je voudrais un café, s’il vous plaît.</em></p>'],
                    'sort_order' => 1,
                ],
                [
                    'type' => 'file',
                    'content' => [
                        'path' => $resourcePath,
                        'url' => Storage::disk('public')->url($resourcePath),
                        'name' => 'French cafe phrase sheet.txt',
                        'display_name' => 'French café phrase sheet',
                        'original_name' => 'phrase-sheet.txt',
                        'size' => Storage::disk('public')->size($resourcePath),
                        'caption' => 'A one-page text reference to keep nearby while practising.',
                    ],
                    'sort_order' => 2,
                ],
            ]);

            $reviewQuiz = Quiz::create([
                'lesson_id' => $review->id,
                'title' => 'Everyday French review',
                'passing_score' => 70,
                'meta' => ['description' => 'Check a few useful phrases from this course.'],
            ]);
            $review->quizzes()->attach($reviewQuiz->id);

            $questions = [
                ['Which greeting is polite during the day?', ['Bonjour', 'Salut', 'Merci'], 0],
                ['How do you say “I would like…”?', ['Je m’appelle…', 'Je voudrais…', 'Au revoir'], 1],
                ['What does “s’il vous plaît” mean?', ['Please', 'Goodbye', 'My name is…'], 0],
            ];

            foreach ($questions as $questionIndex => [$text, $options, $correctIndex]) {
                $question = Question::create([
                    'quiz_id' => $reviewQuiz->id,
                    'text' => $text,
                    'points' => 1,
                    'order' => $questionIndex + 1,
                ]);

                foreach ($options as $answerIndex => $option) {
                    Answer::create([
                        'question_id' => $question->id,
                        'text' => $option,
                        'is_correct' => $answerIndex === $correctIndex,
                        'order' => $answerIndex + 1,
                    ]);
                }
            }

            $review->cells()->create([
                'type' => 'quiz',
                'content' => ['quiz_id' => $reviewQuiz->id, 'title' => $reviewQuiz->title],
                'sort_order' => 1,
            ]);
            $review->cells()->create([
                'type' => 'text',
                'content' => ['html' => '<p>When you are ready, try using these phrases in a short conversation of your own.</p>'],
                'sort_order' => 2,
            ]);

            // This local enrollment allows the test learner to open the
            // unpublished course by its lesson URLs without listing it publicly.
            Enrollment::firstOrCreate(
                ['user_id' => $student->id, 'course_id' => $course->id],
                ['price_paid' => 0, 'purchased_at' => now(), 'active' => true]
            );
        });

        $this->command?->info('Private test course created: ' . self::COURSE_SLUG);
        $this->command?->info('The first lesson contains a Bunny Stream upload placeholder. Add Bunny credentials, then edit that video block.');
        $this->reportAccounts($admin);
    }

    private function ensureTestUser(string $email, string $name, string $role, string $password): User
    {
        $user = User::where('email', $email)->first();
        if ($user) {
            if ($user->role !== $role) {
                throw new \RuntimeException("Reserved local test email {$email} already belongs to a different role. No account was changed.");
            }

            return $user;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
            'email_verified_at' => now(),
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    private function makeLesson(Module $module, string $title, string $slug, int $order): Lesson
    {
        return Lesson::create([
            'module_id' => $module->id,
            'title' => $title,
            'slug' => $slug,
            'content' => [],
            'content_type' => 'text',
            'order' => $order,
            'published' => true,
        ]);
    }

    private function reportAccounts(User $admin): void
    {
        $this->command?->info('Local test admin account: ' . $admin->email . ' (existing credentials were not changed).');
        $this->command?->info('Local test creator: ' . self::CREATOR_EMAIL);
        $this->command?->info('Local test student: ' . self::STUDENT_EMAIL);
    }
}
