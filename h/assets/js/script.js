document.addEventListener('DOMContentLoaded', function() {
    // Mobile menu toggle
    const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
    const mainNav = document.querySelector('.main-nav');
    
    if (mobileMenuToggle) {
        mobileMenuToggle.addEventListener('click', function() {
            this.classList.toggle('active');
            mainNav.classList.toggle('active');
        });
    }
    
    // User menu dropdown
    const userMenuToggle = document.querySelector('.user-menu-toggle');
    const userMenuDropdown = document.querySelector('.user-menu-dropdown');
    
    if (userMenuToggle && userMenuDropdown) {
        userMenuToggle.addEventListener('click', function() {
            userMenuDropdown.classList.toggle('active');
        });
        
        // Close the dropdown when clicking outside
        document.addEventListener('click', function(event) {
            if (!userMenuToggle.contains(event.target) && !userMenuDropdown.contains(event.target)) {
                userMenuDropdown.classList.remove('active');
            }
        });
    }
    
    // Task checkbox functionality
    const taskCheckboxes = document.querySelectorAll('.task-checkbox');
    
    taskCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const taskId = this.dataset.taskId;
            const taskType = this.dataset.taskType || 'daily';
            const status = this.checked ? 1 : 0;
            
            // Send AJAX request to update task status
            fetch('includes/update-task.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `task_id=${taskId}&status=${status}&task_type=${taskType}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update UI to reflect the new status
                    const taskItem = checkbox.closest('.task-item, .goal-item');
                    if (status) {
                        taskItem.classList.add('completed');
                    } else {
                        taskItem.classList.remove('completed');
                    }
                } else {
                    console.error('Error updating task:', data.message);
                    // Revert the checkbox state
                    checkbox.checked = !checkbox.checked;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Revert the checkbox state
                checkbox.checked = !checkbox.checked;
            });
        });
    });
    
    // Initialize FullCalendar if the element exists
    const calendarEl = document.getElementById('calendar');
    
    if (calendarEl) {
        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek'
            },
            eventTimeFormat: {
                hour: '2-digit',
                minute: '2-digit',
                meridiem: 'short'
            }
        });
        
        calendar.render();
    }
    
    // Initialize Chart.js if the element exists
    const habitChartEl = document.getElementById('habitProgressChart');
    
    if (habitChartEl) {
        // Sample data - in a real app, this would come from the backend
        const chartData = {
            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            datasets: [{
                label: 'Completed Tasks',
                data: [5, 3, 7, 4, 6, 2, 8],
                backgroundColor: 'rgba(52, 152, 219, 0.5)',
                borderColor: 'rgba(52, 152, 219, 1)',
                borderWidth: 1
            }]
        };
        
        new Chart(habitChartEl, {
            type: 'bar',
            data: chartData,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: true,
                        text: 'Task Completion This Week'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        precision: 0
                    }
                }
            }
        });
    }
    
    // Long-term goal progress sliders
    const progressSliders = document.querySelectorAll('.progress-slider');
    
    progressSliders.forEach(slider => {
        slider.addEventListener('input', function() {
            const value = this.value;
            const progressBar = this.closest('.longterm-item, .long-term-item').querySelector('.progress');
            const progressText = this.closest('.longterm-item, .long-term-item').querySelector('.progress-text, .progress-value');
            
            if (progressBar) progressBar.style.width = value + '%';
            if (progressText) progressText.textContent = value + '%';
        });
    });
    
    // Form validation
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        }, false);
    });
    
    // Flash messages auto-hide
    const flashMessages = document.querySelectorAll('.alert-success, .alert-info');
    
    flashMessages.forEach(message => {
        setTimeout(() => {
            message.style.opacity = '0';
            setTimeout(() => {
                message.style.display = 'none';
            }, 500);
        }, 5000);
    });
}); 