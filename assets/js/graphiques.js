// Graphiques du tableau de bord (Chart.js)
const donnees = JSON.parse(document.getElementById('donnees-graphiques').textContent);
const styles = getComputedStyle(document.documentElement);
Chart.defaults.font.family = '"Segoe UI", system-ui, sans-serif';
Chart.defaults.color = styles.getPropertyValue('--texte-doux');

function barres(id, serie, horizontal) {
  const valeurs = { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#e3e9e5' } };
  const noms = { grid: { display: false } };
  new Chart(document.getElementById(id), {
    type: 'bar',
    data: {
      labels: serie.map((x) => x.nom),
      datasets: [{ label: 'Emprunts', data: serie.map((x) => Number(x.total)), backgroundColor: '#2f7d4f', borderRadius: 4, maxBarThickness: 38 }],
    },
    options: {
      indexAxis: horizontal ? 'y' : 'x',
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: horizontal ? { x: valeurs, y: noms } : { x: noms, y: valeurs },
    },
  });
}

barres('graphique-mois', donnees.mois, false);
barres('graphique-categories', donnees.categories, true);
