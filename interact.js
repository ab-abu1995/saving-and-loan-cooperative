// Scroll to top function
function scrollToTop() {
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}

// Header scroll effect
const header = document.getElementById('mainHeader');
window.addEventListener('scroll', () => {
    if (window.scrollY > 50) {
        header.classList.add('scrolled');
    } else {
        header.classList.remove('scrolled');
    }
});

// Mobile menu functionality
const mobileMenuBtn = document.getElementById('mobileMenuBtn');
const navContainer = document.getElementById('navContainer');
const navLinks = document.querySelectorAll('.nav-link');

// Toggle mobile menu
mobileMenuBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    navContainer.classList.toggle('active');
    mobileMenuBtn.innerHTML = navContainer.classList.contains('active') 
        ? '<i class="fas fa-times"></i>' 
        : '<i class="fas fa-bars"></i>';
});

// Close mobile menu when clicking links
navLinks.forEach(link => {
    link.addEventListener('click', () => {
        navContainer.classList.remove('active');
        mobileMenuBtn.innerHTML = '<i class="fas fa-bars"></i>';
        
        // Update active link
        navLinks.forEach(l => l.classList.remove('active'));
        link.classList.add('active');
    });
});

// Close mobile menu when clicking outside
document.addEventListener('click', (e) => {
    if (!navContainer.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
        navContainer.classList.remove('active');
        mobileMenuBtn.innerHTML = '<i class="fas fa-bars"></i>';
    }
});

// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        e.preventDefault();
        const targetId = this.getAttribute('href');
        if (targetId === '#') return;
        
        const targetElement = document.querySelector(targetId);
        if (targetElement) {
            window.scrollTo({
                top: targetElement.offsetTop - 80,
                behavior: 'smooth'
            });
            
            // Update active nav link
            navLinks.forEach(link => link.classList.remove('active'));
            this.classList.add('active');
        }
    });
});

// Modal Functionality
const heroLoginBtn = document.getElementById('heroLoginBtn');
const heroSignupBtn = document.getElementById('heroSignupBtn');
const loginModal = document.getElementById('loginModal');
const signupModal = document.getElementById('signupModal');
const closeLoginModal = document.getElementById('closeLoginModal');
const closeSignupModal = document.getElementById('closeSignupModal');
const showSignupModal = document.getElementById('showSignupModal');
const showLoginModal = document.getElementById('showLoginModal');

// Open modals
if (heroLoginBtn) {
    heroLoginBtn.addEventListener('click', openLoginModal);
}

if (heroSignupBtn) {
    heroSignupBtn.addEventListener('click', openSignupModal);
}

function openLoginModal() {
    if (loginModal) {
        loginModal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        navContainer.classList.remove('active');
        mobileMenuBtn.innerHTML = '<i class="fas fa-bars"></i>';
    }
}

function openSignupModal() {
    if (signupModal) {
        signupModal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        navContainer.classList.remove('active');
        mobileMenuBtn.innerHTML = '<i class="fas fa-bars"></i>';
    }
}

// Close modals
if (closeLoginModal) {
    closeLoginModal.addEventListener('click', () => {
        loginModal.style.display = 'none';
        document.body.style.overflow = 'auto';
    });
}

if (closeSignupModal) {
    closeSignupModal.addEventListener('click', () => {
        signupModal.style.display = 'none';
        document.body.style.overflow = 'auto';
    });
}

// Switch between modals
if (showSignupModal) {
    showSignupModal.addEventListener('click', (e) => {
        e.preventDefault();
        loginModal.style.display = 'none';
        signupModal.style.display = 'flex';
    });
}

if (showLoginModal) {
    showLoginModal.addEventListener('click', (e) => {
        e.preventDefault();
        signupModal.style.display = 'none';
        loginModal.style.display = 'flex';
    });
}

