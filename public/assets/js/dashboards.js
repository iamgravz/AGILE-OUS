/* The dashboard's applications chart: received as bars, approved as a line, in the theme's colors. The canvas carries its own data, and the same numbers are in the month-by-month table. */
(() => {
    'use strict';

    if (typeof Chart === 'undefined') {
        return;
    }

    const token = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();

    Chart.defaults.font.family = token('--font-body');

    /** The same color at the given strength, for the flat fill under the line. */
    function tint(hex, alpha) {
        const value = parseInt(hex.replace('#', ''), 16);

        return `rgb(${value >> 16} ${(value >> 8) & 255} ${value & 255} / ${alpha}%)`;
    }

    function options(data) {
        const text = token('--color-text-muted');
        const grid = token('--color-border');

        return {
            animation: false,
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { mode: 'index', intersect: false } },
            scales: {
                x: { title: { display: true, text: 'Month', color: text }, ticks: { color: text }, grid: { color: 'transparent' } },
                y: { beginAtZero: true, title: { display: true, text: `Number of ${data.unit}`, color: text }, ticks: { precision: 0, color: text }, grid: { color: grid } },
            },
        };
    }

    /** Received as bars in a tint of the accent; approved, when the data has it, as a green line over them. */
    function datasets(data) {
        const color = token('--color-link');
        const green = token('--success');
        const sets = [{ type: 'bar', label: 'Received', data: data.values, backgroundColor: tint(color, 55), hoverBackgroundColor: color, borderRadius: 3, maxBarThickness: 28, order: 2 }];

        if (Array.isArray(data.approved)) {
            sets.push({ type: 'line', label: 'Approved', data: data.approved, borderColor: green, backgroundColor: green, borderWidth: 2, pointRadius: 3, tension: 0.3, order: 1 });
        }

        return sets;
    }

    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        const data = JSON.parse(canvas.dataset.chart);
        new Chart(canvas, {
            type: 'bar',
            data: { labels: data.labels, datasets: datasets(data) },
            options: options(data),
        });
    });
})();
