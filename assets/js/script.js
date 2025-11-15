function openModal(modalId) {
    document.getElementById(modalId).style.display = "block";
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = "none";
}

// Close modal if clicked outside
window.onclick = function(event) {
    const modals = document.getElementsByClassName("modal");
    for (let i = 0; i < modals.length; i++) {
        if (event.target == modals[i]) {
            modals[i].style.display = "none";
        }
    }
}

// ================================
// Back to Top Button Script
// ================================
// Back to Top functionality
// Back to Top button functionality
document.getElementById("backToTop").addEventListener("click", function () {
  window.scrollTo({
    top: 0,
    behavior: "smooth" // makes it scroll smoothly
  });
});

function toggleProfileMenu() {
  const menu = document.getElementById('profileMenu');
  menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
}
document.addEventListener('click', function(event) {
  const profileContainer = document.querySelector('.profile-container');
  const profileMenu = document.getElementById('profileMenu');
  if (!profileContainer.contains(event.target) && !event.target.closest('a[href="logout.php"]')) {
    profileMenu.style.display = 'none';
  }
});

