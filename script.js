// Mobile Navigation Toggle
const hamburger = document.querySelector('.hamburger');
const navMenu = document.querySelector('.nav-menu');

hamburger.addEventListener('click', () => {
    hamburger.classList.toggle('active');
    navMenu.classList.toggle('active');
});

// Close mobile menu when clicking on a link
document.querySelectorAll('.nav-link').forEach(link => {
    link.addEventListener('click', () => {
        hamburger.classList.remove('active');
        navMenu.classList.remove('active');
    });
});

// Smooth scrolling for navigation links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            const offsetTop = target.offsetTop - 80; // Account for fixed navbar
            window.scrollTo({
                top: offsetTop,
                behavior: 'smooth'
            });
        }
    });
});

// Navbar background change on scroll
window.addEventListener('scroll', () => {
    const navbar = document.querySelector('.navbar');
    if (window.scrollY > 100) {
        navbar.style.background = 'rgba(10, 10, 10, 0.98)';
        navbar.style.boxShadow = '0 8px 32px rgba(0, 0, 0, 0.3)';
    } else {
        navbar.style.background = 'rgba(10, 10, 10, 0.95)';
        navbar.style.boxShadow = '0 4px 20px rgba(0, 0, 0, 0.3)';
    }
});

// Simple fade-in animation for sections
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('fade-in-up');
        }
    });
}, observerOptions);

// Observe all sections for animation (excluding footer)
document.querySelectorAll('section:not(.footer)').forEach(section => {
    observer.observe(section);
});

// Stats counter animation
const statNumbers = document.querySelectorAll('.stat-number');
const statsSection = document.querySelector('.stats');

const statsObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            statNumbers.forEach((stat, index) => {
                setTimeout(() => {
                    const target = parseInt(stat.textContent);
                    const increment = target / 30;
                    let current = 0;
                    
                    const updateCounter = () => {
                        if (current < target) {
                            current += increment;
                            stat.textContent = Math.ceil(current) + (stat.textContent.includes('%') ? '%' : '+');
                            requestAnimationFrame(updateCounter);
                        } else {
                            stat.textContent = stat.textContent.includes('%') ? target + '%' : target + '+';
                        }
                    };
                    
                    updateCounter();
                }, index * 200);
            });
            statsObserver.unobserve(entry.target);
        }
    });
}, { threshold: 0.5 });

if (statsSection) {
    statsObserver.observe(statsSection);
}

// Experience Navigation Functionality
document.addEventListener('DOMContentLoaded', function() {
    // Experience tab navigation
    const expNavBtns = document.querySelectorAll('.exp-nav-btn');
    const expContents = document.querySelectorAll('.exp-content');
    
    expNavBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const targetRole = btn.getAttribute('data-role');
            
            // Remove active class from all buttons and contents
            expNavBtns.forEach(b => b.classList.remove('active'));
            expContents.forEach(c => c.classList.remove('active'));
            
            // Add active class to clicked button and target content
            btn.classList.add('active');
            const targetContent = document.getElementById(targetRole);
            if (targetContent) {
                targetContent.classList.add('active');
                
                // Add entrance animation
                targetContent.style.animation = 'none';
                targetContent.offsetHeight; // Trigger reflow
                targetContent.style.animation = 'fadeInUp 0.6s ease-out';
            }
        });
    });
    
    // Animate achievement cards on scroll
    const achievementCards = document.querySelectorAll('.achievement-card');
    const achievementObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry, index) => {
            if (entry.isIntersecting) {
                setTimeout(() => {
                    entry.target.style.opacity = '0';
                    entry.target.style.transform = 'translateY(30px)';
                    entry.target.style.transition = 'all 0.6s ease';
                    
                    setTimeout(() => {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }, 100);
                }, index * 150);
            }
        });
    }, { threshold: 0.3 });
    
    achievementCards.forEach(card => {
        achievementObserver.observe(card);
    });
    
    // Animate skill bubbles on hover
    const skillBubbles = document.querySelectorAll('.skill-bubble');
    skillBubbles.forEach(bubble => {
        bubble.addEventListener('mouseenter', () => {
            bubble.style.transform = 'translateY(-3px) scale(1.05)';
        });
        
        bubble.addEventListener('mouseleave', () => {
            bubble.style.transform = 'translateY(0) scale(1)';
        });
    });
    
    // Stats counter animation for experience stats
    const expStatNumbers = document.querySelectorAll('.exp-stats .stat-number');
    const expHeroObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                expStatNumbers.forEach((stat, index) => {
                    setTimeout(() => {
                        const target = stat.textContent;
                        if (target.includes('%')) {
                            const numTarget = parseInt(target);
                            animateNumber(stat, 0, numTarget, '%');
                        } else if (target.includes('+')) {
                            const numTarget = parseInt(target);
                            animateNumber(stat, 0, numTarget, '+');
                        } else {
                            const numTarget = parseInt(target);
                            animateNumber(stat, 0, numTarget, '');
                        }
                    }, index * 300);
                });
                expHeroObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.5 });
    
    const expHero = document.querySelector('.exp-hero');
    if (expHero) {
        expHeroObserver.observe(expHero);
    }
    
    // Number animation function
    function animateNumber(element, start, end, suffix) {
        const duration = 1500;
        const startTime = performance.now();
        
        function updateNumber(currentTime) {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            
            const current = Math.floor(start + (end - start) * easeOutQuart(progress));
            element.textContent = current + suffix;
            
            if (progress < 1) {
                requestAnimationFrame(updateNumber);
            }
        }
        
        requestAnimationFrame(updateNumber);
    }
    
    function easeOutQuart(t) {
        return 1 - Math.pow(1 - t, 4);
    }
});









