document.addEventListener('DOMContentLoaded', function () {

    const ctx = document.getElementById('revenueChart');
    let revenueChart = null;

    if (ctx) {
        const context = ctx.getContext('2d');

        const gradient = context.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(211, 47, 47, 0.2)');
        gradient.addColorStop(1, 'rgba(211, 47, 47, 0)');

        function createChart(period) {
            const dataSet = typeof chartDataSets !== 'undefined' ? chartDataSets[period] : null;

            const labels = dataSet ? dataSet.labels : ['Pon', 'Wt', 'Śr', 'Czw', 'Pt', 'Sob', 'Ndz'];
            const currentData = dataSet ? dataSet.data : [0, 0, 0, 0, 0, 0, 0];
            const previousData = dataSet ? dataSet.prevData : [0, 0, 0, 0, 0, 0, 0];
            const prevLabel = dataSet ? dataSet.prevLabel : 'Poprzedni okres';

            const pointRadius = period === '30days' ? 2 : (period === 'year' ? 4 : 4);
            const pointHoverRadius = period === '30days' ? 4 : 6;

            if (revenueChart) {
                revenueChart.destroy();
            }

            revenueChart = new Chart(context, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Rezerwacje',
                        data: currentData,
                        borderColor: '#d32f2f',
                        backgroundColor: gradient,
                        borderWidth: 3,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#d32f2f',
                        pointRadius: pointRadius,
                        pointHoverRadius: pointHoverRadius,
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: prevLabel,
                        data: previousData,
                        borderColor: '#e0e0e0',
                        borderWidth: 2,
                        borderDash: [5, 5],
                        pointRadius: 0,
                        fill: false,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                            align: 'end',
                            labels: {
                                usePointStyle: true,
                                boxWidth: 8
                            }
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            backgroundColor: '#1a1a1a',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: '#333',
                            borderWidth: 1
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: '#f0f0f0',
                                drawBorder: false
                            },
                            ticks: {
                                color: '#888',
                                stepSize: 1
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                color: '#888',
                                maxRotation: period === '30days' ? 45 : 0,
                                autoSkip: period === '30days',
                                maxTicksLimit: period === '30days' ? 10 : undefined
                            }
                        }
                    }
                }
            });
        }

        createChart('7days');

        const periodSelect = document.getElementById('chart-period-select');
        if (periodSelect) {
            periodSelect.addEventListener('change', function () {
                createChart(this.value);
            });
        }
    }
});