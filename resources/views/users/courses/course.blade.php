<x-layouts.app :title="__($slug)"> {{-- make the title come from db course title --}}
    <style>
        /* HERO */
        .course-hero {
            position: relative;
            width: 100%;
            height: 260px;
            overflow: hidden;
        }

        .course-hero img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .course-hero-overlay {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: flex-end;
            padding: 2rem;
            background: linear-gradient(to top, rgba(0, 0, 0, .6), transparent);
        }

        .course-hero-overlay h1 {
            font-size: 2rem;
            font-weight: 700;
        }

        /* LESSON PANEL */
        .lesson-panel {
            border-radius: 12px;
            /* padding: 2rem; */
            /* box-shadow: 0 10px 30px rgba(39, 39, 39, 0.08); */
        }

        .lesson-content {
            margin-top: 1rem;
            line-height: 1.7;
        }

        .lesson-nav {
            margin-top: 2rem;
            display: flex;
            justify-content: flex-end;
        }

        .lesson-nav button {
            padding: 0.6rem 1.4rem;
            border-radius: 8px;
            border: 1px solid rgba(0, 0, 0, 0.15);
            cursor: pointer;
        }

        /* TOC */
        .toc-panel {
            padding: 1.5rem;
            border-radius: 12px;
            /* box-shadow: 0 10px 30px rgba(255, 255, 255, 0.08); */
        }

        .toc-panel ul {
            margin-top: 1rem;
            list-style: none;
            padding: 0;
        }

        .toc-panel li {
            padding: 0.5rem 0;
            cursor: pointer;
            font-size: 0.9rem;
        }

        .toc-panel li.active {
            font-weight: 600;
        }
    </style>

    {{-- COURSE DETAILS --}}
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mt-8">

        <livewire:users.courses.course-details :slug="$slug" />
    </div>

</x-layouts.app>