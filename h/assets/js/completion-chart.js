// Function to initialize the completion status chart
function initCompletionChart(dailyStats, weeklyStats, longTermStats) {
    const ctx = document.getElementById('habitProgressChart').getContext('2d');
    
    // Define color schemes
    const colors = {
        daily: '#4CAF50',      // Green
        weekly: '#2196F3',     // Blue
        longTerm: '#9C27B0'    // Purple
    };

    // Calculate completion percentages
    const calculatePercentage = (stats) => {
        if (!stats.total) return 0;
        return Math.round((stats.completed / stats.total) * 100);
    };

    const dailyPercentage = calculatePercentage(dailyStats);
    const weeklyPercentage = calculatePercentage(weeklyStats);
    const longTermPercentage = calculatePercentage(longTermStats);

    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: ['Daily Tasks', 'Weekly Goals', 'Long-term Goals'],
            datasets: [{
                data: [dailyPercentage, weeklyPercentage, longTermPercentage],
                backgroundColor: [colors.daily, colors.weekly, colors.longTerm],
                borderColor: '#ffffff',
                borderWidth: 2,
                hoverOffset: 15
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        padding: 20,
                        usePointStyle: true,
                        pointStyle: 'circle',
                        font: {
                            family: "'Poppins', sans-serif",
                            size: 12
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(255, 255, 255, 0.9)',
                    titleColor: '#333',
                    bodyColor: '#666',
                    borderColor: '#ddd',
                    borderWidth: 1,
                    padding: 12,
                    boxPadding: 8,
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.raw || 0;
                            const stats = {
                                'Daily Tasks': dailyStats,
                                'Weekly Goals': weeklyStats,
                                'Long-term Goals': longTermStats
                            }[label];
                            
                            return `${label}: ${value}% (${stats.completed}/${stats.total} completed)`;
                        }
                    }
                }
            },
            animation: {
                animateRotate: true,
                animateScale: true,
                duration: 1000,
                easing: 'easeInOutQuart'
            }
        }
    });
} 