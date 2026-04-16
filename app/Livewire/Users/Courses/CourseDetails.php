<?php

namespace App\Livewire\Users\Courses;

use App\Models\Course;
use Livewire\Component;
use App\Models\LessonProgress;

class CourseDetails extends Component
{
    public string $slug;
    public Course $course;

    public function mount(string $slug)
    {
        $this->slug = $slug;

        $this->course = Course::with([
            'modules' => function ($q) {
                $q->where('published', true)
                    ->orderBy('order');
            },
            'modules.lessons' => function ($q) {
                $q->where('published', true)
                    ->orderBy('order');
            }
        ])
            ->where('slug', $slug)
            ->where('published', true)
            ->firstOrFail();
    }

    public function render()
    {
        return view('livewire.users.courses.course-details');
    }
}
