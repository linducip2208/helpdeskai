import {
    CategoryScale,
    Chart,
    Filler,
    Legend,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(
    CategoryScale,
    Filler,
    Legend,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
);

const canvas = document.querySelector('#chart-analytics-trends');

if (canvas instanceof HTMLCanvasElement) {
    const trendData = JSON.parse(canvas.dataset.chart || '{}');

    new Chart(canvas, {
        type: 'line',
        data: {
            labels: Array.isArray(trendData.labels) ? trendData.labels : [],
            datasets: [
                {
                    label: canvas.dataset.createdLabel,
                    data: Array.isArray(trendData.created) ? trendData.created : [],
                    borderColor: '#066fd1',
                    backgroundColor: 'rgba(6, 111, 209, 0.14)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.35,
                    pointRadius: 0,
                    pointHoverRadius: 4,
                },
                {
                    label: canvas.dataset.resolvedLabel,
                    data: Array.isArray(trendData.resolved) ? trendData.resolved : [],
                    borderColor: '#2fb344',
                    backgroundColor: 'rgba(47, 179, 68, 0.10)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.35,
                    pointRadius: 0,
                    pointHoverRadius: 4,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                intersect: false,
                mode: 'index',
            },
            plugins: {
                legend: {
                    align: 'start',
                    labels: {
                        usePointStyle: true,
                        pointStyle: 'line',
                    },
                },
            },
            scales: {
                x: {
                    grid: {
                        display: false,
                    },
                    ticks: {
                        maxRotation: 0,
                    },
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                    },
                    grid: {
                        color: 'rgba(98, 105, 118, 0.15)',
                    },
                },
            },
        },
    });

    canvas.dataset.rendered = 'true';
}
