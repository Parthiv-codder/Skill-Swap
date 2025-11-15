<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: auth/login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Courses - Skill Swap</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* Reset & Base Styles */
* {margin:0; padding:0; box-sizing:border-box; font-family:'Poppins', sans-serif;}
body {background: #f0f4ff; color: #1e3a8a; line-height: 1.6;}
a {text-decoration:none; color:inherit; cursor:pointer;}

/* Header */
.main-header {display:flex; justify-content:space-between; align-items:center; padding:15px 30px; background: linear-gradient(90deg, #1e40af, #60a5fa); color:white; position:sticky; top:0; z-index:100; box-shadow:0 2px 8px rgba(0,0,0,0.1);}
.main-header .logo {font-size:22px; font-weight:bold;}
.main-header nav ul {list-style:none; display:flex; gap:25px;}
.main-header nav ul li a {color:white; font-weight:500; padding:8px 12px; transition:background 0.3s, border-radius 0.3s;}
.main-header nav ul li a:hover {background: rgba(255,255,255,0.2); border-radius:6px;}

/* Content */
.content-wrapper {max-width:1100px; margin:50px auto; padding:30px; background:#fff; border-radius:12px; box-shadow:0 6px 20px rgba(0,0,0,0.05); text-align:center;}
.content-wrapper h2 {font-size:32px; margin-bottom:25px; color:#0d3b91;}
.content-wrapper p {font-size:18px; color:#1e3a8a; margin-bottom:30px;}

/* Courses Cards */
.courses-grid {display:grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap:25px;}
.course-card {background: #f8faff; border-radius:12px; box-shadow:0 4px 20px rgba(0,0,0,0.05); padding:20px; transition: transform 0.3s, box-shadow 0.3s; cursor:pointer;}
.course-card:hover {transform: translateY(-5px); box-shadow:0 8px 25px rgba(0,0,0,0.1);}
.course-card i {font-size:40px; color:#2563eb; margin-bottom:15px;}
.course-card h3 {font-size:20px; margin-bottom:10px; color:#0d3b91;}
.course-card p {font-size:15px; color:#1e3a8a;}

/* Footer */
footer {background:#1e40af; color:white; text-align:center; padding:25px 20px; margin-top:50px;}
footer .footer-links {margin-bottom:10px;}
footer .footer-links a {color:white; margin:0 10px; font-weight:500; transition: color 0.3s;}
footer .footer-links a:hover {color:#60a5fa;}
footer p {font-size:14px;}

/* Responsive */
@media (max-width:768px) {
    .main-header nav ul {flex-direction:column; gap:15px; margin-top:10px;}
    .content-wrapper {margin:30px 15px; padding:20px;}
}
</style>
</head>
<body>
<header class="main-header">
    <div class="logo">Skill Swap</div>
    <nav>
        <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="courses.php">Courses</a></li>
            <li><a href="about.php">About</a></li>
            <li><a href="contact.php">Contact</a></li>
            <li><a href="auth/logout.php">Logout</a></li>
        </ul>
    </nav>
</header>

<div class="content-wrapper">
    <h2>Courses</h2>
    <p>Explore courses offered by our community. Click any course to see details.</p>

    <!-- Courses Grid -->
    <div class="courses-grid">
        <div class="course-card" onclick="showMessage()">
            <i class="fas fa-laptop-code"></i>
            <h3>Coding & Technology</h3>
            <p>Learn programming, web development, and tech skills.</p>
        </div>
        <div class="course-card" onclick="showMessage()">
            <i class="fas fa-paint-brush"></i>
            <h3>Creative Arts</h3>
            <p>Explore painting, design, photography, and creative skills.</p>
        </div>
        <div class="course-card" onclick="showMessage()">
            <i class="fas fa-seedling"></i>
            <h3>Home & Garden</h3>
            <p>Discover gardening, home improvement, and DIY skills.</p>
        </div>
        <div class="course-card" onclick="showMessage()">
            <i class="fas fa-music"></i>
            <h3>Music & Performance</h3>
            <p>Learn music, dance, and performance skills from the community.</p>
        </div>
    </div>
</div>

<footer>
    <div class="footer-links">
        <a href="#">About Us</a>
        <a href="#">Contact</a>
        <a href="#">Terms</a>
        <a href="#">Privacy Policy</a>
    </div>
    <p>&copy; <?php echo date("Y"); ?> Skill Swap. All rights reserved.</p>
</footer>

<script>
// Show alert when course is clicked
function showMessage() {
    alert("No courses updated yet.");
}
</script>
</body>
</html>
