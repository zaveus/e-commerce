let updatingCart = false;

async function updateCart(bookId, action) {

    if (updatingCart) return;

    updatingCart = true;

    try {
        const csrfToken = document
            .querySelector('meta[name="csrf-token"]')
            .content;

        const response = await fetch("api/cart.php", {
            method: "POST",
            body: new URLSearchParams({
                book_id: bookId,
                action: action,
                csrf_token: csrfToken
            })
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            alert(data.message || "Unable to update cart.");
            return;
        }

        // Update homepage cart counter
        const cartCount = document.getElementById("cart-count");

        if (cartCount) {
            cartCount.textContent = data.count;
        }

        // Update shopping cart page
        updateCartDisplay(data.cart);

    } catch (error) {

        console.error(error);
        alert("Something went wrong.");

    } finally {

        updatingCart = false;

    }
}

function updateCartDisplay(cart) {

    const items = document.querySelectorAll(".cart-item");

    let subtotal = 0;

    items.forEach(item => {

        const bookId = item.dataset.bookId;
        const priceCents = Number(item.dataset.priceCents);
        const quantity = cart[bookId] ?? 0;

        // Remove item from HTML if quantity is zero
        if (quantity === 0) {
            item.remove();
            return;
        }
        
        const checkoutButton = document.getElementById("checkout-button");

        // Calculate individual item total
        const itemTotal = priceCents * quantity;

        // Update quantity
        item.querySelector(".cart-quantity").textContent =
            quantity;

        // Update individual total
        item.querySelector(".cart-item-total").textContent =
            (itemTotal / 100).toFixed(2);

        subtotal += itemTotal;

    });

    // Update subtotal
    const subtotalElement =
        document.getElementById("cart-subtotal");

    if (subtotalElement) {
        subtotalElement.textContent =
            (subtotal / 100).toFixed(2);
    }

    // Update tax and total
    const taxRate = 0.06625;
    const tax = Math.round(subtotal * taxRate);
    const total = subtotal + tax;

    const taxElement = document.getElementById("cart-tax");
    const totalElement = document.getElementById("cart-total");

    if (taxElement) {
        taxElement.textContent = (tax / 100).toFixed(2);
    }

    if (totalElement) {
        totalElement.textContent = (total / 100).toFixed(2);
    }

    // Check whether the cart is empty
    const isCartEmpty =
        document.querySelectorAll(".cart-item").length === 0;

    // Display empty cart message
    const emptyMessage =
        document.getElementById("empty-cart-message");

    if (emptyMessage) {
        emptyMessage.hidden = !isCartEmpty;
    }

    // Hide checkout button when cart is empty
    const checkoutButton =
        document.getElementById("checkout-button");

    if (checkoutButton) {
        checkoutButton.hidden = isCartEmpty;
    }
}