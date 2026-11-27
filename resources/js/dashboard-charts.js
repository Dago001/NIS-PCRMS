import Chart from 'chart.js/auto';

document.addEventListener('DOMContentLoaded', () => {
    const dataEl = document.getElementById('nisDashboardChartsData');
    if (!dataEl) return;

    let payload;
    try {
        payload = JSON.parse(dataEl.textContent || '{}');
    } catch {
        return;
    }

    const baseFont = { family: 'Inter, Arial, sans-serif', size: 11 };

    // 1. Monthly Registration vs Release Trends
    const monthlyCtx = document.getElementById('monthlyTrendsChart');
    if (monthlyCtx && Array.isArray(payload.monthly_trends)) {
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: payload.monthly_trends.map((m) => m.month),
                datasets: [
                    {
                        label: 'Registered',
                        data: payload.monthly_trends.map((m) => m.registered),
                        borderColor: '#207027',
                        backgroundColor: 'rgba(32, 112, 39, 0.12)',
                        borderWidth: 2,
                        tension: 0.25,
                        fill: true,
                    },
                    {
                        label: 'Released',
                        data: payload.monthly_trends.map((m) => m.released),
                        borderColor: '#202923',
                        backgroundColor: 'rgba(32, 41, 35, 0.08)',
                        borderWidth: 2,
                        borderDash: [4, 3],
                        tension: 0.25,
                        fill: false,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top', labels: { font: baseFont } } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0, font: baseFont }, grid: { color: '#EEF2EF' } },
                    x: { ticks: { font: baseFont }, grid: { display: false } },
                },
            },
        });
    }

    // 2. Passport Recovery Trends by Country
    const countryCtx = document.getElementById('recoveryCountryChart');
    if (countryCtx && Array.isArray(payload.recovery_by_country)) {
        new Chart(countryCtx, {
            type: 'bar',
            data: {
                labels: payload.recovery_by_country.map((c) => c.label),
                datasets: [
                    {
                        label: 'Passports Recovered',
                        data: payload.recovery_by_country.map((c) => c.total),
                        backgroundColor: '#207027',
                        borderRadius: 3,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0, font: baseFont }, grid: { color: '#EEF2EF' } },
                    y: { ticks: { font: baseFont }, grid: { display: false } },
                },
            },
        });
    }

    // 3. Passport Distribution by Nationality
    const natCtx = document.getElementById('nationalityDistChart');
    if (natCtx && Array.isArray(payload.by_nationality)) {
        const palette = ['#207027', '#2E8B37', '#4B9E52', '#202923', '#526057', '#7A8C7F', '#A3B3A7', '#C8D4CB'];
        new Chart(natCtx, {
            type: 'doughnut',
            data: {
                labels: payload.by_nationality.map((n) => n.label),
                datasets: [
                    {
                        data: payload.by_nationality.map((n) => n.total),
                        backgroundColor: palette,
                        borderColor: '#FFFFFF',
                        borderWidth: 2,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right', labels: { font: baseFont, boxWidth: 12 } },
                },
            },
        });
    }
});