// Active navigation highlighting
function updateActiveNav() {
    const sections = document.querySelectorAll('section[id]');
    const navLinks = document.querySelectorAll('.nav-link');
    
    let current = '';
    
    sections.forEach(section => {
        const sectionTop = section.offsetTop - 100;
        const sectionHeight = section.clientHeight;
        
        if (window.scrollY >= sectionTop && window.scrollY < sectionTop + sectionHeight) {
            current = section.getAttribute('id');
        }
    });
    
    navLinks.forEach(link => {
        link.classList.remove('active');
        if (link.getAttribute('href') === `#${current}`) {
            link.classList.add('active');
        }
    });
}

window.addEventListener('scroll', updateActiveNav);

// Protect footer from scroll-based changes
window.addEventListener('scroll', () => {
    const footer = document.querySelector('.footer');
    if (footer) {
        // Ensure footer always maintains its enhanced styling
        footer.style.setProperty('background', 'linear-gradient(135deg, #0a0a0a 0%, #1a1a2e 50%, #16213e 100%)', 'important');
        footer.style.setProperty('display', 'block', 'important');
        footer.style.setProperty('visibility', 'visible', 'important');
        footer.style.setProperty('opacity', '1', 'important');
        footer.style.setProperty('transform', 'none', 'important');
    }
});

// Add active state styles to CSS
const style = document.createElement('style');
style.textContent = `
    .nav-link.active {
        color: var(--primary-color) !important;
    }
    
    .nav-link.active::after {
        width: 100% !important;
    }
    

`;
document.head.appendChild(style);

// Initialize page
document.addEventListener('DOMContentLoaded', () => {
    console.log('Portfolio loaded successfully!');
    
    // Protect footer from JavaScript overrides
    const footer = document.querySelector('.footer');
    if (footer) {
        // Set important styles to prevent JavaScript from overriding
        footer.style.setProperty('background', 'linear-gradient(135deg, #0a0a0a 0%, #1a1a2e 50%, #16213e 100%)', 'important');
        footer.style.setProperty('color', 'white', 'important');
        footer.style.setProperty('padding', '5rem 0 2rem', 'important');
        footer.style.setProperty('position', 'relative', 'important');
        footer.style.setProperty('overflow', 'hidden', 'important');
        footer.style.setProperty('border-top', '1px solid rgba(120, 211, 255, 0.2)', 'important');
        footer.style.setProperty('min-height', '400px', 'important');
        footer.style.setProperty('display', 'block', 'important');
        footer.style.setProperty('visibility', 'visible', 'important');
        
        // Protect footer content
        const footerContent = footer.querySelector('.footer-content');
        if (footerContent) {
            footerContent.style.setProperty('display', 'block', 'important');
            footerContent.style.setProperty('visibility', 'visible', 'important');
        }
        
        // Protect footer sections
        const footerTop = footer.querySelector('.footer-top');
        if (footerTop) {
            footerTop.style.setProperty('display', 'grid', 'important');
            footerTop.style.setProperty('visibility', 'visible', 'important');
        }
    }
    
    // Add simple hover effects
    document.querySelectorAll('.skill-category, .project-card, .stat-item').forEach(element => {
        element.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
        });
        
        element.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
    
    // Contact section animations
    const contactCards = document.querySelectorAll('.contact-card');
    const contactStats = document.querySelectorAll('.contact-stats .stat-item');
    const contactMessage = document.querySelector('.contact-message');
    
    // Animate contact cards on scroll
    const contactObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry, index) => {
            if (entry.isIntersecting) {
                setTimeout(() => {
                    entry.target.style.opacity = '0';
                    entry.target.style.transform = 'translateY(30px)';
                    entry.target.style.transition = 'all 0.6s ease';
                    
                    setTimeout(() => {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }, 100);
                }, index * 200);
            }
        });
    }, { threshold: 0.3 });
    
    contactCards.forEach(card => {
        contactObserver.observe(card);
    });
    
    // Animate stats on scroll
    const statsObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry, index) => {
            if (entry.isIntersecting) {
                setTimeout(() => {
                    entry.target.style.opacity = '0';
                    entry.target.style.transform = 'scale(0.8)';
                    entry.target.style.transition = 'all 0.6s ease';
                    
                    setTimeout(() => {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'scale(1)';
                    }, 100);
                }, index * 300);
            }
        });
    }, { threshold: 0.5 });
    
    contactStats.forEach(stat => {
        statsObserver.observe(stat);
    });
    
    // Animate message section
    if (contactMessage) {
        const messageObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '0';
                    entry.target.style.transform = 'translateY(40px)';
                    entry.target.style.transition = 'all 0.8s ease';
                    
                    setTimeout(() => {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }, 200);
                }
            });
        }, { threshold: 0.3 });
        
        messageObserver.observe(contactMessage);
    }
    
    // Add floating animation to contact cards
    contactCards.forEach((card, index) => {
        card.style.animationDelay = `${index * 0.2}s`;
        card.classList.add('float-animation');
    });
    
    // Add pulse animation to stats
    contactStats.forEach((stat, index) => {
        stat.style.animationDelay = `${index * 0.3}s`;
        stat.classList.add('pulse-animation');
    });
    
    // Natural theme - no forced styling
    
});
