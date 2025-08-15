function getWeekDates(week, year) {
    // Create a date object for January 1st of the given year
    const firstDayOfYear = new Date(year, 0, 1);
    
    // Get the first Monday of the year
    const firstMonday = new Date(year, 0, 1 + (8 - firstDayOfYear.getDay()) % 7);
    
    // Calculate the start date of the selected week
    const startDate = new Date(firstMonday);
    startDate.setDate(firstMonday.getDate() + (week - 1) * 7);
    
    // Calculate the end date (6 days after start date)
    const endDate = new Date(startDate);
    endDate.setDate(startDate.getDate() + 6);
    
    // Format dates
    const formatDate = (date) => {
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        return `${months[date.getMonth()]} ${date.getDate()}`;
    };
    
    return `${formatDate(startDate)} - ${formatDate(endDate)}`;
}

// Function to update all week dropdowns with dates
function updateWeekDropdowns() {
    const weekSelects = document.querySelectorAll('select[name="week"], select[name="week_number"]');
    const yearSelects = document.querySelectorAll('select[name="year"]');
    
    weekSelects.forEach((weekSelect, index) => {
        const yearSelect = yearSelects[index];
        const year = parseInt(yearSelect.value);
        
        // Update all options with dates
        Array.from(weekSelect.options).forEach(option => {
            const weekNum = parseInt(option.value);
            option.text = `Week ${weekNum} (${getWeekDates(weekNum, year)})`;
        });
    });
}

// Add event listeners when the document is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initial update of dropdowns
    updateWeekDropdowns();
    
    // Update when year selection changes
    document.querySelectorAll('select[name="year"]').forEach(yearSelect => {
        yearSelect.addEventListener('change', updateWeekDropdowns);
    });
}); 