<?php
$message = ""; // ✅ Initialize variable to prevent warning
?>

<div class="content-wrapper">
    <h2>Add New Skill</h2>

    <?php if (!empty($message)) : ?>
        <div class="message success">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <form id="skillForm" action="add_skill.php" method="POST" class="form">

        <label for="skill_type">Skill Type:</label>
        <select name="skill_type" id="skill_type" required>
            <option value="offer">Offer</option>
            <option value="request">Request</option>
        </select>

        <label for="skill_name">Skill Name:</label>
        <input type="text" name="skill_name" id="skill_name" placeholder="e.g. Graphic Design, Guitar Lessons" required>

        <label for="description">Description:</label>
        <textarea name="description" id="description" rows="4" placeholder="Describe your skill, experience, or what you’re looking for..." required></textarea>

        <!-- ✅ New Location Field -->
        <label for="location">Location:</label>
        <input type="text" name="location" id="location" placeholder="Enter your location " required>

       
        <button type="submit" class="primary-btn">
            <span>Add Skill</span>
        </button>
    </form>
    <script>
document.getElementById("skillForm").addEventListener("submit", function(e) {
  const data = {
    skill_type: document.querySelector("[name='skill_type']").value,
    skill_name: document.querySelector("[name='skill_name']").value,
    description: document.querySelector("[name='description']").value,
    price: document.querySelector("[name='price']").value,
    location: document.querySelector("[name='location']").value
  };
  console.log("Submitting skill:", data);
});
</script>

    <hr>
</div>

<style>
/* ======= Page Layout ======= */
body {
  font-family: "Poppins", "Segoe UI", sans-serif;
  background: linear-gradient(135deg, #1e3a8a, #2563eb, #60a5fa);
  background-size: 400% 400%;
  animation: gradientFlow 10s ease infinite;
  margin: 0;
  padding: 50px;
  color: #f1f5f9;
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 100vh;
}

@keyframes gradientFlow {
  0% { background-position: 0% 50%; }
  50% { background-position: 100% 50%; }
  100% { background-position: 0% 50%; }
}

/* ======= Glass Container ======= */
.content-wrapper {
  width: 100%;
  max-width: 720px;
  background: rgba(255, 255, 255, 0.15);
  backdrop-filter: blur(18px);
  border-radius: 20px;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.25);
  padding: 40px 50px;
  animation: fadeIn 0.7s ease;
  border: 1px solid rgba(255, 255, 255, 0.25);
}

/* ======= Title ======= */
h2 {
  text-align: center;
  font-weight: 700;
  font-size: 1.9rem;
  margin-bottom: 30px;
  background: linear-gradient(90deg, #0f4db1ff, #0e35e2ff);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  text-shadow: 0 1px 6px rgba(59, 130, 246, 0.35);
  letter-spacing: 0.5px;
}

/* ======= Form Styling ======= */
.form {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

label {
  font-weight: 500;
  color: #f0f9ff;
  font-size: 0.95rem;
}

input[type="text"],
input[type="number"],
textarea,
select {
  padding: 12px 14px;
  border-radius: 12px;
  border: 1px solid rgba(255, 255, 255, 0.4);
  background: rgba(255, 255, 255, 0.25);
  color: #ffffff;
  font-size: 15px;
  outline: none;
  transition: all 0.3s ease;
}

input::placeholder,
textarea::placeholder {
  color: #e2e8f0;
}

input:focus,
textarea:focus,
select:focus {
  background: rgba(255, 255, 255, 0.35);
  box-shadow: 0 0 8px rgba(255, 255, 255, 0.4);
  border-color: #93c5fd;
}

/* ======= Buttons ======= */
button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-weight: 600;
  border: none;
  padding: 12px 20px;
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.3s ease;
  letter-spacing: 0.3px;
}

.primary-btn {
  background: linear-gradient(90deg, #3b82f6, #06b6d4);
  color: #ffffff;
  box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);
}

.primary-btn:hover {
  background: linear-gradient(90deg, #2563eb, #0ea5e9);
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(37, 99, 235, 0.4);
}

.secondary-btn {
  background: linear-gradient(90deg, #10b981, #22d3ee);
  color: #ffffff;
  box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
}

.secondary-btn:hover {
  background: linear-gradient(90deg, #059669, #14b8a6);
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
}

/* ======= Divider ======= */
hr {
  margin: 40px 0;
  border: none;
  height: 1px;
  background-color: rgba(255, 255, 255, 0.3);
}

/* ======= Message Display ======= */
.message {
  text-align: center;
  padding: 14px;
  border-radius: 10px;
  margin-bottom: 20px;
  font-weight: 500;
  backdrop-filter: blur(8px);
}

.message.success {
  background-color: rgba(34, 197, 94, 0.2);
  color: #bbf7d0;
  border: 1px solid rgba(74, 222, 128, 0.4);
}

.message.error {
  background-color: rgba(239, 68, 68, 0.2);
  color: #fecaca;
  border: 1px solid rgba(248, 113, 113, 0.4);
}

/* ======= Animations ======= */
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}

/* ======= Responsive ======= */
@media (max-width: 600px) {
  .content-wrapper {
    padding: 30px 25px;
  }
}
/* Make first letter of every word uppercase visually */
input[type="text"],
textarea,
select {
  text-transform: capitalize;
}

</style>
