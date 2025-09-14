// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all components
    initLoadingScreen();
    initNavigation();
    initVantaBackground();
    initCustomCursor();
    initCounters();
    initTabs();
    initTestimonialSlider();
    initScrollAnimations();
    initToastNotifications();
    initFormValidation();
    initRoleCardAnimations();
    initVideoModal();
    animateCTASection();
    addAnimationClasses();
    initIntersectionObserver();

    // Show welcome message after load
    setTimeout(() => {
        showToast('Welcome to PathSeeker! Start your career journey today.');
    }, 2000);
});

// Initialize loading screen
function initLoadingScreen() {
    const loadingElement = document.getElementById('loading');
    let progress = 0;
    const interval = setInterval(() => {
        progress += Math.random() * 15;
        if (progress >= 100) {
            clearInterval(interval);
            loadingElement.style.opacity = '0';
            loadingElement.style.visibility = 'hidden';
            document.body.classList.add('loaded');
        }
    }, 200);
}

// Initialize navigation
function initNavigation() {
    const navToggle = document.getElementById('nav-toggle');
    const navMenu = document.getElementById('nav-menu');
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            navToggle.querySelector('i').classList.toggle('fa-bars');
            navToggle.querySelector('i').classList.toggle('fa-times');
        });
        const navLinks = document.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            link.addEventListener('click', () => {
                navMenu.classList.remove('active');
                navToggle.querySelector('i').classList.add('fa-bars');
                navToggle.querySelector('i').classList.remove('fa-times');
            });
        });
    }
    window.addEventListener('scroll', () => {
        const header = document.querySelector('.header');
        if (window.scrollY > 50) {
            header.style.background = 'rgba(255, 255, 255, 0.98)';
            header.style.boxShadow = '0 2px 10px rgba(0, 0, 0, 0.1)';
        } else {
            header.style.background = 'rgba(255, 255, 255, 0.95)';
            header.style.boxShadow = '0 4px 6px rgba(0, 0, 0, 0.1)';
        }
    });
}

// Initialize Vanta.js background
function initVantaBackground() {
    if (typeof VANTA !== 'undefined') {
        window.vantaEffect = VANTA.BIRDS({
            el: "#vanta-bg",
            mouseControls: true,
            touchControls: true,
            gyroControls: false,
            minHeight: 200.00,
            minWidth: 200.00,
            scale: 1.00,
            scaleMobile: 1.00,
            backgroundColor: 0xf5f7fa,
            color1: 0x4361ee,
            color2: 0x7209b7,
            birdSize: 1.50,
            wingSpan: 20.00,
            speedLimit: 5.00,
            separation: 50.00,
            alignment: 30.00,
            cohesion: 30.00,
            quantity: 3.00
        });
    }
}

// Initialize custom cursor
function initCustomCursor() {
    const cursorDot = document.querySelector("[data-cursor-dot]");
    const cursorOutline = document.querySelector("[data-cursor-outline]");
    if (!cursorDot || !cursorOutline) return;
    if (window.matchMedia("(pointer: fine)").matches) {
        window.addEventListener("mousemove", function(e) {
            const posX = e.clientX;
            const posY = e.clientY;
            cursorDot.style.left = `${posX}px`;
            cursorDot.style.top = `${posY}px`;
            cursorOutline.animate({ left: `${posX}px`, top: `${posY}px` }, { duration: 500, fill: "forwards" });
        });
        const interactiveElements = document.querySelectorAll("a, button, .btn, input, textarea, select, .role-card, .feature, .tab-header");
        interactiveElements.forEach(element => {
            element.addEventListener("mouseenter", () => {
                cursorDot.classList.add("cursor-hover");
                cursorOutline.classList.add("cursor-hover");
            });
            element.addEventListener("mouseleave", () => {
                cursorDot.classList.remove("cursor-hover");
                cursorOutline.classList.remove("cursor-hover");
            });
        });
    } else {
        cursorDot.style.display = 'none';
        cursorOutline.style.display = 'none';
    }
}

// Initialize counter animations
function initCounters() {
    const counters = document.querySelectorAll('.stat-number');
    if (counters.length === 0) return;
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCounters();
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.5 });
    const statsSection = document.querySelector('.hero-stats');
    if (statsSection) {
        observer.observe(statsSection);
    }
}

