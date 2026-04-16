<x-layouts.app :title="__('Get Certificate')">
    <style>
        /* Courses grid */
        .courses-grid {
            display: grid;
            gap: 1.5rem;
            justify-content: space-around;
        }

        /* Responsive columns */
        @media (min-width: 1280px) {
            .courses-grid {
                grid-template-columns: repeat(5, minmax(0, 1fr));
            }
        }

        @media (min-width: 768px) and (max-width: 1279px) {
            .courses-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 767px) {
            .courses-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Course card */
        .course-card {
            border-radius: 1.25rem;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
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

    <livewire:users.courses.get-certificates />

</x-layouts.app>