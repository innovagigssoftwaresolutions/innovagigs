<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Creators;
use App\Models\Lesson;
use App\Models\User;
use App\Services\CourseModeration;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FrenchLanguageSandboxCourseSeeder extends Seeder
{
    public const COURSE_SLUG = 'french-for-beginners-speak-read-and-understand-french';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('French sandbox course seeding is restricted to local or testing environments.');
        }

        if (Course::where('slug', self::COURSE_SLUG)->exists()) {
            $this->command?->info('French sandbox course already exists. Skipping without changing it.');
            return;
        }

        $creator = Creators::where('email', CreatorTestAccountSeeder::EMAIL)->first();
        $educator = User::where('email', CreatorTestAccountSeeder::EMAIL)->first();
        $admin = User::where('is_primary_admin', true)->where('role', 'admin')->first();

        if (! $creator || ! $educator || ! $educator->isCreator()) {
            throw new \RuntimeException('Run CreatorTestAccountSeeder before creating the French course.');
        }
        if (! $admin) {
            throw new \RuntimeException('A seeded primary administrator is required for normal course moderation.');
        }

        DB::transaction(function () use ($creator, $educator, $admin) {
            $careerId = DB::table('careers')->where('slug', 'languages')->value('id');
            if (! $careerId) {
                $careerId = DB::table('careers')->insertGetId([
                    'name' => 'Languages',
                    'slug' => 'languages',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $skillId = DB::table('skills')->where('slug', 'french')->value('id');
            if (! $skillId) {
                $skillId = DB::table('skills')->insertGetId([
                    'name' => 'French',
                    'slug' => 'french',
                    'career_id' => $careerId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $course = Course::create([
                'creator_id' => $creator->id,
                'career_id' => $careerId,
                'skill_id' => $skillId,
                'name' => 'French for Beginners: Speak, Read and Understand French',
                'slug' => self::COURSE_SLUG,
                'description' => 'A beginner-friendly French course covering greetings, pronunciation, basic vocabulary, everyday conversations, sentence construction and essential French grammar.',
                'price' => '5000.00',
                'price_ngn' => '5000.00',
                'price_usd' => '3.00',
                'version' => '1.0',
                'published' => false,
                'moderation_status' => Course::STATUS_DRAFT,
                'meta' => [
                    'level' => 'beginner',
                    'language' => 'French',
                    'short_description' => 'Build practical French skills from your first greeting to simple everyday conversations.',
                ],
            ]);

            $curriculum = [
                [
                    'title' => 'Getting Started with French',
                    'description' => 'Learn the sounds and first expressions used in everyday French.',
                    'lessons' => [
                        ['title' => 'French Greetings and Introductions', 'body' => '<p>Start with <em>bonjour</em> (hello), <em>bonsoir</em> (good evening), and <em>au revoir</em> (goodbye). To introduce yourself, say <em>Je m’appelle…</em> (“My name is…”) and ask <em>Comment vous appelez-vous&nbsp;?</em> (“What is your name?”).</p><p>Practice a short exchange aloud: <em>Bonjour&nbsp;! Je m’appelle Amira. Enchantée.</em> Pay attention to the accent marks and the final sounds, which are often softer than their spelling suggests.</p>'],
                        ['title' => 'Pronunciation and the French Alphabet', 'body' => '<p>French spelling and sound do not always match letter by letter. Many final consonants are silent, while letter combinations such as <em>ou</em>, <em>oi</em>, and <em>eau</em> have familiar patterns: <em>vous</em>, <em>moi</em>, and <em>beau</em>.</p><p>Read each word slowly, listen for its vowel, then repeat it at a natural pace. The goal is clear, steady pronunciation rather than copying a particular accent.</p>'],
                    ],
                ],
                [
                    'title' => 'Useful Words and Everyday Situations',
                    'description' => 'Build vocabulary for people, places, numbers, and polite requests.',
                    'lessons' => [
                        ['title' => 'Essential Vocabulary and Numbers', 'body' => '<p>Learn useful words for people and places: <em>un ami</em> (a friend), <em>une maison</em> (a house), <em>la rue</em> (the street), and <em>le travail</em> (work). French nouns have grammatical gender, so learn each noun together with its article.</p><p>Count from zero to ten: <em>zéro, un, deux, trois, quatre, cinq, six, sept, huit, neuf, dix</em>. Use the numbers to say your age, a price, or a time.</p>'],
                        ['title' => 'Polite Questions in a Café', 'body' => '<p>Use <em>s’il vous plaît</em> (please) and <em>merci</em> (thank you). A simple café order is: <em>Je voudrais un café, s’il vous plaît.</em> This means “I would like a coffee, please.”</p><p>Ask <em>Combien ça coûte&nbsp;?</em> (“How much does it cost?”) and respond to <em>Vous désirez autre chose&nbsp;?</em> (“Would you like anything else?”) with <em>Non merci, c’est tout.</em></p>'],
                    ],
                ],
                [
                    'title' => 'Build Simple French Sentences',
                    'description' => 'Use common verbs and sentence patterns to talk about yourself and your day.',
                    'lessons' => [
                        ['title' => 'Subject Pronouns and Être', 'body' => '<p>The subject pronouns are <em>je, tu, il, elle, nous, vous, ils</em> and <em>elles</em>. The verb <em>être</em> (to be) is irregular: <em>je suis</em>, <em>tu es</em>, <em>il/elle est</em>, <em>nous sommes</em>, <em>vous êtes</em>, <em>ils/elles sont</em>.</p><p>Make short sentences: <em>Je suis étudiant.</em> (“I am a student.”), <em>Elle est française.</em> (“She is French.”), and <em>Nous sommes ici.</em> (“We are here.”)</p>'],
                        ['title' => 'Present-Tense Verbs and Negation', 'body' => '<p>Many regular <em>-er</em> verbs use predictable endings. For <em>parler</em> (to speak), say <em>je parle</em>, <em>tu parles</em>, <em>il parle</em>, <em>nous parlons</em>, <em>vous parlez</em>, and <em>ils parlent</em>.</p><p>To make a basic negative sentence, place <em>ne</em> before the verb and <em>pas</em> after it: <em>Je ne parle pas anglais.</em> In relaxed speech, people often omit <em>ne</em>, but learn the complete form first.</p>'],
                    ],
                ],
                [
                    'title' => 'Put It Together',
                    'description' => 'Use what you have learned in practical conversations and a final review.',
                    'lessons' => [
                        ['title' => 'A Simple Conversation at a Market', 'body' => '<p>Combine greetings, numbers, and polite questions: <em>Bonjour, combien coûte cette pomme&nbsp;?</em> (“Hello, how much is this apple?”) The seller might answer <em>Elle coûte deux euros.</em> (“It costs two euros.”)</p><p>Close politely with <em>Je vais la prendre, merci.</em> (“I’ll take it, thank you.”) Substitute another item or number and repeat the conversation until it feels natural.</p>'],
                        ['title' => 'Review and Your Next Steps', 'body' => '<p>Review the course by introducing yourself, spelling a few familiar words aloud, ordering politely, and describing a simple daily activity. Keep a short vocabulary list with the article for each noun.</p><p>For continued practice, listen to short French conversations, repeat complete phrases, and write a few sentences about your day. Focus on regular practice and clear communication.</p>'],
                    ],
                ],
            ];

            foreach ($curriculum as $moduleIndex => $moduleData) {
                $module = $course->modules()->create([
                    'title' => $moduleData['title'],
                    'slug' => Str::slug($moduleData['title']).'-french',
                    'description' => $moduleData['description'],
                    'order' => $moduleIndex + 1,
                    'published' => true,
                ]);

                foreach ($moduleData['lessons'] as $lessonIndex => $lessonData) {
                    $lesson = $module->lessons()->create([
                        'title' => $lessonData['title'],
                        'slug' => Str::slug($lessonData['title']),
                        'content' => [],
                        'content_type' => 'text',
                        'order' => $lessonIndex + 1,
                        'published' => true,
                    ]);

                    $lesson->cells()->createMany([
                        [
                            'type' => 'heading',
                            'content' => ['text' => $lessonData['title'], 'level' => 1],
                            'sort_order' => 1,
                        ],
                        [
                            'type' => 'text',
                            'content' => ['html' => $lessonData['body']],
                            'sort_order' => 2,
                        ],
                        [
                            'type' => 'callout',
                            'content' => [
                                'text' => 'Practice tip: say each example aloud, then create one sentence of your own.',
                                'tone' => 'info',
                            ],
                            'sort_order' => 3,
                        ],
                    ]);
                }
            }

            $moderation = app(CourseModeration::class);
            $moderation->submit($course->fresh(), $educator);
            $moderation->approve($course->fresh(), $admin);
        });

        $this->command?->info('French sandbox course created, submitted, and approved through course moderation.');
    }
}
