document.addEventListener('DOMContentLoaded', function() {
    // Toggle user details
    const toggleButtons = document.querySelectorAll('.toggle-details');
    toggleButtons.forEach(button => {
        button.addEventListener('click', function() {
            const userId = this.getAttribute('data-user-id');
            const detailsRow = document.getElementById(`details-${userId}`);
            const isVisible = detailsRow.style.display === 'table-row';

            detailsRow.style.display = isVisible ? 'none' : 'table-row';
            this.classList.toggle('active', !isVisible);
        });
    });

    // Confirm user update
    const userForms = document.querySelectorAll('.user-form');
    userForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const userId = this.getAttribute('data-user-id');
            const role = this.querySelector('select[name="role"]').value;
            const isActive = this.querySelector('input[name="is_active"]').checked;
            if (!confirm(`Update user #${userId} to role ${role} and ${isActive ? 'active' : 'inactive'} status?`)) {
                e.preventDefault();
            }
        });
    });

    // Confirm user deletion
    const deleteLinks = document.querySelectorAll('.delete-user');
    deleteLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this user?')) {
                e.preventDefault();
            }
        });
    });
});