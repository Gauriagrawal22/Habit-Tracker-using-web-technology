function initGoalChart(dailyStats, weeklyStats, longTermStats) {
    // Destroy existing chart if it exists
    const existingChart = Chart.getChart("habitProgressChart");
    if (existingChart) {
        existingChart.destroy();
    }

    const ctx = document.getElementById('habitProgressChart').getContext('2d');
    
    // Define color schemes
    const colors = {
        daily: '#4CAF50',      // Green
        weekly: '#2196F3',     // Blue
        longTerm: '#9C27B0'    // Purple
    };

    // Calculate completion percentages
    const calculatePercentage = (stats) => {
        if (!stats || !stats.total) return 0;
        return Math.round((stats.completed / stats.total) * 100);
    };

    const dailyPercentage = calculatePercentage(dailyStats);
    const weeklyPercentage = calculatePercentage(weeklyStats);
    const longTermPercentage = calculatePercentage(longTermStats);

    // Create new chart
    const chart = new Chart(ctx, {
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
                            
                            if (!stats) return `${label}: ${value}%`;
                            return `${label}: ${value}% (${stats.completed || 0}/${stats.total || 0} completed)`;
                        }
                    }
                }
            }
        }
    });

    // Log chart creation for debugging
    console.log('Chart created:', chart);
    return chart;
} 