
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('typesChart');

    // Vérifier que le graphique existe sur la page.
    if (!canvas || typeof Chart === 'undefined') {
        return;
    }

    // Récupérer les données envoyées par PHP.
    const donnees = Array.isArray(window.dashboardTypes)
        ? window.dashboardTypes
        : [];

    const labels = donnees.map(item => item.libelle);
    const valeurs = donnees.map(item => Number(item.total));

    // Afficher un message si aucune donnée n'est disponible.
    if (donnees.length === 0 || valeurs.every(v => v === 0)) {
        canvas.style.display = 'none';

        const message = document.createElement('p');
        message.className = 'text-muted text-center mt-4';
        message.textContent = 'Aucune donnée disponible pour le moment.';

        canvas.parentElement.appendChild(message);
        return;
    }

    // Créer le graphique en anneau.
    new Chart(canvas, {
        type: 'doughnut',

        data: {
            labels: labels,
            datasets: [{
                label: 'Nombre de demandes',
                data: valeurs,
                backgroundColor: [
                    '#1f3a5f',
                    '#3498db',
                    '#2ecc71',
                    '#f39c12',
                    '#e74c3c',
                    '#9b59b6',
                    '#1abc9c'
                ],
                borderWidth: 2,
                borderColor: '#ffffff',
                hoverOffset: 8
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        usePointStyle: true
                    }
                },

                tooltip: {
                    callbacks: {
                        label: function (context) {
                            return context.label + ' : ' + context.parsed + ' demande(s)';
                        }
                    }
                }
            }
        }
    });
});
