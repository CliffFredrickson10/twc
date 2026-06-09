// The Wedding Collective - Main JavaScript

document.addEventListener('DOMContentLoaded', function() {
    const mainHeader = document.querySelector('.main-header');

    function syncHeaderState() {
        if (!mainHeader) {
            return;
        }

        if (window.scrollY > 40) {
            mainHeader.classList.add('header-minimized');
            mainHeader.classList.add('header-scrolled');
        } else {
            mainHeader.classList.remove('header-minimized');
            mainHeader.classList.remove('header-scrolled');
        }
    }

    // Apply initial state and keep header compact while scrolling.
    syncHeaderState();
    window.addEventListener('scroll', syncHeaderState, { passive: true });
    
    // Mobile Navigation Toggle
    const mobileToggle = document.querySelector('.mobile-toggle');
    const navMenu = document.querySelector('.nav-menu');
    
    if (mobileToggle && navMenu) {
        mobileToggle.addEventListener('click', function() {
            navMenu.classList.toggle('active');
            this.classList.toggle('active');
        });
        
        // Close menu when clicking outside
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.navbar')) {
                navMenu.classList.remove('active');
                mobileToggle.classList.remove('active');
            }
        });
        
        // Close menu when clicking on a link
        const navLinks = navMenu.querySelectorAll('a');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                navMenu.classList.remove('active');
                mobileToggle.classList.remove('active');
            });
        });
    }
    
    // Smooth Scrolling for anchor links
    const anchorLinks = document.querySelectorAll('a[href^="#"]');
    anchorLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href');
            if (targetId !== '#') {
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    e.preventDefault();
                    targetElement.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }
        });
    });
    
    // Form validation enhancement
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#d9534f';
                } else {
                    field.style.borderColor = '';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields');
            }
        });
        
        // Reset border color on input
        const inputs = form.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                this.style.borderColor = '';
            });
        });
    });
    
    // Add animation on scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -100px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    // Observe elements for animation
    const animateElements = document.querySelectorAll('.service-card, .location-card, .category-card, .tip-card');
    animateElements.forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(el);
    });
    
    // Disable past dates in date picker
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        const today = new Date();
        const tomorrow = new Date(today);
        tomorrow.setDate(tomorrow.getDate() + 1);
        const minDate = tomorrow.toISOString().split('T')[0];
        input.setAttribute('min', minDate);
    });

    // FAQ accordion (homepage)
    const faqQuestions = document.querySelectorAll('.home-faq-section .faq-question');
    faqQuestions.forEach(button => {
        button.addEventListener('click', function() {
            const isExpanded = this.getAttribute('aria-expanded') === 'true';
            const answerId = this.getAttribute('aria-controls');
            const answer = answerId ? document.getElementById(answerId) : null;

            this.setAttribute('aria-expanded', String(!isExpanded));
            if (answer) {
                answer.hidden = isExpanded;
            }
        });
    });

    // Testimonial arrows
    const voicesGrid = document.querySelector('.collective-voices-grid');
    const voicesPrev = document.querySelector('[data-voices-dir="prev"]');
    const voicesNext = document.querySelector('[data-voices-dir="next"]');

    if (voicesGrid && voicesPrev && voicesNext) {
        const getScrollStep = () => {
            const firstCard = voicesGrid.querySelector('.voice-card');
            if (!firstCard) {
                return Math.max(voicesGrid.clientWidth * 0.9, 280);
            }

            const gridStyles = window.getComputedStyle(voicesGrid);
            const rawGap = gridStyles.columnGap && gridStyles.columnGap !== 'normal'
                ? parseFloat(gridStyles.columnGap)
                : parseFloat(gridStyles.gap) || 0;

            return firstCard.getBoundingClientRect().width + rawGap;
        };

        voicesPrev.addEventListener('click', () => {
            voicesGrid.scrollBy({ left: -getScrollStep(), behavior: 'smooth' });
        });

        voicesNext.addEventListener('click', () => {
            voicesGrid.scrollBy({ left: getScrollStep(), behavior: 'smooth' });
        });
    }

    // Hero highlighted word switch ("the" <-> "your")
    const heroSwitchWord = document.getElementById('hero-switch-word');
    if (heroSwitchWord) {
        const wordA = (heroSwitchWord.dataset.wordA || 'the').trim();
        const wordB = (heroSwitchWord.dataset.wordB || 'your').trim();
        const words = [wordA, wordB];
        let index = words.findIndex(word => word.toLowerCase() === heroSwitchWord.textContent.trim().toLowerCase());
        if (index < 0) {
            index = 0;
            heroSwitchWord.textContent = words[index];
        }

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const changeDelay = 3200;

        window.setInterval(() => {
            index = (index + 1) % words.length;

            if (prefersReducedMotion) {
                heroSwitchWord.textContent = words[index];
                return;
            }

            heroSwitchWord.classList.add('is-fading');
            window.setTimeout(() => {
                heroSwitchWord.textContent = words[index];
                heroSwitchWord.classList.remove('is-fading');
            }, 180);
        }, changeDelay);
    }
    
});

// Add mobile menu styles dynamically when menu is active
const style = document.createElement('style');
style.textContent = `
    @media (max-width: 768px) {
        .nav-menu.active {
            display: flex;
            flex-direction: column;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background-color: white;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            padding: 1.5rem;
            gap: 1rem;
        }
        
        .mobile-toggle.active span:nth-child(1) {
            transform: rotate(45deg) translate(5px, 5px);
        }
        
        .mobile-toggle.active span:nth-child(2) {
            opacity: 0;
        }
        
        .mobile-toggle.active span:nth-child(3) {
            transform: rotate(-45deg) translate(7px, -7px);
        }
    }
`;
document.head.appendChild(style);
