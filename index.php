<?php
session_start();
require_once "includes/db_connect.php";

// Lấy menu items kèm nhà hàng
$sql = "SELECT menu_items.*, restaurants.name AS restaurant_name, restaurants.location AS country
        FROM menu_items
        JOIN restaurants ON menu_items.restaurant_id = restaurants.id";
$result = $conn->query($sql);

$menu_items = [];
$countries = [];

while ($row = $result->fetch_assoc()) {
    $menu_items[] = $row;
    if (!in_array($row['country'], $countries)) {
        $countries[] = $row['country'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food Delivery</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #ff8a65;
            --secondary-color: #4a4a4a;
            --text-color: #6c6c6c;
            --bg-light: #f5f5f5;
            --bg-white: #ffffff;
            --shadow-light: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-light);
            color: var(--secondary-color);
            line-height: 1.6;
        }
        .container { width: 100%; max-width: 1200px; margin: 0 auto; padding: 0 20px; }

        .main-header {
            display: flex; justify-content: space-between; align-items: center;
            padding: 20px 0; position: sticky; top: 0;
            background-color: var(--bg-white); z-index: 1000;
            box-shadow: var(--shadow-light);
        }
        .logo { font-size: 28px; font-weight: 700; color: var(--primary-color); text-decoration: none; }
        .main-nav { display: flex; gap: 20px; }
        .main-nav a { text-decoration: none; color: var(--secondary-color); font-weight: 500; transition: color 0.3s ease; }
        .main-nav a:hover { color: var(--primary-color); }
        .header-actions { display: flex; align-items: center; gap: 20px; }
        .header-actions .icon { font-size: 24px; color: var(--secondary-color); cursor: pointer; }

        .hero-section { display: flex; justify-content: center; align-items: center; flex-wrap: wrap; gap: 40px; padding: 80px 0; }
        .hero-content { flex: 1; min-width: 300px; }
        .hero-content h1 { font-size: 60px; font-weight: 700; line-height: 1.2; color: var(--secondary-color); margin-bottom: 20px; }
        .hero-content p { font-size: 18px; color: var(--text-color); margin-bottom: 30px; }
        .promo-list { list-style: none; display: flex; gap: 20px; margin-bottom: 30px; color: var(--text-color); }
        .promo-list li { font-size: 14px; display: flex; align-items: center; }
        .promo-list li::before { content: '✓'; color: #28a745; margin-right: 5px; font-size: 16px; }
        .cta-buttons { display: flex; gap: 15px; }
        .btn { padding: 12px 30px; border-radius: 8px; text-decoration: none; font-weight: 600; transition: all 0.3s ease; text-align: center; }
        .btn-primary { background-color: var(--primary-color); color: var(--bg-white); border: 2px solid var(--primary-color); }
        .btn-primary:hover { background-color: #e57352; border-color: #e57352; }
        .btn-secondary { background-color: transparent; color: var(--secondary-color); border: 2px solid var(--secondary-color); }
        .btn-secondary:hover { background-color: var(--secondary-color); color: var(--bg-white); }

        .hero-image { position: relative; flex: 1; min-width: 300px; text-align: center; }
        .hero-image img { width: 100%; max-width: 500px; height: auto; border-radius: 15px; box-shadow: 0 10px 20px rgba(0,0,0,0.15); }

        .menu-section { padding: 60px 0; background-color: var(--bg-light); }
        .menu-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .menu-header h2 { font-size: 36px; font-weight: 700; color: var(--secondary-color); }
        .menu-filter select { padding: 10px 15px; border-radius: 8px; border: 1px solid #ccc; font-size: 16px; }

        .menu-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 30px; }
        .menu-item { background-color: var(--bg-white); border-radius: 12px; box-shadow: var(--shadow-light); padding: 20px; text-align: center; transition: transform 0.3s ease; }
        .menu-item:hover { transform: translateY(-10px); }
        .menu-item .food-image { width: 100%; height: 200px; border-radius: 10px; object-fit: cover; margin-bottom: 15px; }
        .menu-item h3 { font-size: 20px; font-weight: 600; margin-bottom: 5px; color: var(--secondary-color); }
        .menu-item p.country { font-size: 14px; color: var(--text-color); margin-bottom: 10px; }
        .menu-item .price { font-size: 24px; font-weight: 700; color: var(--primary-color); margin-bottom: 15px; }
        .menu-item .btn-order { width: 100%; padding: 10px; background-color: var(--primary-color); color: var(--bg-white); border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: background-color 0.3s ease; }
        .menu-item .btn-order:hover { background-color: #e57352; }

        .main-footer { text-align: center; padding: 20px 0; color: var(--text-color); border-top: 1px solid #e0e0e0; margin-top: 40px; }
        .hidden { display: none; }

        @media (max-width: 992px) { .hero-content h1 { font-size: 48px; } }
        @media (max-width: 768px) {
            .main-header { flex-direction: column; gap: 15px; }
            .hero-section { text-align: center; }
            .promo-list { justify-content: center; }
            .cta-buttons { justify-content: center; }
            .menu-header { flex-direction: column; gap: 15px; }
        }
        @media (max-width: 576px) {
            .hero-content h1 { font-size: 36px; }
            .btn { padding: 10px 20px; font-size: 14px; }
            .menu-header h2 { font-size: 28px; }
            .menu-item .food-image { height: 150px; }
        }
    </style>
</head>
<body>
<header class="main-header">
    <div class="container">
        <a href="index.php" class="logo">Food Delivery</a>
        <nav class="main-nav">
            <a href="index.php">Home</a>
            <a href="profile.php">Profile</a>
            <a href="contact.php">Contact</a>
            <a href="about.php">About Us</a>
        </nav>
        <div class="header-actions">
            <a href="cart.php" class="header-action-item icon">🛒</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="user_logout.php" class="btn btn-secondary">Logout</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-secondary">Login</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main>
    <section class="hero-section container">
        <div class="hero-content">
            <h1>Deliciously satisfying every craving</h1>
            <p>Healthy food for your everyday life!</p>
            <ul class="promo-list">
                <li>100% Fresh from nature</li>
                <li>Free Delivery</li>
                <li>100% Guarantee</li>
            </ul>
            <div class="cta-buttons">
                <a href="#menu-section" class="btn btn-primary">View Menu</a>
            </div>
        </div>
        <div class="hero-image">
            <img src="images/anhindex.jpg" alt="Delicious Food">
        </div>
    </section>

    <section id="menu-section" class="menu-section">
        <div class="container">
            <div class="menu-header">
                <h2>Favorites Menu:</h2>
                <div class="menu-filter">
                    <select id="country-select" onchange="filterMenu()">
                        <option value="all">All Countries</option>
                        <?php foreach ($countries as $country): ?>
                            <option value="<?php echo htmlspecialchars($country); ?>"><?php echo htmlspecialchars($country); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="menu-grid" id="menu">
                <?php foreach ($menu_items as $item): ?>
                    <div class="menu-item" data-country="<?php echo htmlspecialchars($item['country']); ?>">
                        <img src="<?php echo htmlspecialchars($item['image'] ?: 'https://via.placeholder.com/300'); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="food-image">
                        <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                        <p class="country"><strong><?php echo htmlspecialchars($item['restaurant_name']); ?></strong> (<?php echo htmlspecialchars($item['country']); ?>)</p>
                        <p class="price">$<?php echo number_format($item['price'], 2); ?></p>
                        <button class="btn-order" onclick="addToCart('<?php echo htmlspecialchars($item['name']); ?>', <?php echo htmlspecialchars($item['price']); ?>)">Order</button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>

<footer class="main-footer">
    <div class="container">
        <p>&copy; 2025 Food Delivery. All rights reserved.</p>
    </div>
</footer>

<script>
    let cart = JSON.parse(sessionStorage.getItem('cart')) || [];
    let total = parseFloat(sessionStorage.getItem('total')) || 0;

    function addToCart(name, price) {
        cart.push({ name, price });
        total += price;
        sessionStorage.setItem('cart', JSON.stringify(cart));
        sessionStorage.setItem('total', total);
        alert(`Added ${name} to cart! Total: $${total.toFixed(2)}`);
    }

    function filterMenu() {
        const selectedCountry = document.getElementById('country-select').value;
        const menuItems = document.querySelectorAll('#menu .menu-item');

        menuItems.forEach(item => {
            const itemCountry = item.getAttribute('data-country');
            if (selectedCountry === 'all' || itemCountry === selectedCountry) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    }
</script>
</body>
</html>
