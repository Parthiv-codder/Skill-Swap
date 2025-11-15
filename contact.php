<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Contact - Skill Swap</title>

  <style>
    /* General Reset */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: "Poppins", sans-serif;
    }

    body {
      background: linear-gradient(135deg, #1e3a8a, #2563eb, #60a5fa);
      color: #333;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
    }

    /* Header */
    header {
      background: linear-gradient(90deg, #1e40af, #60a5fa);
      color: white;
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 1rem 3rem;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    header .logo {
      font-size: 1.6rem;
      font-weight: 700;
      letter-spacing: 1px;
    }

    nav ul {
      display: flex;
      list-style: none;
      gap: 2rem;
    }

    nav a {
      color: white;
      text-decoration: none;
      font-weight: 500;
      position: relative;
      transition: 0.3s;
    }

    nav a::after {
      content: "";
      position: absolute;
      bottom: -5px;
      left: 0;
      width: 0%;
      height: 2px;
      background: white;
      transition: width 0.3s;
    }

    nav a:hover::after {
      width: 100%;
    }

    /* Contact Section */
    .contact {
      flex: 1;
      max-width: 600px;
      margin: 4rem auto;
      background: white;
      padding: 2.5rem;
      border-radius: 16px;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
      text-align: center;
      animation: fadeIn 0.7s ease-in-out;
    }

    .contact h2 {
      color: #0066ff;
      font-size: 2rem;
      margin-bottom: 1rem;
    }

    .contact p {
      margin: 0.8rem 0;
      font-size: 1rem;
      color: #555;
    }

    .contact a {
      color: #0066ff;
      text-decoration: none;
      font-weight: 600;
    }

    .contact a:hover {
      text-decoration: underline;
    }

    /* Animated Button */
    .contact button {
      margin-top: 1.5rem;
      padding: 0.8rem 1.8rem;
      background: linear-gradient(90deg, #0066ff, #00c4ff);
      color: white;
      border: none;
      border-radius: 8px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      transition: transform 0.2s ease, box-shadow 0.3s ease;
    }

    .contact button:hover {
      transform: translateY(-3px);
      box-shadow: 0 4px 10px rgba(0, 102, 255, 0.3);
    }

    /* Footer */
    footer {
      background: #f0f4f8;
      text-align: center;
      padding: 1rem;
      font-size: 0.9rem;
      color: #555;
      border-top: 1px solid #ddd;
    }

    /* Animation */
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* Responsive */
    @media (max-width: 768px) {
      header {
        flex-direction: column;
        text-align: center;
      }

      nav ul {
        flex-direction: column;
        gap: 1rem;
      }

      .contact {
        margin: 2rem 1rem;
        padding: 2rem;
      }
    }
  </style>
</head>
<body>

  <header>
    <div class="logo">Skill Swap</div>
    <nav>
      <ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="courses.php">Courses</a></li>
        <li><a href="about.php">About</a></li>
      </ul>
    </nav>
  </header>

  <section class="contact">
    <h2>Contact Us</h2>
    <p>We’re here to help with any questions you have!</p>
    <p>Email us at: <a href="mailto:support@skilllink.com">support@skillswap.com</a></p>
    <button onclick="openChat()">💬 Live Chat</button>
  </section>

  <footer>
    <p>&copy; <?php echo date("Y"); ?> Skill Swap. All Rights Reserved.</p>
  </footer>

  <script>
    function openChat() {
      alert("Live chat feature coming soon!");
    }
  </script>

</body>
</html>
