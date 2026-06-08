// CPMS charts

window.cpmsAdminCharts = {};

document.addEventListener('DOMContentLoaded', () => {
  if (typeof Chart === 'undefined') return;

  const gradient = (context, from, to) => {
    const g = context.createLinearGradient(0, 0, 0, 260);
    g.addColorStop(0, from);
    g.addColorStop(1, to);
    return g;
  };

  const donutCanvas = document.getElementById('placedDonut');
  if (donutCanvas) {
    window.cpmsAdminCharts.placedDonut = new Chart(donutCanvas, {
      type: 'doughnut',
      data: {
        labels: ['Placed', 'Unplaced'],
        datasets: [{
          data: [0, 0],
          backgroundColor: ['#FF6B9D', '#4FC3F7'],
          borderWidth: 0,
        }],
      },
      options: {
        responsive: true,
        cutout: '72%',
        plugins: {
          legend: { position: 'bottom' },
        },
      },
    });
  }

  const branchCanvas = document.getElementById('branchBar');
  if (branchCanvas) {
    const ctx = branchCanvas.getContext('2d');
    window.cpmsAdminCharts.branchBar = new Chart(branchCanvas, {
      type: 'bar',
      data: {
        labels: [],
        datasets: [{
          label: 'Placed Students',
          data: [],
          backgroundColor: gradient(ctx, '#FF6B9D', '#FF8C42'),
          borderRadius: 8,
        }],
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
      },
    });
  }

  const monthlyCanvas = document.getElementById('monthlyLine');
  if (monthlyCanvas) {
    const ctx = monthlyCanvas.getContext('2d');
    window.cpmsAdminCharts.monthlyLine = new Chart(monthlyCanvas, {
      type: 'line',
      data: {
        labels: [],
        datasets: [{
          label: 'Applications',
          data: [],
          borderColor: '#4FC3F7',
          backgroundColor: gradient(ctx, 'rgba(79,195,247,0.25)', 'rgba(79,195,247,0.02)'),
          fill: true,
          tension: 0.35,
        }],
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
      },
    });
  }

  const packageCanvas = document.getElementById('packageRange');
  if (packageCanvas) {
    const packageChart = new Chart(packageCanvas, {
      type: 'bar',
      data: {
        labels: ['0-3 LPA', '3-6 LPA', '6-10 LPA', '10+ LPA'],
        datasets: [{
          data: [0, 0, 0, 0],
          backgroundColor: ['#FC8181', '#FF8C42', '#4FC3F7', '#FF6B9D'],
          borderRadius: 8,
        }],
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        plugins: { legend: { display: false } },
      },
    });

    fetch('php/admin_api.php?action=overview_stats')
      .then((response) => response.json())
      .then((data) => {
        if (data.status === 'success' && Array.isArray(data.package_data)) {
          packageChart.data.datasets[0].data = data.package_data;
          packageChart.update();
        }
      })
      .catch(() => {});
  }

  const aptitudeCanvas = document.getElementById('aptitudeChart');
  if (aptitudeCanvas) {
    const chart = new Chart(aptitudeCanvas, {
      type: 'bar',
      data: {
        labels: ['Quantitative', 'Logical', 'Verbal'],
        datasets: [{
          data: [0, 0, 0],
          backgroundColor: ['#FF6B9D', '#4FC3F7', '#FF8C42'],
          borderRadius: 8,
        }],
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          y: {
            beginAtZero: true,
            max: 100,
          },
        },
      },
    });

    fetch('php/api_student.php?action=get_quiz_history')
      .then((response) => response.json())
      .then((data) => {
        if (data.status !== 'success' || !Array.isArray(data.data)) return;

        const buckets = { quant: [], logical: [], verbal: [] };
        data.data.forEach((item) => {
          const key = String(item.category || '').toLowerCase();
          if (!buckets[key]) return;
          const total = Number(item.total || 0);
          const score = Number(item.score || 0);
          if (total > 0) {
            buckets[key].push(Math.round((score / total) * 100));
          }
        });

        chart.data.datasets[0].data = [
          average(buckets.quant),
          average(buckets.logical),
          average(buckets.verbal),
        ];
        chart.update();
      })
      .catch(() => {});
  }
});

function average(values) {
  if (!values || values.length === 0) return 0;
  return Math.round(values.reduce((sum, value) => sum + value, 0) / values.length);
}
