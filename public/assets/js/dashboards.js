/* The dashboard's applications-per-month line chart, in the theme's colors. The canvas carries its own data, and the same numbers are in a table for screen readers. */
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
            plugins: { legend: { display: false } },
            scales: {
                x: { title: { display: true, text: 'Month', color: text }, ticks: { color: text }, grid: { color: 'transparent' } },
                y: { beginAtZero: true, title: { display: true, text: `Number of ${data.unit}`, color: text }, ticks: { precision: 0, color: text }, grid: { color: grid } },
            },
        };
    }

    function dataset(data) {
        const color = token('--color-link');

        return { label: data.unit, data: data.values, borderColor: color, backgroundColor: tint(color, 14), borderWidth: 2, pointBackgroundColor: color, pointRadius: 3, fill: true, tension: 0.3 };
    }

    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        const data = JSON.parse(canvas.dataset.chart);
        const chart = new Chart(canvas, {
            type: 'line',
            data: { labels: data.labels, datasets: [dataset(data)] },
            options: options(data),
        });

        // The range buttons only narrow the months already on the page.
        const card = canvas.closest('.card');

        card?.querySelectorAll('[data-chart-range]').forEach((button) => {
            button.addEventListener('click', () => {
                const months = Number(button.dataset.chartRange);

                chart.data.labels = data.labels.slice(-months);
                chart.data.datasets[0].data = data.values.slice(-months);
                chart.update();

                const heading = card.querySelector('[data-chart-heading]');
                const shown = chart.data.labels;
                const [fromMonth, fromYear] = shown[0].split(' ');
                const [toMonth, toYear] = shown[shown.length - 1].split(' ');

                heading.textContent = `${data.title}, ${fromYear === toYear ? `${fromMonth}–${toMonth} ${toYear}` : `${fromMonth} ${fromYear}–${toMonth} ${toYear}`}`;
                card.querySelectorAll('[data-chart-range]').forEach((other) => {
                    other.setAttribute('aria-pressed', String(other === button));
                });
            });
        });
    });
})();
