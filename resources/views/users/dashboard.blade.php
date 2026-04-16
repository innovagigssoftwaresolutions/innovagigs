<x-layouts.app :title="__('Dashboard')">
    <style>
        /* Custom styles for the dashboard */
        #quoteBox {
            font-style: italic;
        }

        /* Grid */
        .courses-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
            padding: 20px 0px;
            /* 6 */
        }

        @media (min-width: 640px) {

            /* sm */
            .courses-grid {
                grid-template-columns: repeat(1, 1fr);
            }
        }

        @media (min-width: 768px) {

            /* md */
            .courses-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 1280px) {

            /* xl */
            .courses-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }

        /* Card */
        .course-card {
            /* border: 1px solid #d1d5db; */
            /* gray-300 */
            border-radius: 1rem;
            padding: 1.25rem;
            /* 5 */
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        /* Badge */
        .badge {
            display: inline-block;
            font-size: 1.0rem;
            /* xs */
            font-weight: 600;
            margin-bottom: 0.75rem;
            /* 3 */
        }

        .badge.blue {
            color: #2563eb;
        }

        .badge.green {
            color: #16a34a;
        }

        .badge.yellow {
            color: #facc15;
        }

        .badge.red {
            color: #dc2626;
        }

        /* Title */
        .course-card h3 {
            font-size: 1rem;
            /* base */
            font-weight: 600;
            /* color: #111827; */
            /* gray-900 */
        }

        /* Paragraph */
        .course-card p {
            margin-top: 0.5rem;
            font-size: 0.875rem;
            /* sm */
            /* color: #6b7280; */
            /* gray-600 */
        }

        /* Progress */
        .progress-wrapper {
            width: 100%;
            height: 0.5rem;
            /* 2 */
            background: #e5e7eb;
            /* gray-200 */
            border-radius: 0.25rem;
            /* rounded */
            margin-top: 0.75rem;
            overflow: hidden;
        }

        .progress-bar {
            height: 100%;
            border-radius: 0.25rem;
        }

        /* Button */
        .btn {
            margin-top: 1rem;
            font-size: 0.875rem;
            font-weight: 500;
            width: 100%;
            background: none;
            border: none;
            cursor: pointer;
            text-align: center;
            text-decoration: underline;
        }

        .btn.blue {
            color: #2563eb;
        }

        .btn.green {
            color: #16a34a;
        }

        .btn.yellow {
            color: #facc15;
        }

        .btn.red {
            color: #dc2626;
        }

        .btn:hover {
            opacity: 0.8;
        }

        @media (max-width: 430px) {
            #quoteBox {
                font-size: 1.125rem;
                /* text-lg */
                height: 60px;
            }
        }
    </style>
    <flux:heading size="xl" level="1">Good afternoon, {{ auth()->user()->name }}</flux:heading>

    <flux:text id="quoteBox" class="mb-6 mt-4 text-base" style="opacity:1; transition:opacity 1s ease;">
        “Code is like humor. When you have to explain it, it’s bad.” — Cory House
    </flux:text>

    <flux:separator variant="subtle" />

    <livewire:users.dashboard.course-progress />
    <livewire:users.dashboard.my-courses />




    {{-- script --}}
    {{-- <script>
        const courseProgressData = [
            { course: "JavaScript", progress: 85 },
            { course: "PHP & Laravel", progress: 70 },
            { course: "MySQL", progress: 90 },
            { course: "UI/UX Design", progress: 60 },
            { course: "DevOps Basics", progress: 40 }
        ];
        
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", () => {
        const ctx = document.getElementById("courseProgressChart");

        const labels = courseProgressData.map(item => item.course);
        const values = courseProgressData.map(item => item.progress);

        new Chart(ctx, {
            type: "bar",
            data: {
                labels: labels,
                datasets: [{
                    label: "Progress (%)",
                    data: values,
                    backgroundColor: "#3b82f6", // Tailwind blue-500
                    borderRadius: 6,
                    barThickness: 40
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        min: 0,
                        max: 100,
                        ticks: {
                            stepSize: 10,
                            callback: value => value + "%"
                        },
                        grid: {
                            color: "#e5e7eb"
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: ctx => ctx.raw + "%"
                        }
                    }
                }
            }
            });
        });
    </script> --}}

</x-layouts.app>