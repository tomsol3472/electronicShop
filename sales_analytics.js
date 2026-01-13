document.addEventListener('DOMContentLoaded', function() {
    // Sales by Category (Pie Chart)
    const categoryLabels = categorySales.map(item => item.name);
    const categoryData = categorySales.map(item => item.total);
    new Chart(document.getElementById('categoryChart'), {
        type: 'pie',
        data: {
            labels: categoryLabels,
            datasets: [{
                data: categoryData,
                backgroundColor: ['#e8519e', '#1e90ff', '#2e8b57', '#ff4500', '#6a5acd'],
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'top' },
                title: { display: true, text: 'Sales by Category' }
            }
        }
    });

    // Top 5 Products (Bar Chart)
    const productLabels = topProducts.map(item => item.name);
    const productData = topProducts.map(item => item.total_quantity);
    new Chart(document.getElementById('productChart'), {
        type: 'bar',
        data: {
            labels: productLabels,
            datasets: [{
                label: 'Units Sold',
                data: productData,
                backgroundColor: '#e8519e',
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Top 5 Products by Units Sold' }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // Sales Over Time (Line Chart)
    const dailyLabels = dailySales.map(item => item.sale_date);
    const dailyData = dailySales.map(item => item.total);
    new Chart(document.getElementById('salesChart'), {
        type: 'line',
        data: {
            labels: dailyLabels,
            datasets: [{
                label: 'Daily Sales',
                data: dailyData,
                borderColor: '#e8519e',
                fill: false,
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Sales Over Time' }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
});