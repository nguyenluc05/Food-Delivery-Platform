<?php
session_start();
header('Content-Type: text/html; charset=utf-8');

require_once 'includes/db_connect.php'; // Kết nối CSDL

// Lấy thông tin người dùng để điền vào form
$user_full_name = ''; // Khởi tạo biến này rỗng
$user_phone = '';
$user_address = '';

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    // Sửa lỗi: Chỉ truy vấn các cột chắc chắn tồn tại
    $sql_user_info = "SELECT phone, address FROM users WHERE id = ?";
    $stmt_user_info = $conn->prepare($sql_user_info);
    $stmt_user_info->bind_param("i", $user_id);
    $stmt_user_info->execute();
    $result_user_info = $stmt_user_info->get_result();
    $user_info = $result_user_info->fetch_assoc();

    if ($user_info) {
        // Tên người dùng sẽ không được tự động điền
        $user_phone = htmlspecialchars($user_info['phone']);
        $user_address = htmlspecialchars($user_info['address']);
    }
    $stmt_user_info->close();
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'checkout') {
    if (!isset($_SESSION['user_id'])) {
        ob_clean(); // Xóa bất kỳ đầu ra trước đó
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Please log in to continue.']);
        exit;
    }

    $user_id        = $_SESSION['user_id'];
    $full_name      = $_POST['full_name'] ?? '';
    $phone_number   = $_POST['phone_number'] ?? '';
    $delivery_addr  = $_POST['address'] ?? '';
    $notes          = $_POST['notes'] ?? '';
    $order_details  = $_POST['order_details'] ?? '';
    $total_amount   = floatval($_POST['total'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? 'Cash on Delivery';

    // Kiểm tra dữ liệu
    if (empty($full_name) || empty($phone_number) || empty($delivery_addr) || empty($order_details) || $total_amount <= 0) {
        ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
        exit;
    }

    // Thêm đơn hàng vào database
    $sql = "INSERT INTO orders (user_id, full_name, phone_number, delivery_address, notes, total_amount, payment_method, order_details, order_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        error_log("Prepare failed: " . $conn->error);
        ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Database prepare error.']);
        exit;
    }
    $stmt->bind_param("issssdss",
        $user_id,
        $full_name,
        $phone_number,
        $delivery_addr,
        $notes,
        $total_amount,
        $payment_method,
        $order_details
    );

    ob_clean(); // Xóa bất kỳ đầu ra trước đó
    header('Content-Type: application/json; charset=utf-8');
    if ($stmt->execute()) {
        // Cập nhật thông tin phone và address của người dùng trong bảng users
        $sql_update_user = "UPDATE users SET phone=?, address=? WHERE id=?";
        $stmt_update_user = $conn->prepare($sql_update_user);
        if ($stmt_update_user === false) {
            error_log("Prepare failed to update user profile: " . $conn->error);
        } else {
            $stmt_update_user->bind_param("ssi", $phone_number, $delivery_addr, $user_id);
            if (!$stmt_update_user->execute()) {
                error_log("Failed to update user profile for user_id: $user_id - Error: " . $conn->error);
            }
            $stmt_update_user->close();
        }

        error_log("Order inserted successfully for user_id: $user_id");
        echo json_encode(['success' => true, 'message' => 'Order placed successfully!']);
    } else {
        error_log("Failed to insert order for user_id: $user_id - Error: " . $conn->error);
        echo json_encode(['success' => false, 'message' => 'Failed to place order.']);
    }

    $stmt->close();
    $conn->close();
    exit; // Thoát ngay để không gửi nội dung HTML
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart - Food Delivery</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        :root {
            --primary-color: #f97316; 
            --secondary-color: #1f2937; 
            --text-color: #4b5563;
            --bg-light: #f3f4f6; 
            --bg-white: #ffffff;
            --shadow-subtle: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-light);
            color: var(--secondary-color);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Custom styling for components */
        .card {
            background-color: var(--bg-white);
            padding: 1.5rem;
            border-radius: 1rem;
            box-shadow: var(--shadow-subtle);
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 9999px; /* full rounded */
            font-weight: 600;
            transition: all 0.3s ease;
            text-align: center;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: var(--bg-white);
        }

        .btn-primary:hover {
            background-color: #ea580c; /* Tailwind's orange-600 */
        }
        
        .btn-danger {
            background-color: transparent;
            color: #ef4444; /* Tailwind's red-500 */
            border: 2px solid #ef4444;
        }
        
        .btn-danger:hover {
            background-color: #ef4444;
            color: var(--bg-white);
        }

        /* Modal for custom alerts */
        .modal {
            position: fixed;
            z-index: 1001;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
            display: none;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .modal.show {
            display: flex;
            opacity: 1;
        }

        .modal-content {
            background-color: var(--bg-white);
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: var(--shadow-subtle);
            max-width: 400px;
            width: 90%;
            text-align: center;
        }
        
        /* Animation for success icon */
        @keyframes drawCircle {
            0% { stroke-dashoffset: 282.783; }
            100% { stroke-dashoffset: 0; }
        }
        @keyframes drawTick {
            0% { stroke-dashoffset: -100; }
            100% { stroke-dashoffset: 0; }
        }
        @keyframes bounceIn {
            0% { transform: scale(0); opacity: 0; }
            60% { transform: scale(1.1); opacity: 1; }
            100% { transform: scale(1); }
        }

        /* Updated styles for Order Details */
        .order-details-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 0.75rem;
        }
        .order-details-table th,
        .order-details-table td {
            padding: 1rem;
            text-align: left;
            background-color: var(--bg-white);
            transition: background-color 0.3s ease;
        }
        .order-details-table th {
            font-weight: 600;
            color: var(--secondary-color);
            border-bottom: 3px solid var(--primary-color);
        }
        .order-details-table td {
            color: var(--text-color);
            vertical-align: middle;
        }
        .order-details-table tr:hover td {
            background-color: #f9fafb; /* Light gray hover effect */
        }
        .order-details-table tr:first-child th {
            border-top-left-radius: 0.75rem;
            border-top-right-radius: 0.75rem;
        }
        .order-details-table tr:last-child td {
            border-bottom-left-radius: 0.75rem;
            border-bottom-right-radius: 0.75rem;
        }
        .quantity-btn {
            width: 2rem;
            height: 2rem;
            border: 1px solid #d1d5db;
            background-color: #fff;
            border-radius: 0.25rem;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .quantity-btn:hover {
            background-color: #f3f4f6;
        }
        .quantity-display {
            width: 3rem;
            text-align: center;
            border: 1px solid #d1d5db;
            border-left: none;
            border-right: none;
            padding: 0.25rem;
        }
    </style>
</head>
<body class="font-sans antialiased text-gray-800">

    <header class="bg-white shadow-sm sticky top-0 z-50">
        <div class="container mx-auto px-4 py-4 flex justify-between items-center">
            <a href="index.php" class="text-3xl font-extrabold text-orange-500">Food Delivery</a>
            <nav class="hidden md:flex space-x-6">
                <a href="index.php" class="text-secondary-color hover:text-primary-color transition">Home</a>
                <a href="about.php" class="about">About Us</a>
            </nav>
           
        </div>
    </header>

    <main class="flex-grow py-8 md:py-12">
        <div class="container mx-auto px-4">
            <h1 class="text-4xl md:text-5xl font-extrabold text-center mb-8 text-orange-500">My Cart</h1>
            
            <div class="lg:grid lg:grid-cols-2 lg:gap-8">
                <div class="mb-8 lg:mb-0">
                    <div class="card p-6">
                        <h2 class="text-2xl font-bold mb-6 text-secondary-color">Order Details</h2>
                        <div id="cart-list"></div>
                    </div>
                </div>

                <div>
                    <div class="card p-6 mb-6">
                        <h2 class="text-2xl font-bold mb-4 text-secondary-color">Delivery Information</h2>
                        <div class="form-group">
                            <label for="full-name" class="block text-gray-700 font-medium mb-2">Full Name (Required):</label>
                            <input type="text" id="full-name" name="full_name" placeholder="Enter your full name" class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-color transition" value="<?= $user_full_name ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="phone-number" class="block text-gray-700 font-medium mb-2">Phone Number (Required):</label>
                            <input type="tel" id="phone-number" name="phone_number" placeholder="Enter your phone number" class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-color transition" value="<?= $user_phone ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="delivery-address" class="block text-gray-700 font-medium mb-2">Delivery Address (Required):</label>
                            <input type="text" id="delivery-address" name="delivery_address" placeholder="Enter your address" class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-color transition" value="<?= $user_address ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="notes" class="block text-gray-700 font-medium mb-2">Notes:</label>
                            <textarea id="notes" name="notes" placeholder="e.g., Deliver during business hours, call before arriving..." class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-color transition"></textarea>
                        </div>
                        <input type="hidden" id="total_amount" name="total_amount">
                        <input type="hidden" id="order_details" name="order_details">
                    </div>

                    <div class="card p-6 mb-6">
                        <h2 class="text-2xl font-bold mb-4 text-secondary-color">Payment Method</h2>
                        <div class="flex flex-col space-y-3">
                            <label class="flex items-center space-x-3 cursor-pointer">
                                <input type="radio" id="cash-on-delivery" name="payment-method-radio" value="Cash on Delivery" checked class="form-radio h-5 w-5 text-primary-color focus:ring-primary-color">
                                <span class="text-lg text-gray-700">Cash on Delivery</span>
                            </label>
                            <label class="flex items-center space-x-3 cursor-pointer">
                                <input type="radio" id="momo-payment" name="payment-method-radio" value="Momo Payment" class="form-radio h-5 w-5 text-primary-color focus:ring-primary-color">
                                <span class="text-lg text-gray-700">Momo Payment</span>
                            </label>
                            <label class="flex items-center space-x-3 cursor-pointer">
                                <input type="radio" id="card-online" name="payment-method-radio" value="Credit Card (Online)" class="form-radio h-5 w-5 text-primary-color focus:ring-primary-color">
                                <span class="text-lg text-gray-700">Credit Card (Online)</span>
                            </label>
                        </div>
                        
                        <div id="momo-payment-form" class="mt-6 hidden text-center">
                            <h3 class="text-xl font-bold mb-3">Scan to Pay with Momo</h3>
                            <p class="text-gray-600 mb-4">Please scan the QR code below to complete your payment.</p>
                            <img src="images/ma qr.jpg" alt="Momo QR Code" class="mx-auto w-48 h-48 border border-gray-200 rounded-lg p-2">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card p-6 mt-8">
                <div class="flex items-center gap-4 mb-4">
                    <div class="relative w-12 h-12 flex items-center justify-center">
                        <svg id="shipper-icon" class="h-10 w-10 text-primary-color transition-opacity duration-500 opacity-100" viewBox="0 0 24 24" fill="currentColor">
                             <path d="M12 2C9.243 2 7 4.243 7 7c0 2.134 1.401 4.562 3.824 7.64L12 17.58l1.176-1.94c2.423-3.078 3.824-5.506 3.824-7.64C17 4.243 14.757 2 12 2zm0 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm-7 11h14c.552 0 1-.448 1-1s-.448-1-1-1H5c-.552 0-1 .448-1 1s.448 1 1 1zm.996-3h12.008c.55 0 .996-.446.996-.994V16c0-.55-.446-.996-.996-.996H5.996C5.446 15 5 15.446 5 15.996v.01c0 .55.446.996.996.996zM17 18a1 1 0 1 0 0 2 1 1 0 0 0 0-2zm-10 0a1 1 0 1 0 0 2 1 1 0 0 0 0-2z"/>
                        </svg>
                        <svg id="checkmark-icon" class="absolute h-10 w-10 text-primary-color transition-opacity duration-500 opacity-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 6L9 17L4 12"></path>
                        </svg>
                    </div>
                    <h2 class="text-3xl font-extrabold text-secondary-color">Track Your Order</h2>
                </div>
                <div id="map" class="h-80 w-full rounded-xl mb-4"></div>
                <div class="text-center">
                    <p id="delivery-status" class="text-xl md:text-2xl font-semibold text-gray-600 mt-4">Status: Waiting for driver</p>
                </div>
            </div>

            <div class="button-group">
                <button class="btn btn-primary text-xl" id="checkout-button" onclick="proceedToCheckout()">
                    <span id="button-text">Proceed to Checkout</span>
                    <svg id="loading-spinner" class="animate-spin h-6 w-6 text-white hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </button>
                <button class="btn btn-danger text-xl" onclick="clearCart()">Clear Cart</button>
            </div>
        </div>
    </main>

    <footer class="bg-white border-t border-gray-200 text-center py-6 mt-12">
        <div class="container mx-auto px-4">
            <p class="text-gray-600">&copy; 2025 Food Delivery. All rights reserved. Map data © <a href="https://www.openstreetmap.org/copyright" class="text-primary-color hover:underline">OpenStreetMap</a></p>
        </div>
    </footer>

    <div id="custom-modal" class="modal">
        <div class="modal-content">
            <div id="modal-success-icon" class="hidden">
                <svg class="w-20 h-20 mx-auto mb-4" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="50" cy="50" r="45" stroke="#f97316" stroke-width="10" stroke-dasharray="282.783" stroke-dashoffset="282.783" style="animation: drawCircle 0.6s cubic-bezier(0.65, 0, 0.45, 1) forwards;"/>
                    <path d="M25 50 L45 70 L75 30" stroke="#f97316" stroke-width="10" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="100" stroke-dashoffset="-100" style="animation: drawTick 0.6s 0.3s cubic-bezier(0.65, 0, 0.45, 1) forwards;"/>
                </svg>
            </div>
            <h3 id="modal-title" class="text-2xl font-bold mb-2"></h3>
            <p id="modal-message" class="text-gray-700 mb-6"></p>
            <button class="btn btn-primary w-full" onclick="closeModal()">OK</button>
        </div>
    </div>

    <script>
        // Global variables
        let map = null;
        let marker = null;
        let trackingInterval = null;
        const hcmCityCoordinates = [10.7769, 106.7009]; // Simulated Ho Chi Minh City coordinates
        const mapElement = document.getElementById('map');

        // Get DOM elements
        const cartList = document.getElementById('cart-list');
        const deliveryAddressInput = document.getElementById('delivery-address');
        const deliveryStatus = document.getElementById('delivery-status');
        const checkoutButton = document.getElementById('checkout-button');
        const buttonText = document.getElementById('button-text');
        const loadingSpinner = document.getElementById('loading-spinner');
        const fullNameInput = document.getElementById('full-name');
        const phoneNumberInput = document.getElementById('phone-number');
        const notesInput = document.getElementById('notes');
        const paymentMethodSelect = document.getElementById('payment-method');
        const totalAmountInput = document.getElementById('total_amount');
        const orderDetailsInput = document.getElementById('order_details');
        const momoPaymentRadio = document.getElementById('momo-payment');
        const cashOnDeliveryRadio = document.getElementById('cash-on-delivery');
        const cardOnlineRadio = document.getElementById('card-online');
        const momoPaymentForm = document.getElementById('momo-payment-form');
        const shipperIcon = document.getElementById('shipper-icon');
        const checkmarkIcon = document.getElementById('checkmark-icon');

        /**
         * Toggles the visibility of the Momo payment form.
         */
        function toggleOnlinePaymentForm() {
            if (momoPaymentRadio && momoPaymentForm) {
                if (momoPaymentRadio.checked) {
                    momoPaymentForm.classList.remove('hidden');
                    if (paymentMethodSelect) paymentMethodSelect.value = 'Momo Payment';
                } else {
                    momoPaymentForm.classList.add('hidden');
                    if (paymentMethodSelect) paymentMethodSelect.value = document.querySelector('input[name="payment-method-radio"]:checked')?.value || 'Cash on Delivery';
                }
            }
        }

        /**
         * Simulates a payment gateway API call with a delay.
         * @returns {Promise<boolean>} A promise that resolves to true after a delay.
         */
        function fakeOnlinePayment() {
            return new Promise(resolve => {
                setTimeout(() => {
                    resolve(true);
                }, 2000); // Simulate a 2-second API call
            });
        }

        // Add event listeners for the payment method radio buttons
        if (momoPaymentRadio) momoPaymentRadio.addEventListener('change', toggleOnlinePaymentForm);
        if (cashOnDeliveryRadio) cashOnDeliveryRadio.addEventListener('change', toggleOnlinePaymentForm);
        if (cardOnlineRadio) cardOnlineRadio.addEventListener('change', toggleOnlinePaymentForm);

        /**
         * Displays the list of products in the cart.
         * Fetches data from sessionStorage and updates the UI.
         */
        function renderCart() {
            let cart = [];
            try {
                const cartData = sessionStorage.getItem('cart');
                if (cartData) {
                    cart = JSON.parse(cartData);
                    if (!Array.isArray(cart)) throw new Error('Cart is not an array');
                }
            } catch (e) {
                console.error("Error parsing cart:", e);
                cart = [];
                sessionStorage.setItem('cart', JSON.stringify(cart));
            }

            let total = 0;
            if (cartList) cartList.innerHTML = '';

            if (cart.length === 0) {
                if (cartList) cartList.innerHTML = '<p class="text-center py-5 text-gray-500">Your cart is empty.</p>';
                if (totalAmountInput) totalAmountInput.value = '';
                if (orderDetailsInput) orderDetailsInput.value = '';
                if (document.getElementById('cart-total-display')) document.getElementById('cart-total-display').textContent = '$0.00';
            } else {
                const table = document.createElement('table');
                table.className = 'order-details-table';
                table.innerHTML = `
                    <tr>
                        <th>Item Name</th>
                        <th>Quantity</th>
                        <th>Total amount($)</th>
                        <th>Delete Item</th>
                    </tr>
                `;

                cart.forEach((item, index) => {
                    const itemName = item.name || 'Unnamed Product';
                    const itemPrice = item.price || 0;
                    let itemQuantity = item.quantity || 1;
                    const subtotal = (itemPrice * itemQuantity).toFixed(2);
                    total += itemPrice * itemQuantity;

                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td class="font-medium">${itemName}</td>
                        <td class="text-center">
                            <button class="quantity-btn" onclick="updateQuantity(${index}, ${itemQuantity - 1})">-</button>
                            <span class="quantity-display">${itemQuantity}</span>
                            <button class="quantity-btn" onclick="updateQuantity(${index}, ${itemQuantity + 1})">+</button>
                        </td>
                        <td class="text-right font-semibold">$${subtotal}</td>
                        <td>
                            <button class="text-red-500 hover:text-red-700 transition" onclick="removeItem(${index})">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </td>
                    `;
                    table.appendChild(row);
                });

                if (cartList) cartList.appendChild(table);
                if (document.getElementById('cart-total-display')) document.getElementById('cart-total-display').textContent = `$${total.toFixed(2)}`;
                if (totalAmountInput) totalAmountInput.value = total.toFixed(2);
                if (orderDetailsInput) orderDetailsInput.value = JSON.stringify(cart);
            }

            sessionStorage.setItem('total', total);

            // Retrieve saved values from sessionStorage
            if (deliveryAddressInput && sessionStorage.getItem('delivery_address')) deliveryAddressInput.value = sessionStorage.getItem('delivery_address');
            if (fullNameInput && sessionStorage.getItem('full_name')) fullNameInput.value = sessionStorage.getItem('full_name');
            if (phoneNumberInput && sessionStorage.getItem('phone_number')) phoneNumberInput.value = sessionStorage.getItem('phone_number');
            if (notesInput && sessionStorage.getItem('notes')) notesInput.value = sessionStorage.getItem('notes');
        }

        /**
         * Updates the quantity of a product in the cart.
         * @param {number} index Index of the product.
         * @param {number} newQuantity New quantity.
         */
        function updateQuantity(index, newQuantity) {
            let cart = JSON.parse(sessionStorage.getItem('cart') || '[]');
            if (newQuantity <= 0) {
                cart.splice(index, 1);
            } else {
                cart[index].quantity = newQuantity;
            }
            sessionStorage.setItem('cart', JSON.stringify(cart));
            renderCart();
        }

        /**
         * Removes a product from the cart by index.
         * @param {number} index Index of the product to remove.
         */
        function removeItem(index) {
            let cart = JSON.parse(sessionStorage.getItem('cart') || '[]');
            cart.splice(index, 1);
            sessionStorage.setItem('cart', JSON.stringify(cart));
            renderCart();
        }

        /**
         * Clears the entire cart and resets the state.
         */
        function clearCart() {
            sessionStorage.removeItem('cart');
            sessionStorage.removeItem('total');
            sessionStorage.removeItem('delivery_address');
            sessionStorage.removeItem('full_name');
            sessionStorage.removeItem('phone_number');
            sessionStorage.removeItem('notes');
            
            if (deliveryAddressInput) deliveryAddressInput.value = '';
            if (fullNameInput) fullNameInput.value = '';
            if (phoneNumberInput) phoneNumberInput.value = '';
            if (notesInput) notesInput.value = '';
            
            renderCart();
            stopTracking();
            showModal('Cart Cleared', 'Your cart has been emptied.');
        }

        /**
         * Displays the custom modal.
         * @param {string} title Modal title.
         * @param {string} message Modal content.
         * @param {boolean} showSuccessIcon Whether to show the success icon.
         */
        function showModal(title, message, showSuccessIcon = false) {
            const modalTitle = document.getElementById('modal-title');
            const modalMessage = document.getElementById('modal-message');
            const modalSuccessIcon = document.getElementById('modal-success-icon');
            const modal = document.getElementById('custom-modal');

            if (!modalTitle || !modalMessage || !modalSuccessIcon || !modal) {
                console.error('Modal elements not found in DOM');
                return;
            }

            modalTitle.textContent = title;
            modalMessage.textContent = message;
            if (showSuccessIcon) {
                modalSuccessIcon.classList.remove('hidden');
                modalSuccessIcon.style.animation = 'none';
                void modalSuccessIcon.offsetWidth; // Trigger reflow
                modalSuccessIcon.style.animation = null;
            } else {
                modalSuccessIcon.classList.add('hidden');
            }
            modal.classList.add('show');
        }

        function closeModal() {
            const modal = document.getElementById('custom-modal');
            if (modal) modal.classList.remove('show');
        }

        async function proceedToCheckout() {
            const address = deliveryAddressInput ? deliveryAddressInput.value.trim() : '';
            const fullName = fullNameInput ? fullNameInput.value.trim() : '';
            const phoneNumber = phoneNumberInput ? phoneNumberInput.value.trim() : '';
            const notes = notesInput ? notesInput.value.trim() : '';

            if (!fullName || !phoneNumber || !address) {
                showModal('Notice', 'Please fill in the full name, phone number, and delivery address.');
                return;
            }

            const cart = JSON.parse(sessionStorage.getItem('cart') || '[]');
            if (cart.length === 0) {
                showModal('Notice', 'Your cart is empty. Please add items before checking out.');
                return;
            }

            const selectedPaymentMethod = paymentMethodSelect ? paymentMethodSelect.value : 'Cash on Delivery';
            if (selectedPaymentMethod === 'Momo Payment' && checkoutButton && buttonText && loadingSpinner) {
                checkoutButton.disabled = true;
                buttonText.textContent = 'Processing...';
                loadingSpinner.classList.remove('hidden');
                await fakeOnlinePayment();
            }

            const total = parseFloat(sessionStorage.getItem('total') || '0');

            const formData = new FormData();
            formData.append('action', 'checkout');
            formData.append('user_id', <?php echo isset($_SESSION['user_id']) ? json_encode($_SESSION['user_id']) : 'null'; ?>);
            formData.append('order_details', JSON.stringify(cart));
            formData.append('address', address);
            formData.append('full_name', fullName);
            formData.append('phone_number', phoneNumber);
            formData.append('notes', notes);
            formData.append('total', total);
            formData.append('payment_method', selectedPaymentMethod);

            try {
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                });
                const text = await response.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    console.error('Invalid JSON response from cart.php:', text);
                    showModal('Error', 'Server returned invalid data.');
                    return;
                }

                if (data.success) {
                    showModal('Checkout Successful', 'Đơn hàng của bạn đã được đặt thành công', true);
                    sessionStorage.setItem('order_status', 'in_transit');

                    const orderDetails = {
                        fullName: fullName,
                        phoneNumber: phoneNumber,
                        address: address,
                        notes: notes,
                        total: total,
                        paymentMethod: selectedPaymentMethod,
                        cart: cart
                    };
                    sessionStorage.setItem('order_details', JSON.stringify(orderDetails));

                    if (deliveryAddressInput) deliveryAddressInput.value = '';
                    if (fullNameInput) fullNameInput.value = '';
                    if (phoneNumberInput) phoneNumberInput.value = '';
                    if (notesInput) notesInput.value = '';
                    sessionStorage.removeItem('delivery_address');
                    sessionStorage.removeItem('full_name');
                    sessionStorage.removeItem('phone_number');
                    sessionStorage.removeItem('notes');
                    sessionStorage.removeItem('cart');
                    sessionStorage.removeItem('total');
                    renderCart();
                    startTracking();

                    fetch('profile.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'save_profile',
                            user_id: <?php echo isset($_SESSION['user_id']) ? json_encode($_SESSION['user_id']) : 'null'; ?>,
                            order_details: orderDetails
                        })
                    }).catch(error => console.error('Error saving profile:', error.message));
                } else {
                    showModal('Error', 'Error during checkout: ' + (data.message || 'Unknown error'));
                }
            } catch (error) {
                showModal('Error', 'An error occurred: ' + error.message);
            } finally {
                if (checkoutButton && buttonText && loadingSpinner) {
                    checkoutButton.disabled = false;
                    buttonText.textContent = 'Proceed to Checkout';
                    loadingSpinner.classList.add('hidden');
                }
            }
        }

        /**
         * Initializes the Leaflet map.
         */
        function initMap() {
            if (!mapElement || map) return;
            map = L.map('map').setView(hcmCityCoordinates, 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);
            marker = L.marker(hcmCityCoordinates).addTo(map)
                .bindPopup('Driver Location')
                .openPopup();
        }

        /**
         * Starts the simulated driver tracking.
         */
        function startTracking() {
            if (!map) initMap();
            if (trackingInterval) clearInterval(trackingInterval);

            if (shipperIcon) shipperIcon.style.opacity = '1';
            if (checkmarkIcon) checkmarkIcon.style.opacity = '0';

            let count = 0;
            const maxCount = 6;
            trackingInterval = setInterval(() => {
                count++;
                if (count > maxCount) {
                    stopTracking();
                    if (deliveryStatus) deliveryStatus.innerHTML = '<span class="text-xl md:text-2xl font-extrabold text-green-600">Delivered successfully!</span>';
                    if (shipperIcon) shipperIcon.style.opacity = '0';
                    if (checkmarkIcon) checkmarkIcon.style.opacity = '1';
                    sessionStorage.removeItem('order_status');
                    return;
                }
                const newLat = hcmCityCoordinates[0] + (Math.random() - 0.5) * 0.01;
                const newLng = hcmCityCoordinates[1] + (Math.random() - 0.5) * 0.01;
                if (marker) marker.setLatLng([newLat, newLng]);
                if (map) map.panTo([newLat, newLng]);
            }, 5000);
            if (deliveryStatus) deliveryStatus.textContent = "Status: Driver is on the way...";
        }

        /**
         * Stops the simulated driver tracking.
         */
        function stopTracking() {
            if (trackingInterval) {
                clearInterval(trackingInterval);
                trackingInterval = null;
            }
        }

        /**
         * Checks the order status on page load.
         */
        function checkOrderStatus() {
            const status = sessionStorage.getItem('order_status');
            if (status === 'in_transit') {
                startTracking();
            } else {
                if (deliveryStatus) deliveryStatus.textContent = 'Status: Waiting for order...';
                stopTracking();
                if (map) {
                    map.remove();
                    map = null;
                }
            }
        }

        // Initialize the cart and map on page load
        document.addEventListener('DOMContentLoaded', () => {
            renderCart();
            initMap();
            checkOrderStatus();
            toggleOnlinePaymentForm();
        });
    </script>
</body>
</html>