function animateCounters() {
    const counters = document.querySelectorAll('.stat-number');
    const speed = 200;
    counters.forEach(counter => {
        const target = parseInt(counter.getAttribute('data-count'));
        const count = parseInt(counter.innerText);
        const increment = Math.ceil(target / speed);
        let currentCount = count;
        const updateCount = () => {
            if (currentCount < target) {
                currentCount += increment;
                if (currentCount > target) currentCount = target;
                counter.innerText = currentCount;
                setTimeout(updateCount, 20);
            }
        };
        updateCount();
    });
}

// Initialize tab functionality
function initTabs() {
    const tabHeaders = document.querySelectorAll('.tab-header');
    const tabContents = document.querySelectorAll('.tab-content');
    if (tabHeaders.length === 0 || tabContents.length === 0) return;
    tabHeaders.forEach(header => {
        header.addEventListener('click', () => {
            const tabId = header.getAttribute('data-tab');
            tabHeaders.forEach(h => h.classList.remove('active'));
            tabContents.forEach(c => c.classList.remove('active'));
            header.classList.add('active');
            document.getElementById(tabId).classList.add('active');
        });
    });
}

// Initialize testimonial slider
function initTestimonialSlider() {
    const testimonials = document.querySelectorAll('.testimonial');
    const prevButton = document.querySelector('.testimonial-prev');
    const nextButton = document.querySelector('.testimonial-next');
    if (testimonials.length <= 1) return;
    let currentIndex = 0;
    function showTestimonial(index) {
        testimonials.forEach(testimonial => testimonial.classList.remove('active'));
        if (index < 0) {
            currentIndex = testimonials.length - 1;
        } else if (index >= testimonials.length) {
            currentIndex = 0;
        } else {
            currentIndex = index;
        }
        testimonials[currentIndex].classList.add('active');
    }
    if (prevButton && nextButton) {
        prevButton.addEventListener('click', () => showTestimonial(currentIndex - 1));
        nextButton.addEventListener('click', () => showTestimonial(currentIndex + 1));
    }
    setInterval(() => showTestimonial(currentIndex + 1), 5000);
}

// Initialize scroll animations
function initScrollAnimations() {
    const animatedElements = document.querySelectorAll('.fade-in');
    if (animatedElements.length === 0) return;
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                if (entry.target.parentElement.classList.contains('roles-grid')) {
                    const index = Array.from(entry.target.parentElement.children).indexOf(entry.target);
                    entry.target.style.transitionDelay = `${index * 0.1}s`;
                }
            }
        });
    }, { threshold: 0.1 });
    animatedElements.forEach(element => observer.observe(element));
}

// Initialize toast notifications
function initToastNotifications() { }

function showToast(message, duration = 3000) {
    const toast = document.getElementById('toast');
    const toastMessage = document.getElementById('toast-message');
    if (!toast || !toastMessage) return;
    toastMessage.textContent = message;
    toast.classList.add('show');
    setTimeout(() => hideToast(), duration);
}
function hideToast() {
    const toast = document.getElementById('toast');
    if (toast) toast.classList.remove('show');
}

// Smooth scrolling for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        e.preventDefault();
        const targetId = this.getAttribute('href');
        if (targetId === '#') return;
        const targetElement = document.querySelector(targetId);
        if (targetElement) {
            const headerHeight = document.querySelector('.header').offsetHeight;
            const targetPosition = targetElement.getBoundingClientRect().top + window.pageYOffset - headerHeight;
            window.scrollTo({ top: targetPosition, behavior: 'smooth' });
            if (history.pushState) {
                history.pushState(null, null, targetId);
            } else {
                location.hash = targetId;
            }
        }
    });
});

