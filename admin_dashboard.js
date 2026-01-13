document.addEventListener('DOMContentLoaded', function() {
    // Sales Overview (Line Chart)
    const salesLabels = dailySales.map(item => item.sale_date);
    const salesData = dailySales.map(item => item.total);
    new Chart(document.getElementById('salesChart'), {
        type: 'line',
        data: {
            labels: salesLabels,
            datasets: [{
                label: 'Daily Sales',
                data: salesData,
                borderColor: '#e8519e',
                fill: false,
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Sales Overview (Last 30 Days)' }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
});