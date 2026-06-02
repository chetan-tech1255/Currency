// Mobile menu and responsive welcome message handler
document.addEventListener('DOMContentLoaded', function() {
    const menuToggle = document.getElementById('menuToggle');
    const mobileNav = document.querySelector('.mobile-nav');
    const welcomeMsg = document.getElementById('welcomeMsg');
    
    // Mobile menu toggle
    if (menuToggle && mobileNav) {
        menuToggle.addEventListener('click', function() {
            const isOpen = mobileNav.style.display === 'flex';
            mobileNav.style.display = isOpen ? 'none' : 'flex';
        });
        
        // Close menu when clicking a link
        mobileNav.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', function() {
                mobileNav.style.display = 'none';
            });
        });
    }
    
    // Show welcome message only on mobile
    function updateWelcomeVisibility() {
        if (welcomeMsg) {
            if (window.innerWidth <= 768) {
                welcomeMsg.classList.add('visible');
            } else {
                welcomeMsg.classList.remove('visible');
            }
        }
    }
    
    updateWelcomeVisibility();
    window.addEventListener('resize', updateWelcomeVisibility);
});
