<?php

namespace App\Livewire\Creator;

use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Reusable, skippable walkthrough for educators. Progress is kept in the
 * creator profile's existing `meta` column so no migration is needed.
 */
class Tour extends Component
{
    use ResolvesCreator;

    public bool $open = false;

    public int $step = 0;

    /**
     * @var array<int, array{title: string, body: string, hint: string}>
     */
    public array $steps = [
        [
            'title' => 'How a Crescias course is structured',
            'body' => 'Every course is built from modules, and each module holds lessons. That structure keeps long courses easy for learners to follow.',
            'hint' => 'Course → Modules → Lessons',
        ],
        [
            'title' => 'Create your course',
            'body' => 'Start a course with a title, a short summary, a cover image and a price. It stays a private draft until you publish it yourself.',
            'hint' => 'Dashboard → Create Course',
        ],
        [
            'title' => 'Add modules',
            'body' => 'Group lessons into modules such as weeks, topics or skill levels. Drag them into the order you want learners to work through.',
            'hint' => 'Course builder → Add module',
        ],
        [
            'title' => 'Build each lesson',
            'body' => 'Open a lesson and add the content students will work through: written notes, video, audio, images, examples, files and resource links.',
            'hint' => 'Course builder → Lesson → Add content',
        ],
        [
            'title' => 'Upload videos to Crescias',
            'body' => 'Choose “Upload Video” in the video block, pick your file and wait for it to finish preparing. You can also paste a YouTube, Vimeo or direct video link instead.',
            'hint' => 'Video block → Upload Video',
        ],
        [
            'title' => 'Add other learning materials',
            'body' => 'Mix in quizzes, downloadable files, links and tip callouts. Students see everything in the order you arrange it.',
            'hint' => 'Add content → Quiz, File, Link, Tip',
        ],
        [
            'title' => 'Preview, then publish',
            'body' => 'Use Preview lesson to check the learner view. Nothing is published automatically — when you are happy, publish the course from the course builder.',
            'hint' => 'Preview → Publish when ready',
        ],
    ];

    public function mount(): void
    {
        $meta = $this->creatorProfile()->meta ?? [];

        $this->open = empty($meta['tour_completed_at']) && empty($meta['tour_skipped_at']);
    }

    #[On('start-creator-tour')]
    public function restart(): void
    {
        $creator = $this->creatorProfile();
        $meta = $creator->meta ?? [];
        unset($meta['tour_completed_at'], $meta['tour_skipped_at']);
        $creator->update(['meta' => $meta]);

        $this->step = 0;
        $this->open = true;
    }

    public function next(): void
    {
        if ($this->step >= count($this->steps) - 1) {
            $this->finish();

            return;
        }

        $this->step++;
    }

    public function back(): void
    {
        $this->step = max(0, $this->step - 1);
    }

    public function finish(): void
    {
        $this->remember(['tour_completed_at' => now()->toIso8601String()]);
        $this->open = false;
    }

    public function skip(): void
    {
        $this->remember(['tour_skipped_at' => now()->toIso8601String()]);
        $this->open = false;
    }

    /**
     * @param  array<string, string>  $values
     */
    private function remember(array $values): void
    {
        $creator = $this->creatorProfile();
        $creator->update(['meta' => array_merge($creator->meta ?? [], $values)]);
    }

    public function render()
    {
        return view('livewire.creator.tour');
    }
}
