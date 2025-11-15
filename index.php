<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'includes/db_connect.php';

// Redirect to login if not logged in
if (!isset($_SESSION["user_id"])) {
  header("Location: /skill_swap/auth/login.php");
  exit();
}

$user_id = $_SESSION["user_id"];

// Get current user location
$current_user = $conn->prepare("SELECT location FROM users WHERE id = ?");
$current_user->bind_param("i", $user_id);
$current_user->execute();
$current_user->bind_result($current_location);
$current_user->fetch();
$current_user->close();

// Get user's own skills
$stmt = $conn->prepare("SELECT id, skill_name , skill_type , location ,  description, price FROM skills WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_skills = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Filters
$selected_location = $_POST['location'] ?? $current_location ?? '';
$search_query = $_POST['search'] ?? '';
$matches = [];

// Query for filtered skills (other users)
$query = "
  SELECT 
    u.id AS provider_id, 
    u.username, 
    COALESCE(s.location, u.location) AS location, 
    s.id AS skill_id, 
    s.skill_name, 
    s.description
  FROM skills s
  JOIN users u ON s.user_id = u.id
  WHERE s.user_id != ?
";

$param_types = "i";
$params = [$user_id];

if ($selected_location) {
  $query .= " AND s.location = ?";
  $param_types .= "s";
  $params[] = $selected_location;
}
if ($search_query) {
  $query .= " AND (s.skill_name LIKE ? OR s.description LIKE ?)";
  $param_types .= "ss";
  $search_like = "%" . $search_query . "%";
  $params[] = $search_like;
  $params[] = $search_like;
}

$match_stmt = $conn->prepare($query);
$match_stmt->bind_param($param_types, ...$params);
$match_stmt->execute();
$matches = $match_stmt->get_result()->fetch_all(MYSQLI_ASSOC);


$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Skill Swap - Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    * {margin: 0; padding: 0; box-sizing: border-box; font-family: "Poppins", sans-serif;}
    body {background: #f5f7fa; color: #333;}
    a {text-decoration: none; color: inherit;}
    h2, h3, h4 {color: #1e40af;}

    .main-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: linear-gradient(1deg, #1e40af, #60a5fa); /* Changed to gradient blue */
      padding: 10px 20px;
      color: #fff;
      position: relative;
    }
    .logo a { color: #fff; text-decoration: none; font-size: 22px; font-weight: bold; }
    .menu-toggle { cursor: pointer; font-size: 22px; }
    .menu-dropdown {
  display: none;
  position: absolute;
  top: 60px;
  right: 10px;
  background: linear-gradient(180deg, #1e3a8a, #2f4f9c);
  border-radius: 12px;
  box-shadow: 0 6px 25px rgba(0, 123, 255, 0.25);
  flex-direction: column;
  padding: 10px 0;
  z-index: 100;
  overflow: hidden;
  backdrop-filter: blur(6px);
  border: 1px solid rgba(255, 255, 255, 0.15);
  transition: opacity 0.3s ease, transform 0.3s ease;
  opacity: 0;
  transform: translateY(-10px);
}

/* When dropdown is visible */
.menu-dropdown.show {
  display: flex;
  opacity: 1;
  transform: translateY(0);
}

/* Dropdown links */
.menu-dropdown a {
  color: #f1f5f9;
  text-decoration: none;
  padding: 12px 22px;
  display: block;
  font-size: 15px;
  font-weight: 500;
  letter-spacing: 0.3px;
  transition: background 0.3s ease, transform 0.2s ease, color 0.3s ease;
}

/* Hover animation */
.menu-dropdown a:hover {
  background: linear-gradient(90deg, #3b82f6, #60a5fa);
  color: #ffffff;
  transform: translateX(5px);
  box-shadow: inset 3px 0 0 #93c5fd;
}

    .location-filter {
  position: absolute;
  top: 80px;
  left: 30px;
  display: flex;
  align-items: center;
  gap: 10px;
  background: #ffffff;
  padding: 8px 14px;
  border-radius: 10px;
  box-shadow: 0 3px 12px rgba(100, 180, 255, 0.25);
  backdrop-filter: blur(6px);
}

.location-filter label {
  font-weight: 600;
  color: #1e3a8a;
  font-size: 15px;
}

.location-filter .location-box {
  padding: 10px 14px;
  font-size: 15px;
  min-width: 180px;
  border: 1px solid #bfdbfe;
  border-radius: 8px;
  background: linear-gradient(135deg, #f0f9ff, #e0f2fe);
  cursor: pointer;
  position: relative;
  display: inline-block;
  color: #1e3a8a;
  font-weight: 500;
  transition: box-shadow 0.3s ease, transform 0.2s ease;
}

.location-filter .location-box:hover {
  box-shadow: 0 0 10px rgba(56, 189, 248, 0.35);
  transform: translateY(-2px);
}

.location-filter .location-options {
  display: none;
  position: absolute;
  top: 100%;
  left: 0;
  background: #ffffff;
  border-radius: 8px;
  box-shadow: 0 5px 16px rgba(0, 0, 0, 0.08);
  margin-top: 6px;
  overflow: hidden;
  z-index: 10;
  animation: fadeIn 0.25s ease-in-out;
}

.location-options.active {
  display: block;
}

.location-filter select,
.location-filter input {
  width: 100%;
  padding: 8px;
  border: none;
  border-bottom: 1px solid #dbeafe;
  outline: none;
  background: transparent;
  color: #1e3a8a;
  font-size: 14px;
  transition: border-color 0.3s;
}

.location-filter select:focus,
.location-filter input:focus {
  border-color: #3b82f6;
}

.location-filter button {
  width: 100%;
  padding: 8px;
  border: none;
  border-radius: 8px;
  background: linear-gradient(90deg, #3b82f6, #60a5fa);
  color: white;
  cursor: pointer;
  font-weight: 600;
  transition: background 0.3s ease, transform 0.2s ease;
  font-size: 14px;
}

.location-filter button:hover {
  background: linear-gradient(90deg, #2563eb, #3b82f6);
  transform: translateY(-1px);
}

@keyframes fadeIn {
  from {opacity: 0; transform: translateY(-8px);}
  to {opacity: 1; transform: translateY(0);}
}


    /* ===== Categories Section ===== */
.categories {
  display: flex;
  justify-content: center;
  flex-wrap: wrap;
  gap: 30px;
  margin: 120px auto 70px;
  max-width: 1100px;
  padding: 20px;
}

/* ===== Card Style ===== */
.card {
  background: linear-gradient(135deg, rgba(255, 255, 255, 0.85), rgba(230, 248, 255, 0.85));
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 8px 20px rgba(125, 214, 226, 0.3); /* 🌤️ Light blue shadow */
  text-align: center;
  transition: all 0.35s ease;
  width: 270px;
  backdrop-filter: blur(6px);
  border: 1px solid rgba(255, 255, 255, 0.4);
  transform: translateY(0);
  cursor: pointer;
}

/* ===== Card Image ===== */
.card img {
  width: 100%;
  height: 160px;
  object-fit: cover;
  border-bottom: 1px solid rgba(255, 255, 255, 0.5);
  transition: transform 0.4s ease;
}

/* ===== Card Title ===== */
.card h3 {
  padding: 18px 10px;
  font-size: 1.25rem;
  color: #1e3a8a;
  font-weight: 600;
  letter-spacing: 0.5px;
  transition: color 0.3s ease;
}

/* ===== Hover Effects ===== */
.card:hover {
  transform: translateY(-10px) scale(1.03);
  box-shadow: 0 12px 35px rgba(100, 190, 230, 0.55); /* 🌊 Brighter blue glow */
}

.card:hover img {
  transform: scale(1.05);
}

.card:hover h3 {
  color: #0b4e91;
}

/* ===== Optional Animated Glow ===== */
@keyframes cardGlow {
  0% { box-shadow: 0 0 15px rgba(125, 214, 226, 0.3); }
  50% { box-shadow: 0 0 25px rgba(100, 190, 230, 0.6); }
  100% { box-shadow: 0 0 15px rgba(125, 214, 226, 0.3); }
}

.card:hover {
  animation: cardGlow 2s ease-in-out infinite alternate;
}


  /* ===== How It Works Section ===== */
.how-it-works {
  text-align: center;
  padding: 80px 20px;
  background: #ffffff; /* pure white background */
  border-radius: 20px;
  box-shadow: 0 8px 24px rgba(125, 214, 226, 0.25); /* subtle blue glow */
  color: #1e3a8a;
  margin: 60px auto;
  width: 90%;
  max-width: 1200px;
  border: 1px solid rgba(125, 214, 226, 0.2);
}

/* ===== Section Heading ===== */
.how-it-works h2 {
  font-size: 2.2rem;
  font-weight: 700;
  color: #0f3e78;
  margin-bottom: 40px;
  text-shadow: 0 2px 6px rgba(125, 214, 226, 0.2);
}

/* ===== Steps Container ===== */
.steps {
  display: flex;
  justify-content: center;
  flex-wrap: wrap;
  gap: 35px;
  margin-top: 20px;
}

/* ===== Individual Step Card ===== */
.step {
  background: #ffffff;
  padding: 25px 20px;
  border-radius: 16px;
  width: 260px;
  box-shadow: 0 6px 18px rgba(100, 180, 230, 0.25); /* blue soft shadow */
  transition: all 0.35s ease;
  border: 1px solid rgba(125, 214, 226, 0.3);
  cursor: pointer;
}

/* ===== Hover Animation ===== */
.step:hover {
  transform: translateY(-10px) scale(1.03);
  box-shadow: 0 10px 30px rgba(100, 190, 230, 0.45);
}

/* ===== Icon Style ===== */
.step i {
  font-size: 2.5rem;
  color: #1e88e5;
  margin-bottom: 12px;
  transition: transform 0.3s ease, color 0.3s ease;
}

.step:hover i {
  color: #0b4e91;
  transform: scale(1.15) rotate(5deg);
}

/* ===== Step Title ===== */
.step h3 {
  font-size: 1.2rem;
  font-weight: 600;
  color: #1e3a8a;
  margin-bottom: 10px;
}

/* ===== Step Description ===== */
.step p {
  font-size: 0.95rem;
  color: #374151;
  line-height: 1.5;
}

/* ===== Optional Glow Animation ===== */
@keyframes stepGlow {
  0% { box-shadow: 0 0 15px rgba(125, 214, 226, 0.2); }
  50% { box-shadow: 0 0 25px rgba(100, 190, 230, 0.5); }
  100% { box-shadow: 0 0 15px rgba(125, 214, 226, 0.2); }
}

.step:hover {
  animation: stepGlow 2s ease-in-out infinite alternate;
}


   /* ===== Dashboard Wrapper ===== */
.dashboard {
  max-width: 1100px;
  margin: 60px auto;
  padding: 30px;
  background: #ffffff;
  border-radius: 20px;
  box-shadow: 0 8px 24px rgba(125, 214, 226, 0.25); /* soft blue glow */
  border: 1px solid rgba(125, 214, 226, 0.2);
  backdrop-filter: blur(4px);
  transition: box-shadow 0.3s ease;
}

.dashboard:hover {
  box-shadow: 0 10px 30px rgba(100, 190, 230, 0.45);
}

/* ===== Dashboard Title ===== */
.dashboard h2 {
  text-align: center;
  margin-bottom: 25px;
  font-size: 2rem;
  color: #1e3a8a;
  font-weight: 700;
  text-shadow: 0 1px 6px rgba(125, 214, 226, 0.25);
}

/* ===== Panels Container ===== */
.dashboard-panels {
  display: flex;
  flex-direction: column;
  gap: 35px;
}

/* ===== Individual Panel ===== */
.panel {
  padding: 25px;
  border-radius: 16px;
  background: linear-gradient(135deg, #f9fdff, #eef7ff);
  box-shadow: 0 6px 18px rgba(100, 190, 230, 0.2);
  border: 1px solid rgba(125, 214, 226, 0.3);
  transition: all 0.3s ease;
}

.panel:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 25px rgba(100, 180, 230, 0.35);
}

/* ===== Table Styling ===== */
table {
  width: 100%;
  border-collapse: collapse;
  border-radius: 10px;
  overflow: hidden;
}

th, td {
  padding: 12px 15px;
  text-align: left;
  border-bottom: 1px solid #dbeafe;
}

th {
  background: linear-gradient(135deg, #dbeafe, #bfdbfe);
  color: #1e3a8a;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

td {
  background: #ffffff;
  color: #1e293b;
  transition: background 0.3s ease;
}

/* ===== Table Row Hover ===== */
tr:hover td {
  background: #f0faff;
}

/* ===== Responsive Table ===== */
@media (max-width: 768px) {
  .dashboard {
    padding: 20px;
  }
  table {
    font-size: 0.9rem;
  }
}


   /* ===== Footer Section ===== */
footer {
  background: linear-gradient(135deg, #1e3a8a, #274fb8, #3b82f6); /* smooth blue gradient */
  color: #ffffff;
  text-align: center;
  padding: 30px 20px;
  margin-top: 60px;
  position: relative;
  border-top: 2px solid rgba(255, 255, 255, 0.15);
  box-shadow: 0 -4px 25px rgba(100, 180, 230, 0.25);
  border-radius: 16px 16px 0 0;
  font-family: 'Poppins', sans-serif;
}

/* ===== Footer Links ===== */
footer .footer-links {
  margin-bottom: 12px;
}

footer .footer-links a {
  color: #e0f2fe;
  margin: 0 12px;
  font-weight: 500;
  font-size: 0.95rem;
  text-decoration: none;
  transition: color 0.3s ease, text-shadow 0.3s ease;
}

footer .footer-links a:hover {
  color: #ffffff;
  text-shadow: 0 0 10px rgba(255, 255, 255, 0.6);
}

/* ===== Social Icons ===== */
footer .social {
  margin-top: 10px;
}

footer .social i {
  font-size: 1.3rem;
  margin: 8px;
  cursor: pointer;
  color: #e0f2fe;
  transition: transform 0.3s ease, color 0.3s ease, text-shadow 0.3s ease;
}

footer .social i:hover {
  transform: scale(1.3);
  color: #ffffff;
  text-shadow: 0 0 12px rgba(255, 255, 255, 0.7);
}

/* ===== Footer Bottom Text ===== */
footer p {
  margin-top: 15px;
  font-size: 0.9rem;
  color: #cfe3ff;
  letter-spacing: 0.3px;
}

/* ===== Subtle Glow Animation (Optional) ===== */
@keyframes footerGlow {
  0% { box-shadow: 0 -4px 20px rgba(125, 214, 226, 0.2); }
  50% { box-shadow: 0 -6px 28px rgba(100, 190, 230, 0.4); }
  100% { box-shadow: 0 -4px 20px rgba(125, 214, 226, 0.2); }
}

footer:hover {
  animation: footerGlow 3s ease-in-out infinite alternate;
}

    #backToTop {
      position: fixed;
      bottom: 25px;
      right: 25px;
      background-color: #2563eb;
      color: white;
      border: none;
      border-radius: 50%;
      width: 44px;
      height: 44px;
      cursor: pointer;
      font-size: 18px;
      display: none;
      align-items: center;
      justify-content: center;
      box-shadow: 0 4px 8px rgba(37,99,235,0.3);
      transition: all 0.3s ease;
    }
    #backToTop:hover {background-color: #1e40af; transform: translateY(-3px);}

    @media (max-width: 768px) {
      .menu-toggle {display: block;}
      .location-filter {top: 120px;}
    }
    
  </style>
</head>

<body>
<header class="main-header">
  <div class="logo"><a href="index.php">Skill Swap</a></div>
  <div class="menu-toggle" onclick="toggleMenu()"><i class="fas fa-bars"></i></div>
  <div class="menu-dropdown" id="menu-dropdown">
    <a href="courses.php">Courses</a>
    <a href="contact.php">Contact</a>
    <a href="requests_sent.php">Requests Sent</a>
    <a href="requests_received.php">Requests Received</a>
    <a href="notification.php">Notifications</a>
    <a href="messages.php">Messages</a>
    <a href="edit_profile.php">Profile</a>
    <a href="auth/logout.php">Logout</a>
  </div>
</header>

<!-- LOCATION FILTER -->
<div class="location-filter">
  <label for="location-box">Location:</label>
  <div class="location-box" onclick="toggleOptions()">
    <?php echo htmlspecialchars($selected_location ?? 'Select Location'); ?>

    <div class="location-options" id="location-options">
      <form method="POST" action="">
        <select name="location" id="location-select" onchange="this.form.submit()">
          <option value="" <?php echo !$selected_location ? 'selected' : ''; ?>>-- All Locations --</option>
          <?php
          include 'includes/db_connect.php';
          $result = $conn->query("SELECT DISTINCT location FROM skills WHERE location IS NOT NULL AND location != ''");
          while ($row = $result->fetch_assoc()) {
            $loc = htmlspecialchars($row['location']);
            $sel = ($selected_location === $loc) ? 'selected' : '';
            echo "<option value='$loc' $sel>$loc</option>";
          }
          ?>
        </select>
       

        <button type="submit" name="action" value="filter">OK</button>
      </form>
    </div>
  </div>
</div>

<style>
.location-options {
  display: none;
  position: absolute;
  top: 100%;
  left: 0;
  background: white;
  border-radius: 8px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
  margin-top: 5px;
  overflow: hidden;
  z-index: 10;
}
.location-options.active {
  display: block;
}
</style>

<script>
function toggleOptions() {
  const options = document.getElementById('location-options');
  options.classList.toggle('active');
}

document.addEventListener("DOMContentLoaded", function() {
  const options = document.getElementById('location-options');
  if (options) {
    options.addEventListener('click', e => e.stopPropagation());
  }
});

document.addEventListener('click', function(e) {
  const box = document.querySelector('.location-box');
  const options = document.getElementById('location-options');
  if (!box.contains(e.target)) {
    options.classList.remove('active');
  }
});
</script>


<!-- CATEGORIES -->
<section class="categories">
  <div class="card"><img src="assets/images/tech.jpg"><h3>Coding & Tech</h3></div>
  <div class="card"><img src="assets/images/arts.jpg"><h3>Creative Arts</h3></div>
  <div class="card"><img src="assets/images/garden.jpg"><h3>Home & Garden</h3></div>
</section>


<!-- DASHBOARD -->
<section class="dashboard">
  <h2>👋 Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?></h2>
  <?php if (isset($_SESSION['message'])): ?>
    <div style="
        background-color: #d1fae5;
        color: #065f46;
        padding: 12px 20px;
        margin: 10px 0 20px 0;
        border-radius: 8px;
        border-left: 5px solid #10b981;
        font-family: 'Poppins', sans-serif;
        font-weight: 500;
        text-align: center;
        box-shadow: 0 4px 10px rgba(59, 130, 246, 0.15);
    ">
        <?= $_SESSION['message']; ?>
    </div>
    <?php unset($_SESSION['message']); ?>
<?php endif; ?>

  <?php

if (isset($_SESSION['message'])) {
    echo '<p style="padding:10px; background:#d1fae5; color:#065f46; border-radius:5px;">' . $_SESSION['message'] . '</p>';
    unset($_SESSION['message']);
}
?>

  <div class="dashboard-panels" style="display: flex; gap: 20px; flex-wrap: wrap;">

    <!-- Your Skills Panel -->
    <div class="panel" style="flex: 1; min-width: 300px;">
      <h3><i class="fas fa-lightbulb"></i> Your Skills</h3>
      <div style="margin:10px 0;">
        <a href="skills.php" class="btn btn-gradient"> Add New Skill</a>
        <a href="edit_skill.php" class="btn btn-edit"><i class="fas fa-edit"></i> Edit Skill</a>
      </div>

      <?php if (empty($user_skills)): ?>
        <p>No skills yet. Add some to start swapping!</p>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Name</th>
              <th>Title</th>
              <th>Description</th>
              <th>Location</th>
              
            </tr>
      
          </thead>
          <tbody>
            <?php foreach ($user_skills as $skill): ?>
              <tr>
                <td><?php echo htmlspecialchars(ucwords($_SESSION["username"])); ?></td>
                <td><?php echo htmlspecialchars(ucwords($skill['skill_name'])); ?></td>
                <td><?php echo htmlspecialchars(ucwords($skill['description'])); ?></td>
                <td><?php echo htmlspecialchars(ucwords($skill['location'])); ?></td>

                
              </tr>

            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <!-- Other Users’ Skills Panel -->
    <div class="panel" style="flex: 1; min-width: 300px;">
      <h3><i class="fas fa-users"></i> Other Users’ Skills</h3>

      <?php if (empty($matches)): ?>
        <p>No skills found for this location or search.</p>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>User</th>
              <th>Skill</th>
              <th>Description</th>
              <th>Location</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($matches as $match): ?>
              <tr>
                <td><?php echo htmlspecialchars(ucwords($match['username'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars(ucwords($match['skill_name'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars(ucwords($match['description'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars(ucwords($match['location'] ?? '')); ?></td>

                <td style="display: flex; gap: 8px;">
  <!-- First Request button -->
  <form method="POST" action="request_swap.php?provider_id=<?php echo $match['provider_id']; ?>&provider_skill_id=<?php echo $match['skill_id']; ?>">
    <button type="submit" class="btn btn-request">Swap</button>
  </form>

  <!-- Second Request button -->
  <form method="POST" action="second_request.php?provider_id=<?php echo $match['provider_id']; ?>&provider_skill_id=<?php echo $match['skill_id']; ?>">
    <!-- Second Request button -->
<button type="button" 
        class="btn btn-request-alt"
        onclick="openOfferModal(<?php echo $match['provider_id']; ?>, <?php echo $match['skill_id']; ?>)">
  Request
</button>

  </form>
</td>

              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>
</section>


<!-- HOW IT WORKS -->
<section class="how-it-works">
  <h2>How It Works</h2>
  <div class="steps">
    <div class="step"><i class="fa fa-user-plus"></i><h4>Create a Profile</h4><p>Introduce yourself and your skills.</p></div>
    <div class="step"><i class="fa fa-search"></i><h4>Browse or Post Skills</h4><p>Find people with skills you need or offer yours.</p></div>
    <div class="step"><i class="fa fa-handshake"></i><h4>Connect & Learn</h4><p>Exchange skills and grow together.</p></div>
  </div>
</section>
<style>
.btn {
  width: 60px;                 /* set equal width & height */
  height: 60px;
  padding: 0;                  /* remove inner padding */
  border-radius: 50%;          /* makes it circular */
  text-decoration: none;
  font-weight: 500;
  border: none;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;               /* centers text/icon */
  align-items: center;
  justify-content: center;
}


/* First button – Green */
.btn-request {
  background: linear-gradient(90deg, #22c55e, #16a34a); /* green gradient */
  color: white;
}
.btn-request:hover {
  background: linear-gradient(90deg, #15803d, #16a34a);
  transform: translateY(-2px);
}

/* Second button – Red */
.btn-request-alt {
  background: linear-gradient(90deg, #ef4444, #dc2626); /* red gradient */
  color: white;
}
.btn-request-alt:hover {
  background: linear-gradient(90deg, #b91c1c, #dc2626);
  transform: translateY(-2px);
}

/* Keep buttons side-by-side */
.action-buttons {
  display: flex;
  gap: 8px;
  justify-content: center;
  align-items: center;
}
/* Add Skill (Blue gradient) */
.btn-gradient {
  background: linear-gradient(90deg, #3b82f6, #2563eb);
  color: white;
}
.btn-gradient:hover {
  background: linear-gradient(90deg, #1e3a8a, #2563eb);
  transform: translateY(-2px);
}

/* Edit Skill (Orange gradient) */
.btn-edit {
  background: linear-gradient(135deg, #8b5cf6, #ec4899);
  color: #fff;
  border: none;
  border-radius: 6px;
  padding: 8px 16px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 4px 10px rgba(139, 92, 246, 0.3);
}

.btn-edit:hover {
  background: linear-gradient(135deg, #a855f7, #f472b6);
  transform: translateY(-2px);
  box-shadow: 0 6px 14px rgba(139, 92, 246, 0.4);
}

/* 💰 Modal Styles */
.modal {
  display: none;
  position: fixed;
  z-index: 999;
  left: 0;
  top: 0;
  width: 100%;
  height: 100%;
  background: rgba(0,0,0,0.6);
  justify-content: center;
  align-items: center;
}

.modal-content {
  background: #fff;
  border-radius: 10px;
  padding: 25px 30px;
  width: 90%;
  max-width: 400px;
  text-align: center;
  box-shadow: 0 6px 20px rgba(0,0,0,0.2);
  animation: popupIn 0.3s ease;
}

.modal-content h3 {
  margin-bottom: 10px;
  color: #1e40af;
}

.modal-content input[type="number"] {
  width: 100%;
  padding: 10px;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font-size: 16px;
  margin: 10px 0 20px;
}

.modal-actions {
  display: flex;
  justify-content: center;
  gap: 10px;
}

@keyframes popupIn {
  from { transform: scale(0.8); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}

</style>


<footer>
  <div class="footer-links">
    <a href="about.php">About</a>
    <a href="contact.php">Contact</a>
    <a href="#">Terms</a>
    <a href="#">Privacy</a>
  </div>
  <div class="social">
    <i class="fab fa-facebook"></i>
    <i class="fab fa-twitter"></i>
    <i class="fab fa-instagram"></i>
  </div>
  <p>&copy; <?php echo date("Y"); ?> Skill Swap. All Rights Reserved.</p>
  <button id="backToTop"><i class="fa fa-arrow-up"></i></button>
</footer>

<script>
function toggleOptions() {
  const options = document.getElementById('location-options');
  options.classList.toggle('active');
}
document.getElementById('location-options').addEventListener('click', e => e.stopPropagation());

function toggleMenu() {
  document.getElementById("menu-dropdown").classList.toggle("show");
}
window.addEventListener('click', function(e) {
  const menu = document.getElementById('menu-dropdown');
  const toggle = document.querySelector('.menu-toggle');
  if (!menu.contains(e.target) && !toggle.contains(e.target)) {
    menu.classList.remove('show');
  }
});

document.addEventListener("DOMContentLoaded", function() {
  const options = document.getElementById('location-options');
  if (options) {
    options.addEventListener('click', e => e.stopPropagation());
  }
});


const backToTopBtn = document.getElementById("backToTop");
window.addEventListener("scroll", () => {
  backToTopBtn.style.display = window.scrollY > 300 ? "flex" : "none";
});
backToTopBtn.addEventListener("click", () => window.scrollTo({ top: 0, behavior: "smooth" }));
</script>
<!-- 💰 Offer Money Modal -->
<div id="offerModal" class="modal">
  <div class="modal-content">
    <h3> Offer Your Price</h3>
    <p>Enter how much you’d like to offer for this skill exchange:</p>

    <form id="offerForm" method="POST" action="second_request.php">
      <input type="hidden" name="provider_id" id="modal_provider_id">
      <input type="hidden" name="provider_skill_id" id="modal_skill_id">

      <input type="number" name="offered_price" id="offered_price" placeholder="Enter amount (₹)" required>

      <div class="modal-actions">
        <button type="submit" class="btn btn-request">Send Request</button>
        <button type="button" class="btn btn-request-alt" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  </div>
</div>
<script>
function openOfferModal(providerId, skillId) {
  document.getElementById('modal_provider_id').value = providerId;
  document.getElementById('modal_skill_id').value = skillId;
  document.getElementById('offerModal').style.display = 'flex';
}

function closeModal() {
  document.getElementById('offerModal').style.display = 'none';
}

// Close modal on outside click
window.onclick = function(e) {
  const modal = document.getElementById('offerModal');
  if (e.target === modal) {
    closeModal();
  }
};
</script>

</body>
</html>