// Close modal when clicking outside
window.addEventListener('click', (e) => {
    if (e.target === loginModal) {
        loginModal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    if (e.target === signupModal) {
        signupModal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
});

// Form submission handlers
const loginForm = document.getElementById('loginForm');
const signupForm = document.getElementById('signupForm');

// Login form submission
if (loginForm) {
    loginForm.addEventListener('submit', async function(e) {
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        // Show loading state
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Logging in...';
        submitBtn.disabled = true;
        
        // Let form submit normally to PHP
        // PHP will handle validation and redirect
        
        // Reset button after 3 seconds (in case form submission fails)
        setTimeout(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }, 3000);
    });
}

// Signup form submission
if (signupForm) {
    signupForm.addEventListener('submit', async function(e) {
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        // Show loading state
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating account...';
        submitBtn.disabled = true;
        
        // Let form submit normally to PHP
        // PHP will handle validation and redirect
        
        // Reset button after 3 seconds (in case form submission fails)
        setTimeout(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }, 3000);
    });
}

// Animated counter for stats
const counters = document.querySelectorAll('.stat-number');
const speed = 200;

const animateCounter = () => {
    counters.forEach(counter => {
        const target = +counter.getAttribute('data-count');
        if (!target) return;
        
        const count = +counter.innerText.replace(',', '');
        const increment = target / speed;
        
        if (count < target) {
            counter.innerText = Math.ceil(count + increment).toLocaleString();
            setTimeout(animateCounter, 1);
        } else {
            counter.innerText = target.toLocaleString();
        }
    });
};

// Trigger counter animation when stats section is in view
if (document.querySelector('.stats-container')) {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCounter();
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.5 });

    observer.observe(document.querySelector('.stats-container'));
}

// Display form errors from PHP session (if any)
document.addEventListener('DOMContentLoaded', function() {
    // Check URL for error parameters
    const urlParams = new URLSearchParams(window.location.search);
    
    if (urlParams.has('login_error')) {
        openLoginModal();
        setTimeout(() => {
            alert(urlParams.get('login_error'));
        }, 500);
    }
    
    if (urlParams.has('signup_error')) {
        openSignupModal();
        setTimeout(() => {
            alert(urlParams.get('signup_error'));
        }, 500);
    }
    
    // Check if we should open a specific modal
    if (urlParams.has('show') && urlParams.get('show') === 'login') {
        openLoginModal();
    }
    
    if (urlParams.has('show') && urlParams.get('show') === 'signup') {
        openSignupModal();
    }
});

// Optional: Add form validation before submission
function validateLoginForm() {
    const phone = document.getElementById('memberId').value;
    const password = document.getElementById('password').value;
    
    if (!phone || !password) {
        alert('Please fill in all fields');
        return false;
    }
    
    // Simple phone validation (adjust for your country)
    if (phone.length < 10) {
        alert('Please enter a valid phone number');
        return false;
    }
    
    return true;
}

function validateSignupForm() {
    const fullName = document.getElementById('fullName').value;
    const email = document.getElementById('email').value;
    const phone = document.getElementById('phone').value;
    const password = document.getElementById('signupPassword').value;
    
    if (!fullName || !email || !phone || !password) {
        alert('Please fill in all fields');
        return false;
    }
    
    // Email validation
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        alert('Please enter a valid email address');
        return false;
    }
    
    // Phone validation
    if (phone.length < 10) {
        alert('Please enter a valid phone number');
        return false;
    }
    
    // Password strength (minimum 6 characters)
    if (password.length < 6) {
        alert('Password must be at least 6 characters long');
        return false;
    }
    
    return true;
}

// Add validation to forms
if (loginForm) {
    loginForm.addEventListener('submit', function(e) {
        if (!validateLoginForm()) {
            e.preventDefault();
            return false;
        }
        return true;
    });
}

if (signupForm) {
    signupForm.addEventListener('submit', function(e) {
        if (!validateSignupForm()) {
            e.preventDefault();
            return false;
        }
        return true;
    });
}