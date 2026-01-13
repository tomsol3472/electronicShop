document.addEventListener('DOMContentLoaded', function() {
    // Function to update cart content (count and optional mini-cart preview)
    function updateCartContent() {
        fetch('get_cart_count.php')
            .then(response => response.json())
            .then(data => {
                const cartCountElement = document.querySelector('.cart-count');
                if (cartCountElement) {
                    cartCountElement.textContent = data.total_items || 0;
                }
                // Optional: Add mini-cart preview update logic here if needed
                // For example, updating a dropdown with cart items
                // const miniCartElement = document.querySelector('.mini-cart');
                // if (miniCartElement && data.items) {
                //     miniCartElement.innerHTML = data.items.map(item => 
                //         <div>${item.name} - Qty: ${item.quantity}</div>
                //     ).join('');
                // }
            })
            .catch(error => console.error('Error fetching cart content:', error));
    }

    // Initial call to update cart content
    updateCartContent();

    // Update cart content when clicking "Add to Cart" button
    const addToCartButtons = document.querySelectorAll('button[name="add_to_cart"]');
    addToCartButtons.forEach(button => {
        button.addEventListener('click', function(event) {
            // Prevent default if needed, but let form submit
            setTimeout(updateCartContent, 500); // Delay to ensure DB update
        });
    });
});