// Form validation
function initFormValidation() {
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const inputs = this.querySelectorAll('input[required], textarea[required], select[required]');
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    isValid = false;
                    input.classList.add('error');
                    if (!input.nextElementSibling || !input.nextElementSibling.classList.contains('error-message')) {
                        const errorMessage = document.createElement('span');
                        errorMessage.classList.add('error-message');
                        errorMessage.textContent = 'This field is required';
                        errorMessage.style.color = 'var(--danger)';
                        errorMessage.style.fontSize = '0.8rem';
                        errorMessage.style.marginTop = '0.25rem';
                        errorMessage.style.display = 'block';
                        input.parentNode.insertBefore(errorMessage, input.nextSibling);
                    }
                } else {
                    input.classList.remove('error');
                    if (input.nextElementSibling && input.nextElementSibling.classList.contains('error-message')) {
                        input.nextElementSibling.remove();
                    }
                }
            });
            if (!isValid) {
                e.preventDefault();
                showToast('Please fill in all required fields', 3000);
            }
        });
    });
}

// Role card animations
function initRoleCardAnimations() {
    const roleCards = document.querySelectorAll('.role-card');
    roleCards.forEach(card => {
        card.addEventListener('mouseenter', () => {
            card.style.transform = 'translateY(-10px) scale(1.02)';
            card.style.boxShadow = '0 20px 30px rgba(0, 0, 0, 0.15)';
        });
        card.addEventListener('mouseleave', () => {
            if (card.classList.contains('highlighted')) {
                card.style.transform = 'scale(1.05)';
            } else {
                card.style.transform = 'translateY(0) scale(1)';
            }
            card.style.boxShadow = 'var(--shadow)';
        });
    });
}

// ✅ Fixed Video Modal
function initVideoModal() {
    const videoButtons = document.querySelectorAll('[href="#video-tour"]');
    if (videoButtons.length === 0) return;

    const videoModal = document.createElement('div');
    videoModal.className = 'video-modal hidden';
    videoModal.innerHTML = `
        <div class="video-modal-overlay"></div>
        <div class="video-modal-content">
            <span class="video-modal-close">&times;</span>
            <div class="video-container">
                <iframe id="video-iframe" width="560" height="315"
                    src=""
                    title="YouTube video player"
                    frameborder="0"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen></iframe>
            </div>
        </div>
    `;
    document.body.appendChild(videoModal);

    const iframe = videoModal.querySelector("#video-iframe");
    const closeBtn = videoModal.querySelector(".video-modal-close");
    const overlay = videoModal.querySelector(".video-modal-overlay");

    function closeModal() {
        iframe.src = "";
        videoModal.classList.add("hidden");
        document.body.style.overflow = "";
    }

    videoButtons.forEach(btn => {
        btn.addEventListener("click", (e) => {
            e.preventDefault();
            iframe.src = "https://www.youtube.com/embed/zhpcgpqWc1Q?autoplay=1";
            videoModal.classList.remove("hidden");
            document.body.style.overflow = "hidden";
        });
    });

    closeBtn.addEventListener("click", closeModal);
    overlay.addEventListener("click", closeModal);
    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape" && !videoModal.classList.contains("hidden")) {
            closeModal();
        }
    });
}

// CTA Section Animation
function animateCTASection() {
    const ctaSection = document.querySelector('.cta-section');
    if (!ctaSection) return;
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate_animated', 'animate_pulse');
                setTimeout(() => {
                    entry.target.classList.remove('animate_animated', 'animate_pulse');
                }, 1000);
            }
        });
    }, { threshold: 0.5 });
    observer.observe(ctaSection);
}

// Animation Classes
function addAnimationClasses() {
    const heroTitle = document.querySelector('.hero-title');
    if (heroTitle) heroTitle.classList.add('animate_animated', 'animate_fadeInDown');
    const heroDescription = document.querySelector('.hero-description');
    if (heroDescription) {
        heroDescription.classList.add('animate_animated', 'animate_fadeInUp');
        heroDescription.style.animationDelay = '0.3s';
    }
    const heroButtons = document.querySelectorAll('.hero-actions .btn');
    heroButtons.forEach((button, index) => {
        button.classList.add('animate_animated', 'animate_fadeInUp');
        button.style.animationDelay = `${0.6 + (index * 0.1)}s`;
    });
}

// Intersection Observer for animations
function initIntersectionObserver() {
    const animatedElements = document.querySelectorAll('.animate__animated');
    if (animatedElements.length === 0) return;
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const animationClass = Array.from(entry.target.classList).find(cls => cls.startsWith('animate__'));
                if (animationClass) {
                    entry.target.style.visibility = 'visible';
                }
            }
        });
    }, { threshold: 0.1 });
    animatedElements.forEach(element => {
        element.style.visibility = 'hidden';
        observer.observe(element);
    });
}

