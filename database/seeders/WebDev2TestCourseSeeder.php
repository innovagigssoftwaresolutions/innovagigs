<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCell;
use App\Models\Module;
use App\Models\Question;
use App\Models\Quiz;
use App\Support\VideoUrl;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WebDev2TestCourseSeeder extends Seeder
{
    public const COURSE_SLUG = 'web-development-2-html-css-javascript';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('WebDev2TestCourseSeeder is restricted to local or testing environments.');
        }

        if (Course::where('slug', self::COURSE_SLUG)->exists()) {
            $this->command->info('Web Development 2 test course already exists. Skipping.');
            return;
        }

        DB::transaction(function () {
            // Never attach demo content to an arbitrary account.
            $creatorId = \App\Models\Creators::where('email', CreatorTestAccountSeeder::EMAIL)->value('id');
            if (! $creatorId) {
                throw new \RuntimeException('Run CreatorTestAccountSeeder before creating demo course content.');
            }

            $course = Course::create([
                'creator_id' => $creatorId,
                'name' => 'Web Development 2 — HTML, CSS & JavaScript',
                'slug' => self::COURSE_SLUG,
                'description' => 'A hands-on continuation course covering HTML structure, CSS styling and JavaScript interactivity with bite-sized lessons.',
                'thumbnail' => 'https://images.unsplash.com/photo-1547658719-da2b51169166',
                'price' => 0,
                'version' => '1.0',
                'published' => false,
                'meta' => ['level' => 'beginner', 'language' => 'English'],
            ]);

            $this->seedFiles();

            $html = $this->makeModule($course->id, 'HTML', 'wd2-html', 'Structure every web page with semantic HTML.', 1);
            $css = $this->makeModule($course->id, 'CSS', 'wd2-css', 'Style pages with modern CSS.', 2);
            $js = $this->makeModule($course->id, 'JavaScript', 'wd2-javascript', 'Make pages interactive with JavaScript.', 3);

            $this->introToHtml($html->id);
            $this->htmlElementsForms($html->id);
            $this->introToCss($css->id);
            $this->cssSelectorsLayout($css->id);
            $this->introToJs($js->id);
            $this->jsVariablesFunctions($js->id);

            // Enroll the demo creator as the sample learner (demo only —
            // production enrollments are created exclusively by payment).
            $demoUserId = \App\Models\User::where('email', CreatorTestAccountSeeder::EMAIL)->value('id');
            if (! $demoUserId) {
                throw new \RuntimeException('The demo learner account is missing.');
            }

            Enrollment::firstOrCreate(
                ['user_id' => $demoUserId, 'course_id' => $course->id],
                ['price_paid' => 0, 'purchased_at' => now(), 'active' => true]
            );

            $this->command->info('Web Development 2 test course created (demo data).');
        });
    }

    // ---------- infrastructure ----------

    protected function makeModule(int $courseId, string $title, string $slug, string $description, int $order): Module
    {
        return Module::create([
            'course_id' => $courseId,
            'title' => $title,
            'slug' => $slug,
            'description' => $description,
            'order' => $order,
            'published' => true,
        ]);
    }

    protected function makeLesson(int $moduleId, string $title, string $slug, int $order): Lesson
    {
        return Lesson::create([
            'module_id' => $moduleId,
            'title' => $title,
            'slug' => $slug,
            'content' => [],
            'content_type' => 'text',
            'order' => $order,
            'published' => true,
        ]);
    }

    protected function addCell(Lesson $lesson, string $type, array $content, int $order): LessonCell
    {
        return $lesson->cells()->create([
            'type' => $type,
            'content' => $content,
            'sort_order' => $order,
        ]);
    }

    protected function videoCell(string $url, string $caption = ''): array
    {
        $parsed = VideoUrl::parse($url);

        if ($parsed['source'] === VideoUrl::SOURCE_UNKNOWN) {
            throw new \RuntimeException("Unsupported video URL in seeder: {$url}");
        }

        return [
            'source' => $parsed['source'],
            'url' => $url,
            'embed_url' => $parsed['embed_url'],
            'video_id' => $parsed['video_id'],
            'caption' => $caption,
        ];
    }

    protected function makeQuiz(Lesson $lesson, string $title, array $questions): Quiz
    {
        $quiz = Quiz::create([
            'lesson_id' => $lesson->id,
            'title' => $title,
            'passing_score' => 70,
            'time_limit_seconds' => 600,
            'attempts_allowed' => 3,
        ]);
        $lesson->quizzes()->attach($quiz->id);

        foreach ($questions as $qi => $q) {
            $question = Question::create([
                'quiz_id' => $quiz->id,
                'text' => $q[0],
                'points' => 1,
                'order' => $qi + 1,
            ]);

            foreach ($q[1] as $ai => [$text, $correct]) {
                Answer::create([
                    'question_id' => $question->id,
                    'text' => $text,
                    'is_correct' => $correct,
                    'order' => $ai + 1,
                ]);
            }
        }

        return $quiz;
    }

    protected function quizCell(Quiz $quiz): array
    {
        return ['quiz_id' => $quiz->id, 'title' => $quiz->title];
    }

    // ---------- seed files (image + starter zips) ----------

    protected function seedFiles(): void
    {
        Storage::disk('public')->makeDirectory('lesson-cells');

        Storage::disk('public')->put('lesson-cells/html-structure.svg', $this->htmlDiagramSvg());
        Storage::disk('public')->put('lesson-cells/html-starter.zip', '');
        $this->buildZip('lesson-cells/html-starter.zip', [
            'index.html' => "<!DOCTYPE html>\n<html>\n<head>\n    <title>My First Page</title>\n</head>\n<body>\n    <h1>Hello World</h1>\n    <p>Edit me and reload the browser.</p>\n</body>\n</html>\n",
        ]);
        $this->buildZip('lesson-cells/css-starter.zip', [
            'index.html' => "<!DOCTYPE html>\n<html>\n<head>\n    <title>CSS Practice</title>\n    <link rel=\"stylesheet\" href=\"styles.css\">\n</head>\n<body>\n    <h1>Style me with CSS</h1>\n    <p class=\"highlight\">Change my look in styles.css.</p>\n</body>\n</html>\n",
            'styles.css' => "body {\n    font-family: sans-serif;\n}\n\nh1 {\n    text-align: center;\n}\n\n.highlight {\n    color: #2563eb;\n}\n",
        ]);
    }

    protected function buildZip(string $path, array $files): void
    {
        $full = Storage::disk('public')->path($path);
        $zip = new \ZipArchive();
        $zip->open($full, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        foreach ($files as $name => $contents) {
            $zip->addFromString($name, $contents);
        }
        $zip->close();
    }

    protected function fileCell(string $path, string $caption): array
    {
        return [
            'path' => $path,
            'url' => Storage::disk('public')->url($path),
            'name' => basename($path),
            'size' => Storage::disk('public')->size($path),
            'caption' => $caption,
        ];
    }

    protected function imageCell(string $path, string $caption, string $alt): array
    {
        return [
            'path' => $path,
            'url' => Storage::disk('public')->url($path),
            'caption' => $caption,
            'alt' => $alt,
        ];
    }

    protected function htmlDiagramSvg(): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="320" viewBox="0 0 800 320">'
            . '<rect width="800" height="320" fill="#f8fafc"/>'
            . '<rect x="40" y="30" width="720" height="260" rx="12" fill="#ffffff" stroke="#2563eb" stroke-width="2"/>'
            . '<text x="400" y="60" text-anchor="middle" font-family="sans-serif" font-size="20" font-weight="bold" fill="#2563eb">&lt;html&gt;</text>'
            . '<rect x="80" y="85" width="300" height="90" rx="8" fill="#dbeafe"/>'
            . '<text x="230" y="120" text-anchor="middle" font-family="sans-serif" font-size="16" font-weight="bold">&lt;head&gt;</text>'
            . '<text x="230" y="145" text-anchor="middle" font-family="sans-serif" font-size="13">title · meta</text>'
            . '<rect x="420" y="85" width="300" height="170" rx="8" fill="#dcfce7"/>'
            . '<text x="570" y="120" text-anchor="middle" font-family="sans-serif" font-size="16" font-weight="bold">&lt;body&gt;</text>'
            . '<text x="570" y="145" text-anchor="middle" font-family="sans-serif" font-size="13">h1 · p · img · a</text>'
            . '<text x="570" y="165" text-anchor="middle" font-family="sans-serif" font-size="13">visible content</text>'
            . '<rect x="80" y="195" width="300" height="60" rx="8" fill="#fef3c7"/>'
            . '<text x="230" y="230" text-anchor="middle" font-family="sans-serif" font-size="13">metadata (not visible)</text>'
            . '</svg>';
    }

    // ---------- lessons ----------

    protected function introToHtml(int $moduleId): void
    {
        $lesson = $this->makeLesson($moduleId, 'Introduction to HTML', 'wd2-intro-to-html', 1);

        $this->addCell($lesson, 'heading', ['text' => 'Introduction to HTML', 'level' => 1], 1);
        $this->addCell($lesson, 'text', ['html' => '<p>HTML is the standard markup language used to structure every page on the web. It describes headings, paragraphs, images and links — the skeleton that CSS and JavaScript later build on.</p>'], 2);
        $this->addCell($lesson, 'image', $this->imageCell('lesson-cells/html-structure.svg', 'Every page follows this skeleton: head for metadata, body for content.', 'Diagram of an HTML document skeleton'), 3);
        $this->addCell($lesson, 'text', ['html' => '<p>An HTML document is made of <strong>elements</strong>. Most elements have an opening tag, some content, and a closing tag — for example <code>&lt;h1&gt;Hello&lt;/h1&gt;</code>. Before writing code, study the diagram above.</p>'], 4);
        $this->addCell($lesson, 'video', $this->videoCell('https://www.youtube.com/watch?v=UB1O30fR-EE', 'Watch this crash course introduction before continuing.'), 5);
        $this->addCell($lesson, 'text', ['html' => '<p>The video walks through tags, headings and paragraphs. Now let us write the smallest valid page ourselves.</p>'], 6);
        $this->addCell($lesson, 'code', ['language' => 'html', 'title' => 'Your first page', 'code' => "<!DOCTYPE html>\n<html>\n<head>\n    <title>My First Page</title>\n</head>\n<body>\n    <h1>Hello World</h1>\n</body>\n</html>"], 7);
        $this->addCell($lesson, 'text', ['html' => '<p>The <code>&lt;!DOCTYPE html&gt;</code> line tells the browser this is a modern HTML5 document. The <code>&lt;h1&gt;</code> element renders the big heading you see on the page.</p>'], 8);
        $this->addCell($lesson, 'file', $this->fileCell('lesson-cells/html-starter.zip', 'Download the starter project and open index.html in your browser.'), 9);
        $quiz = $this->makeQuiz($lesson, 'HTML Basics Quiz', [
            ['What does HTML stand for?', [['Hyper Text Markup Language', true], ['High Tech Modern Language', false], ['Home Tool Markup Language', false]]],
            ['Which element renders the largest heading?', [['<h1>', true], ['<h6>', false], ['<head>', false]]],
            ['Where does visible page content go?', [['Inside <body>', true], ['Inside <head>', false], ['After </html>', false]]],
        ]);
        $this->addCell($lesson, 'quiz', $this->quizCell($quiz), 10);
        $this->addCell($lesson, 'text', ['html' => '<p><strong>Summary:</strong> HTML gives pages structure through elements. Next up: links, images and forms.</p>'], 11);
    }

    protected function htmlElementsForms(int $moduleId): void
    {
        $lesson = $this->makeLesson($moduleId, 'HTML Elements and Forms', 'wd2-html-elements-forms', 2);

        // Deliberately different order: heading → video → text → code → callout → text → quiz
        $this->addCell($lesson, 'heading', ['text' => 'Elements, Links and Forms', 'level' => 1], 1);
        $this->addCell($lesson, 'video', $this->videoCell('https://youtu.be/UB1O30fR-EE', 'A quick refresher on tags and attributes.'), 2);
        $this->addCell($lesson, 'text', ['html' => '<p>Links (<code>&lt;a&gt;</code>), images (<code>&lt;img&gt;</code>) and form controls (<code>&lt;input&gt;</code>) all work through <strong>attributes</strong> — extra information inside the opening tag.</p>'], 3);
        $this->addCell($lesson, 'code', ['language' => 'html', 'title' => 'A simple form', 'code' => "<form>\n    <label>Name</label>\n    <input type=\"text\" name=\"name\">\n    <button type=\"submit\">Send</button>\n</form>"], 4);
        $this->addCell($lesson, 'callout', ['text' => 'Inputs without a label are bad practice — screen readers need the label to describe each field.', 'tone' => 'warn'], 5);
        $this->addCell($lesson, 'text', ['html' => '<p>Practice: extend the form above with an <code>email</code> input and a <code>textarea</code> for messages.</p>'], 6);
        $quiz = $this->makeQuiz($lesson, 'Elements Quiz', [
            ['Which attribute sets an image source?', [['src', true], ['href', false], ['alt', false]]],
            ['Which input type collects email addresses?', [['email', true], ['text', false], ['number', false]]],
            ['What does the alt attribute do?', [['Describes the image if it cannot load', true], ['Links the image', false], ['Resizes the image', false]]],
        ]);
        $this->addCell($lesson, 'quiz', $this->quizCell($quiz), 7);
    }

    protected function introToCss(int $moduleId): void
    {
        $lesson = $this->makeLesson($moduleId, 'Introduction to CSS', 'wd2-intro-to-css', 1);

        // Starts with text (no heading) — order is the teacher's choice.
        $this->addCell($lesson, 'text', ['html' => '<p>CSS controls how HTML <em>looks</em>: colours, spacing, typography and layout. You write rules made of a <strong>selector</strong> plus declarations.</p>'], 1);
        $this->addCell($lesson, 'code', ['language' => 'css', 'title' => 'First rule', 'code' => "body {\n    font-family: sans-serif;\n}\n\nh1 {\n    text-align: center;\n}"], 2);
        $this->addCell($lesson, 'text', ['html' => '<p>The selector (<code>h1</code>) picks elements; each <code>property: value;</code> pair styles them. One rule can target many elements at once.</p>'], 3);
        $this->addCell($lesson, 'video', $this->videoCell('https://www.youtube.com/watch?v=yfoY53QXEnI', 'See selectors, colours and the box model in action.'), 4);
        $this->addCell($lesson, 'text', ['html' => '<p>Link your stylesheet with <code>&lt;link rel="stylesheet" href="styles.css"&gt;</code> and try the starter files below.</p>'], 5);
        $this->addCell($lesson, 'file', $this->fileCell('lesson-cells/css-starter.zip', 'Download the CSS practice files.'), 6);
        $quiz = $this->makeQuiz($lesson, 'CSS Basics Quiz', [
            ['What does CSS stand for?', [['Cascading Style Sheets', true], ['Computer Styled Sections', false], ['Creative Style Syntax', false]]],
            ['Which selector targets all paragraphs?', [['p', true], ['.p', false], ['#p', false]]],
            ['How do you link an external stylesheet?', [['<link rel="stylesheet">', true], ['<style src="">', false], ['<css>', false]]],
        ]);
        $this->addCell($lesson, 'quiz', $this->quizCell($quiz), 7);
    }

    protected function cssSelectorsLayout(int $moduleId): void
    {
        $lesson = $this->makeLesson($moduleId, 'Selectors and Layout', 'wd2-css-selectors-layout', 2);

        $this->addCell($lesson, 'heading', ['text' => 'Targeting Elements', 'level' => 2], 1);
        $this->addCell($lesson, 'text', ['html' => '<p>Classes (<code>.name</code>) style groups of elements; IDs (<code>#name</code>) target one unique element.</p>'], 2);
        $this->addCell($lesson, 'code', ['language' => 'css', 'title' => 'Class vs ID', 'code' => ".highlight {\n    color: #2563eb;\n}\n\n#main-title {\n    font-size: 2rem;\n}"], 3);
        $this->addCell($lesson, 'code', ['language' => 'css', 'title' => 'Flexbox row', 'code' => ".row {\n    display: flex;\n    gap: 16px;\n}"], 4);
        $this->addCell($lesson, 'text', ['html' => '<p>Flexbox turns a container into a flexible row or column — the modern way to build layouts without floats.</p>'], 5);
        $quiz = $this->makeQuiz($lesson, 'Selectors Quiz', [
            ['Which selector targets a class?', [['.highlight', true], ['#highlight', false], ['highlight', false]]],
            ['Which display value enables flexbox?', [['flex', true], ['block', false], ['float', false]]],
        ]);
        $this->addCell($lesson, 'quiz', $this->quizCell($quiz), 6);
    }

    protected function introToJs(int $moduleId): void
    {
        $lesson = $this->makeLesson($moduleId, 'Introduction to JavaScript', 'wd2-intro-to-javascript', 1);

        // Starts with video — again a different shape.
        $this->addCell($lesson, 'video', $this->videoCell('https://www.youtube.com/watch?v=hdI2bqOjy3c', 'Start here: what JavaScript is and where it runs.'), 1);
        $this->addCell($lesson, 'text', ['html' => '<p>JavaScript makes pages <strong>interactive</strong>: reacting to clicks, validating forms and updating content without reloading.</p>'], 2);
        $this->addCell($lesson, 'code', ['language' => 'javascript', 'title' => 'Hello, console', 'code' => "const message = \"Hello World\";\n\nconsole.log(message);"], 3);
        $this->addCell($lesson, 'text', ['html' => '<p><code>const</code> declares a value that will not be reassigned. Open your browser console (F12) and run the snippet above.</p>'], 4);
        $quiz = $this->makeQuiz($lesson, 'JavaScript Basics Quiz', [
            ['Where can JavaScript run?', [['In the browser and on servers', true], ['Only in the browser', false], ['Only in databases', false]]],
            ['What does console.log do?', [['Prints to the developer console', true], ['Shows a popup', false], ['Writes to a file', false]]],
        ]);
        $this->addCell($lesson, 'quiz', $this->quizCell($quiz), 5);
        $this->addCell($lesson, 'text', ['html' => '<p><strong>Summary:</strong> JavaScript adds behaviour to structure (HTML) and style (CSS). Next: variables and functions.</p>'], 6);
    }

    protected function jsVariablesFunctions(int $moduleId): void
    {
        $lesson = $this->makeLesson($moduleId, 'Variables and Functions', 'wd2-js-variables-functions', 2);

        $this->addCell($lesson, 'text', ['html' => '<p>Variables store data; functions package reusable behaviour. These two ideas carry you through the whole language.</p>'], 1);
        $this->addCell($lesson, 'code', ['language' => 'javascript', 'title' => 'let vs const', 'code' => "let score = 0;\nscore = score + 10;\n\nconst siteName = \"InnoGigs\";"], 2);
        $this->addCell($lesson, 'text', ['html' => '<p>Use <code>const</code> by default and <code>let</code> only when the value must change. Now wrap logic in a function:</p>'], 3);
        $this->addCell($lesson, 'code', ['language' => 'javascript', 'title' => 'A function', 'code' => "function greet(name) {\n    return \"Hello, \" + name;\n}\n\nconsole.log(greet(\"Perry\"));"], 4);
        $quiz = $this->makeQuiz($lesson, 'Variables Quiz', [
            ['Which keyword declares a reassignable variable?', [['let', true], ['const', false], ['static', false]]],
            ['What does a function return?', [['The value after return', true], ['Its parameter list', false], ['Nothing ever', false]]],
        ]);
        $this->addCell($lesson, 'quiz', $this->quizCell($quiz), 5);
    }
}
