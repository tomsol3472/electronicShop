document.addEventListener('DOMContentLoaded', function() {
    // Toggle order details
    const toggleButtons = document.querySelectorAll('.toggle-details');
    toggleButtons.forEach(button => {
        button.addEventListener('click', function() {
            const orderId = this.getAttribute('data-order-id');
            const detailsRow = document.getElementById(`details-${orderId}`);
            const isVisible = detailsRow.style.display === 'table-row';

            detailsRow.style.display = isVisible ? 'none' : 'table-row';
            this.classList.toggle('active', !isVisible);
        });
    });

    // Confirm status update
    const statusForms = document.querySelectorAll('.status-form');
    statusForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const orderId = this.getAttribute('data-order-id');
            const status = this.querySelector('select[name="status"]').value;
            const refund = this.querySelector('input[name="refund"]').checked;
            if (!confirm(`Update order #${orderId} to ${status}${refund ? ' and mark as refunded' : ''}?`)) {
                e.preventDefault();
            }
        });
    });
});