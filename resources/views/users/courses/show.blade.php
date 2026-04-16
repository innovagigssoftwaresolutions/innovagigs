<x-layouts.app :title="__('My Courses')">
    <style>
        /* Base Grid Styles */
        .courses-grid {
            display: grid;
            gap: 1.5rem;
            /* Adjust gap as needed */
            width: 100%;
            margin-left: auto;
            margin-right: auto;
        }

        /* 1. Large Screens (Desktops) */
        @media (min-width: 1280px) {
            .courses-grid {
                /* This allows the grid to expand 20% further than a standard 1280px container */
                max-width: 1536px;
                grid-template-columns: repeat(5, minmax(0, 1fr));
            }
        }

        /* 2. Medium Screens (Tablets/Small Laptops) */
        @media (min-width: 768px) and (max-width: 1279px) {
            .courses-grid {
                max-width: 100%;
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        /* 3. Mobile Screens */
        @media (max-width: 767px) {
            .courses-grid {
                grid-template-columns: 1fr;
                padding: 0 20px;
            }
        }

        /* Course card */
        .course-card {
            border-radius: 1.25rem;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .course-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        }

        /* Thumbnail */
        .course-thumb {
            height: 110px;
            /* smaller = modern */
            overflow: hidden;
            flex-shrink: 0;
        }

        .course-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            /* IMPORTANT */
            transition: transform 0.5s ease;
        }

        .course-card:hover .course-thumb img {
            transform: scale(1.08);
        }

        /* Content spacing */
        .course-content {
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .course-footer {
            margin-top: auto;
        }
    </style>

    <livewire:users.courses.show />

</x-layouts.app>