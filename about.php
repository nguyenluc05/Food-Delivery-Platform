<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Food Delivery</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #ff8a65;
            --secondary-color: #4a4a4a;
            --text-color: #6c6c6c;
            --bg-light: #f5f5f5;
            --bg-white: #ffffff;
            --shadow-light: 4px 4px 10px rgba(0, 0, 0, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-light);
            color: var(--secondary-color);
            line-height: 1.6;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .about-container {
            background-color: var(--bg-white);
            padding: 40px;
            border-radius: 12px;
            box-shadow: var(--shadow-light);
            text-align: center;
            width: 100%;
            max-width: 800px;
        }

        .about-container h1 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--primary-color);
        }

        .about-container p {
            font-size: 16px;
            color: var(--text-color);
            margin-bottom: 20px;
            text-align: justify;
        }

        .about-container ul {
            text-align: left;
            margin-bottom: 20px;
            list-style-type: none;
            padding-left: 0;
        }
        
        .about-container ul li {
            position: relative;
            padding-left: 25px;
            margin-bottom: 10px;
            color: var(--text-color);
        }
        
        .about-container ul li::before {
            content: '✓';
            position: absolute;
            left: 0;
            color: var(--primary-color);
            font-weight: 600;
        }
        
        .home-link {
            display: inline-block;
            margin-top: 20px;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            padding: 10px 20px;
            border: 2px solid var(--primary-color);
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .home-link:hover {
            background-color: var(--primary-color);
            color: var(--bg-white);
        }
    </style>
</head>
<body>
    <div class="about-container">
        <h1>About Our Food Delivery Service</h1>
        
        <p>
            Welcome to our Food Delivery Service! We are passionate about connecting you with your favorite local restaurants and delivering delicious meals right to your doorstep. Our mission is to make food ordering a seamless, convenient, and enjoyable experience for everyone.
        </p>

        <p>
            Founded in [Year], we started with a simple idea: to bring the joy of dining out to the comfort of your own home. Over the years, we have grown to partner with a diverse range of restaurants, from local hidden gems to popular chains, ensuring there's always something for every craving.
        </p>

        <h3>Our Core Values</h3>
        <ul>
            <li>
                **Quality:** We are committed to partnering with restaurants that prioritize fresh ingredients and excellent food quality.
            </li>
            <li>
                **Speed:** Our delivery partners are dedicated to getting your food to you quickly and safely, using efficient routing and real-time tracking.
            </li>
            <li>
                **Service:** Your satisfaction is our top priority. Our customer support team is always ready to assist you with any questions or concerns.
            </li>
            <li>
                **Community:** We believe in supporting local businesses and helping them thrive by providing a platform to reach a wider audience.
            </li>
        </ul>

        <p>
            Thank you for choosing us. We are dedicated to serving you and your community with the best food delivery experience possible.
        </p>

        <a href="index.php" class="home-link">Go back to Home</a>
    </div>
</body>
</html>