document.addEventListener('DOMContentLoaded', function() {
    const toggleButtons = document.querySelectorAll('.toggle-details');
    toggleButtons.forEach(button => {
        button.addEventListener('click', function() {
            const orderId = this.getAttribute('data-order-id');
            const detailsRow = document.getElementById(`details-${orderId}`);
            const isVisible = detailsRow.style.display === 'table-row';

            // Toggle visibility
            detailsRow.style.display = isVisible ? 'none' : 'table-row';
            
            // Update button state
            this.classList.toggle('active', !isVisible);
        });
    });
});