// Resize Vanta
window.addEventListener('resize', function() {
    if (window.vantaEffect) {
        window.vantaEffect.resize();
    }
});

// About section animations and functionality
document.addEventListener('DOMContentLoaded', function() {
  // Tab functionality for about section
  const tabHeaders = document.querySelectorAll('.ps-info-tabs .ps-tab-header');
  const tabContents = document.querySelectorAll('.ps-info-tabs .ps-tab-content');
  
  tabHeaders.forEach(header => {
    header.addEventListener('click', () => {
      const tabId = header.getAttribute('data-tab');
      
      // Remove active class from all headers and contents
      tabHeaders.forEach(h => h.classList.remove('active'));
      tabContents.forEach(c => c.classList.remove('active'));
      
      // Add active class to clicked header and corresponding content
      header.classList.add('active');
      document.getElementById(tabId).classList.add('active');
    });
  });
  
  // Animate stats when about section comes into view
  const aboutSection = document.querySelector('.ps-about-section');
  const statItems = document.querySelectorAll('.ps-stat-item');
  const statNumbers = document.querySelectorAll('.ps-stat-number');
  
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          // Animate stat items with delays
          statItems.forEach(item => {
            const delay = item.getAttribute('data-delay') || 0;
            setTimeout(() => {
              item.style.animation = 'ps-fadeInUp 0.8s ease forwards';
            }, parseInt(delay));
          });
          
          // Animate counting numbers
          statNumbers.forEach(stat => {
            const target = parseInt(stat.getAttribute('data-count'));
            const duration = 2000;
            const increment = target / (duration / 16);
            let current = 0;
            
            const timer = setInterval(() => {
              current += increment;
              if (current >= target) {
                clearInterval(timer);
                current = target;
              }
              stat.textContent = Math.floor(current);
            }, 16);
          });
          
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.3 });
    
    observer.observe(aboutSection);
  }
  
  // Team member hover effect for touch devices
  const teamMembers = document.querySelectorAll('.ps-team-member');
  teamMembers.forEach(member => {
    member.addEventListener('touchstart', function() {
      this.classList.toggle('hover');
    }, { passive: true });
  });
});
// Contact Form Validation with Debugging
function initContactForm() {
    const contactForm = document.getElementById('contactForm');
    if (!contactForm) {
        console.error('Contact form not found!');
        return;
    }

    console.log('Contact form initialized');

    // Form elements
    const nameInput = document.getElementById('name');
    const emailInput = document.getElementById('email');
    const phoneInput = document.getElementById('phone');
    const subjectInput = document.getElementById('subject');
    const messageInput = document.getElementById('message');
    const submitBtn = document.getElementById('submitBtn');
    const submitText = document.getElementById('submitText');
    const submitSpinner = document.getElementById('submitSpinner');

    // Check if all elements exist
    if (!nameInput || !emailInput || !subjectInput || !messageInput) {
        console.error('Form elements missing!');
        return;
    }

    // Validation patterns
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    // const phonePattern = /^(\+92[\-\s]?)?[3]\d{2}[\-\s]?\d{7}$/;
    // const namePattern = /^[a-zA-Z\s]{2,100}$/;

    // Error messages
    const errorMessages = {
        name: 'Please enter a valid name (2-100 characters, letters and spaces only)',
        email: 'Please enter a valid email address',
        phone: 'Please enter a valid Pakistan mobile number (e.g., 03001234567 or ‪+923001234567‬)',
        subject: 'Please enter a subject (5-200 characters)',
        message: 'Please enter a message (10-2000 characters)'
    };

    // Validate individual field
    function validateField(field, pattern, minLength, maxLength) {
        const value = field.value.trim();
        const errorElement = document.getElementById(`${field.id}-error`);

        // Clear previous error
        field.classList.remove('error');
        if (errorElement) errorElement.textContent = '';

        // Check required field
        if (field.hasAttribute('required') && !value) {
            field.classList.add('error');
            if (errorElement) errorElement.textContent = 'This field is required';
            return false;
        }

        // Check field not required but has value
        if (!field.hasAttribute('required') && !value) {
            return true; // Optional field with no value is valid
        }

        // Check pattern
        if (pattern && !pattern.test(value)) {
            field.classList.add('error');
            if (errorElement) errorElement.textContent = errorMessages[field.id];
            console.log(`Validation failed for ${field.id}:`, value);
            return false;
        }

        // Check length
        if ((minLength && value.length < minLength) || (maxLength && value.length > maxLength)) {
            field.classList.add('error');
            if (errorElement) errorElement.textContent = errorMessages[field.id];
            console.log(`Length validation failed for ${field.id}:`, value.length);
            return false;
        }

        return true;
    }

    // Validate entire form
    function validateForm() {
        console.log('Validating form...');
        let isValid = true;

        // Validate each field
        if (!validateField(nameInput, namePattern, 2, 100)) {
            console.log('Name validation failed');
            isValid = false;
        }
        if (!validateField(emailInput, emailPattern, 5, 150)) {
            console.log('Email validation failed');
            isValid = false;
        }
        if (phoneInput && phoneInput.value.trim() && !validateField(phoneInput, phonePattern, 10, 15)) {
            console.log('Phone validation failed');
            isValid = false;
        }
        if (!validateField(subjectInput, null, 5, 200)) {
            console.log('Subject validation failed');
            isValid = false;
        }
        if (!validateField(messageInput, null, 10, 2000)) {
            console.log('Message validation failed');
            isValid = false;
        }

        console.log('Form validation result:', isValid);
        return isValid;
    }

    // Real-time validation
    nameInput.addEventListener('blur', () => validateField(nameInput, namePattern, 2, 100));
    emailInput.addEventListener('blur', () => validateField(emailInput, emailPattern, 5, 150));
    if (phoneInput) {
        phoneInput.addEventListener('blur', () => {
            if (phoneInput.value.trim()) validateField(phoneInput, phonePattern, 10, 15);
        });
    }
    subjectInput.addEventListener('blur', () => validateField(subjectInput, null, 5, 200));
    messageInput.addEventListener('blur', () => validateField(messageInput, null, 10, 2000));

    // Form submission
    contactForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        console.log('Form submission started');

        // Validate form
        if (!validateForm()) {
            showToast('Please fix the errors in the form', 3000);
            console.log('Form validation failed, preventing submission');
            return;
        }

        // Show loading state
        submitText.textContent = 'Sending...';
        submitSpinner.classList.remove('hidden');
        submitBtn.disabled = true;
        console.log('Showing loading state');

        try {
            // Create FormData object
            const formData = new FormData(this);
            console.log('Form data:', Object.fromEntries(formData));

            // Send AJAX request
            console.log('Sending AJAX request to process_contact.php');
            const response = await fetch('process_contact.php', {
                method: 'POST',
                body: formData
            });

            console.log('Response received:', response.status);
            const result = await response.json();
            console.log('Response result:', result);

            if (result.success) {
                // Show success message
                showToast('Message sent successfully! We\'ll get back to you soon.', 5000);
                console.log('Form submitted successfully');

                // Reset form
                contactForm.reset();

                // Clear error messages
                document.querySelectorAll('.error-message').forEach(el => {
                    el.textContent = '';
                });

                document.querySelectorAll('.error').forEach(el => {
                    el.classList.remove('error');
                });
            } else {
                // Show error message
                showToast(result.message || 'Error sending message. Please try again.', 5000);
                console.log('Form submission failed:', result.message);

                // Show field errors if available
                if (result.errors) {
                    Object.keys(result.errors).forEach(field => {
                        const errorElement = document.getElementById(`${field}-error`);
                        if (errorElement) {
                            errorElement.textContent = result.errors[field];
                        }
                    });
                }
            }
        } catch (error) {
            console.error('Network error:', error);
            showToast('Network error. Please check your connection and try again.', 5000);
        } finally {
            // Reset button state
            submitText.textContent = 'Send Message';
            submitSpinner.classList.add('hidden');
            submitBtn.disabled = false;
            console.log('Reset button state');
        }
    });
}

// Initialize contact form when DOM is loaded
document.addEventListener('DOMContentLoaded', function () {
    console.log('DOM loaded, initializing contact form');
    initContactForm();
});