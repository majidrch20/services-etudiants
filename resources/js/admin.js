import 'bootstrap/js/dist/offcanvas';

document.querySelectorAll('[data-confirm-refus]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm('Confirmer le refus de cette demande ? Cette décision ne pourra pas être modifiée.')) {
            event.preventDefault();
        }
    });
});

document.querySelectorAll('[data-confirm-acceptation]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm('Confirmer l’acceptation définitive de cette demande ?')) {
            event.preventDefault();
        }
    });
});

const statusCanvas = document.querySelector('#statusChart');
const typesCanvas = document.querySelector('#typesChart');

if (statusCanvas && typesCanvas) {
    import('chart.js/auto').then(({ default: Chart }) => {
        Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
        Chart.defaults.color = '#8190a2';

        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: ['En attente', 'Acceptées', 'Refusées'],
                datasets: [{ data: JSON.parse(statusCanvas.dataset.values), backgroundColor: ['#eeb75a', '#54b596', '#e47c81'], borderWidth: 0, spacing: 3, borderRadius: 5 }],
            },
            options: { responsive: true, maintainAspectRatio: false, cutout: '77%', plugins: { legend: { display: false } } },
        });

        new Chart(typesCanvas, {
            type: 'bar',
            data: {
                labels: ['Scolarité', 'Réussite', 'Relevé', 'Stage'],
                datasets: [{ label: 'Demandes', data: JSON.parse(typesCanvas.dataset.values), backgroundColor: ['#5d8fe0', '#7ca6e8', '#99bbed', '#b7cff1'], borderRadius: 5, maxBarThickness: 42 }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, border: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0 }, border: { display: false }, grid: { color: '#eff3f8' } },
                },
            },
        });
    });
}
