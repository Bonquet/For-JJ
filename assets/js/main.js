// ClassyB Salon E-commerce Website JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Mobile Navigation Toggle
    const mobileNavToggle = document.querySelector('.mobile-nav-toggle');
    if (mobileNavToggle) {
        mobileNavToggle.addEventListener('click', function() {
            document.querySelector('nav ul').classList.toggle('show');
        });
    }

    // Quantity Selectors
    const quantityMinusBtns = document.querySelectorAll('.quantity-minus');
    const quantityPlusBtns = document.querySelectorAll('.quantity-plus');

    quantityMinusBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const input = this.nextElementSibling;
            let value = parseInt(input.value);
            if (value > 1) {
                value--;
                input.value = value;
                
                // If on cart page, update the cart
                if (document.querySelector('.cart-table')) {
                    const productId = this.closest('tr').dataset.productId;
                    updateCartQuantity(productId, value);
                }
            }
        });
    });

    quantityPlusBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const input = this.previousElementSibling;
            let value = parseInt(input.value);
            value++;
            input.value = value;
            
            // If on cart page, update the cart
            if (document.querySelector('.cart-table')) {
                const productId = this.closest('tr').dataset.productId;
                updateCartQuantity(productId, value);
            }
        });
    });

    // Cart Quantity Update via AJAX
    function updateCartQuantity(productId, quantity) {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'update_cart.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (this.status === 200) {
                try {
                    const response = JSON.parse(this.responseText);
                    if (response.success) {
                        // Update subtotal
                        document.querySelector(`tr[data-product-id="${productId}"] .cart-subtotal`).textContent = '₦' + response.subtotal;
                        
                        // Update cart totals
                        document.querySelector('.summary-subtotal').textContent = '₦' + response.cartSubtotal;
                        document.querySelector('.summary-total').textContent = '₦' + response.cartTotal;
                        
                        // Update cart count in header
                        if (document.querySelector('.cart-count')) {
                            document.querySelector('.cart-count').textContent = response.cartCount;
                        }
                    }
                } catch (e) {
                    console.error('Error parsing JSON response:', e);
                }
            }
        };
        xhr.send(`product_id=${productId}&quantity=${quantity}`);
    }

    // Remove item from cart
    const removeButtons = document.querySelectorAll('.cart-remove');
    removeButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const productId = this.closest('tr').dataset.productId;
            removeCartItem(productId);
        });
    });

    function removeCartItem(productId) {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'remove_from_cart.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (this.status === 200) {
                try {
                    const response = JSON.parse(this.responseText);
                    if (response.success) {
                        // Remove the row from the table
                        document.querySelector(`tr[data-product-id="${productId}"]`).remove();
                        
                        // Update cart totals
                        document.querySelector('.summary-subtotal').textContent = '₦' + response.cartSubtotal;
                        document.querySelector('.summary-total').textContent = '₦' + response.cartTotal;
                        
                        // Update cart count in header
                        if (document.querySelector('.cart-count')) {
                            document.querySelector('.cart-count').textContent = response.cartCount;
                        }
                        
                        // If cart is empty, show empty cart message
                        if (response.cartCount === 0) {
                            document.querySelector('.cart-table').style.display = 'none';
                            document.querySelector('.cart-summary').style.display = 'none';
                            
                            const emptyCartDiv = document.createElement('div');
                            emptyCartDiv.className = 'empty-cart';
                            emptyCartDiv.innerHTML = `
                                <i class="fas fa-shopping-cart"></i>
                                <p>Your cart is empty</p>
                                <a href="products.php" class="btn">Continue Shopping</a>
                            `;
                            document.querySelector('.cart-container').appendChild(emptyCartDiv);
                        }
                    }
                } catch (e) {
                    console.error('Error parsing JSON response:', e);
                }
            }
        };
        xhr.send(`product_id=${productId}`);
    }

    // Save cart functionality
    const saveCartBtn = document.querySelector('#save-cart-btn');
    if (saveCartBtn) {
        saveCartBtn.addEventListener('click', function() {
            const cartName = prompt('Enter a name for this cart:');
            if (cartName) {
                saveCart(cartName);
            }
        });
    }

    function saveCart(cartName) {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'save_cart.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (this.status === 200) {
                try {
                    const response = JSON.parse(this.responseText);
                    if (response.success) {
                        alert('Cart saved successfully!');
                    } else {
                        alert('Error saving cart: ' + response.message);
                    }
                } catch (e) {
                    console.error('Error parsing JSON response:', e);
                }
            }
        };
        xhr.send(`cart_name=${encodeURIComponent(cartName)}`);
    }

    // Load saved cart functionality
    const loadCartBtns = document.querySelectorAll('.load-cart-btn');
    loadCartBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const cartId = this.dataset.cartId;
            loadCart(cartId);
        });
    });

    function loadCart(cartId) {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'load_cart.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (this.status === 200) {
                try {
                    const response = JSON.parse(this.responseText);
                    if (response.success) {
                        window.location.href = 'cart.php';
                    } else {
                        alert('Error loading cart: ' + response.message);
                    }
                } catch (e) {
                    console.error('Error parsing JSON response:', e);
                }
            }
        };
        xhr.send(`cart_id=${cartId}`);
    }

    // Delete saved cart functionality
    const deleteCartBtns = document.querySelectorAll('.delete-cart-btn');
    deleteCartBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            if (confirm('Are you sure you want to delete this saved cart?')) {
                const cartId = this.dataset.cartId;
                deleteCart(cartId);
            }
        });
    });

    function deleteCart(cartId) {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'delete_cart.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (this.status === 200) {
                try {
                    const response = JSON.parse(this.responseText);
                    if (response.success) {
                        document.querySelector(`tr[data-cart-id="${cartId}"]`).remove();
                    } else {
                        alert('Error deleting cart: ' + response.message);
                    }
                } catch (e) {
                    console.error('Error parsing JSON response:', e);
                }
            }
        };
        xhr.send(`cart_id=${cartId}`);
    }

    // Payment confirmation
    const paymentForm = document.querySelector('#payment-form');
    if (paymentForm) {
        paymentForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Simulate payment processing
            const loadingBtn = document.querySelector('#payment-btn');
            loadingBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            loadingBtn.disabled = true;
            
            setTimeout(function() {
                window.location.href = 'order_confirmation.php?order_id=' + paymentForm.dataset.orderId;
            }, 2000);
        });
    }

    // Admin order status update
    const statusUpdateBtns = document.querySelectorAll('.status-update-btn');
    statusUpdateBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const orderId = this.dataset.orderId;
            const status = this.dataset.status;
            updateOrderStatus(orderId, status);
        });
    });

    function updateOrderStatus(orderId, status) {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'update_order_status.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (this.status === 200) {
                try {
                    const response = JSON.parse(this.responseText);
                    if (response.success) {
                        // Update status display
                        const statusCell = document.querySelector(`tr[data-order-id="${orderId}"] .order-status`);
                        statusCell.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                        
                        // Update status class
                        statusCell.className = 'order-status status status-' + status;
                        
                        alert('Order status updated successfully!');
                    } else {
                        alert('Error updating order status: ' + response.message);
                    }
                } catch (e) {
                    console.error('Error parsing JSON response:', e);
                }
            }
        };
        xhr.send(`order_id=${orderId}&status=${status}`);
    }

    // Admin payment status update
    const paymentStatusBtns = document.querySelectorAll('.payment-status-btn');
    paymentStatusBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const orderId = this.dataset.orderId;
            const status = this.dataset.status;
            updatePaymentStatus(orderId, status);
        });
    });

    function updatePaymentStatus(orderId, status) {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'update_payment_status.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (this.status === 200) {
                try {
                    const response = JSON.parse(this.responseText);
                    if (response.success) {
                        // Update status display
                        const statusCell = document.querySelector(`tr[data-order-id="${orderId}"] .payment-status`);
                        statusCell.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                        
                        // Update status class
                        statusCell.className = 'payment-status status status-' + status;
                        
                        alert('Payment status updated successfully!');
                    } else {
                        alert('Error updating payment status: ' + response.message);
                    }
                } catch (e) {
                    console.error('Error parsing JSON response:', e);
                }
            }
        };
        xhr.send(`order_id=${orderId}&status=${status}`);
    }

    // Product image preview
    const productImages = document.querySelectorAll('.product-image img');
    productImages.forEach(img => {
        img.addEventListener('click', function() {
            const modal = document.createElement('div');
            modal.className = 'image-modal';
            modal.innerHTML = `
                <div class="modal-content">
                    <span class="close-modal">&times;</span>
                    <img src="${this.src}" alt="Product Image">
                </div>
            `;
            document.body.appendChild(modal);
            
            // Close modal on click
            modal.querySelector('.close-modal').addEventListener('click', function() {
                modal.remove();
            });
            
            // Close modal when clicking outside
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.remove();
                }
            });
        });
    });

    // Add to cart animation
    const addToCartBtns = document.querySelectorAll('.add-to-cart-btn');
    addToCartBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            // Create animation element
            const productCard = this.closest('.product-card');
            const productImg = productCard.querySelector('.product-image img');
            
            const imgClone = document.createElement('img');
            imgClone.src = productImg.src;
            imgClone.className = 'cart-animation';
            imgClone.style.position = 'fixed';
            
            // Get positions
            const imgRect = productImg.getBoundingClientRect();
            const cartIcon = document.querySelector('.fa-shopping-cart');
            const cartRect = cartIcon.getBoundingClientRect();
            
            // Set initial position
            imgClone.style.width = imgRect.width + 'px';
            imgClone.style.height = imgRect.height + 'px';
            imgClone.style.top = imgRect.top + 'px';
            imgClone.style.left = imgRect.left + 'px';
            
            document.body.appendChild(imgClone);
            
            // Animate to cart
            setTimeout(() => {
                imgClone.style.transition = 'all 0.8s ease-in-out';
                imgClone.style.width = '30px';
                imgClone.style.height = '30px';
                imgClone.style.top = cartRect.top + 'px';
                imgClone.style.left = cartRect.left + 'px';
                imgClone.style.opacity = '0.5';
            }, 10);
            
            // Remove after animation
            setTimeout(() => {
                imgClone.remove();
                
                // Update cart count
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = parseInt(cartCount.textContent || 0) + 1;
                    cartCount.style.animation = 'cartBump 0.3s ease-in-out';
                    setTimeout(() => {
                        cartCount.style.animation = '';
                    }, 300);
                }
            }, 800);
        });
    });
});

// Testimonial Slider
let testimonialIndex = 0;
function showTestimonials() {
    const testimonials = document.querySelectorAll('.testimonial');
    if (testimonials.length === 0) return;
    
    testimonials.forEach(testimonial => {
        testimonial.style.display = 'none';
    });
    
    testimonialIndex++;
    if (testimonialIndex > testimonials.length) {
        testimonialIndex = 1;
    }
    
    testimonials[testimonialIndex - 1].style.display = 'block';
    setTimeout(showTestimonials, 5000); // Change testimonial every 5 seconds
}

// Start testimonial slider when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    showTestimonials();
});