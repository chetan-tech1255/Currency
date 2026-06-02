// Common button event handlers
document.addEventListener('DOMContentLoaded', function() {
    const loginBtn = document.querySelector('.login-btn');
    const registerBtn = document.querySelector('.register-btn');
    
    if (loginBtn) {
        loginBtn.addEventListener('click', function(e) {
            console.log('✓ Login button clicked at:', new Date().toLocaleTimeString());
        });
        
        loginBtn.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.1)';
            this.style.background = '#d4af37';

        });
        
        loginBtn.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
            this.style.background = '#fff';
        });
    }
    
    if (registerBtn) {
        registerBtn.addEventListener('click', function(e) {
            console.log('✓ Register button clicked at:', new Date().toLocaleTimeString());
        });
        
        registerBtn.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.1)';
            this.style.background = '#d4af37';
        });
        
        registerBtn.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
            this.style.background = '#fff';
        });
    }
    
    console.log('✓ Login & Register buttons initialized with event listeners');
});
