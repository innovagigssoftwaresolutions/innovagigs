<div class="px-2 mt-4 rounded-xl shadow-md">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100 mb-4">
        Course Progress
    </h3>

    <div class="relative" style="height: 280px">
        <canvas id="courseProgressChart"></canvas>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById("courseProgressChart");

        let chartData = @json($coursesProgress);

        const courseChart = new Chart(ctx, {
            type: "bar",
            data: {
                labels: chartData.map(item => item.course),
                datasets: [{
                    label: "Progress (%)",
                    data: chartData.map(item => item.progress === 0 ? 1 : item.progress),
                    backgroundColor: "#3b82f6",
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
                        ticks: { stepSize: 10, callback: v => v + "%" },
                        grid: { color: "#e5e7eb" }
                    },
                    x: { grid: { display: false } }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: ctx => ctx.raw + "%" } }
                }
            }
        });

        // Listen to Livewire updates
        Livewire.hook('message.processed', (message, component) => {
            if(component.fingerprint.name === "dashboard.course-progress") {
                chartData = @json($coursesProgress);
                courseChart.data.labels = chartData.map(item => item.course);
                courseChart.data.datasets[0].data = chartData.map(item => item.progress === 0 ? 1 : item.progress);
                courseChart.update();
            }
        });
    });
</script>