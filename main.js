// Theme Manager
class ThemeManager {
  constructor() {
    this.themeToggle = document.getElementById('themeToggle');
    this.themeIcon = document.getElementById('themeIcon');
    this.body = document.body;
    this.currentTheme = 'light';
    this.init();
  }
  init() {
    const savedTheme = localStorage.getItem('mycourtconnect-theme') || 'light';
    this.setTheme(savedTheme, false);
    this.themeToggle.addEventListener('click', () => this.toggleTheme());
    this.updateNavbar();
  }
  setTheme(theme, save = true) {
    this.currentTheme = theme;
    this.body.setAttribute('data-theme', theme);
    if (save) localStorage.setItem('mycourtconnect-theme', theme);
    this.updateIcon();
    this.updateNavbar();
    this.body.style.transition = 'none';
    this.body.offsetHeight;
    this.body.style.transition = '';
  }
  toggleTheme() {
    const newTheme = this.currentTheme === 'light' ? 'dark' : 'light';
    this.setTheme(newTheme);
  }
  updateIcon() {
    this.themeIcon.className = this.currentTheme === 'light'
      ? 'bi bi-moon-stars-fill'
      : 'bi bi-sun-fill';
  }
  updateNavbar() {
    const navbar = document.querySelector('.navbar');
    if (navbar) {
      setTimeout(() => {
        navbar.style.background = this.currentTheme === 'light'
          ? 'rgba(255,255,255,0.9)'
          : 'rgba(10,10,15,0.9)';
      }, 50);
    }
  }
}

// Floating Particles
function createParticles() {
  const particlesContainer = document.getElementById('particles');
  const particleCount = 30;
  for (let i = 0; i < particleCount; i++) {
    const particle = document.createElement('div');
    particle.className = 'particle';
    particle.style.left = Math.random() * 100 + '%';
    particle.style.animationDelay = Math.random() * 15 + 's';
    particle.style.animationDuration = (Math.random() * 10 + 10) + 's';
    particlesContainer.appendChild(particle);
  }
}

// Intersection Observer for fade-in
const observerOptions = { threshold: 0.1, rootMargin: '0px 0px -50px 0px' };
const observer = new IntersectionObserver((entries) => {
  entries.forEach((entry, index) => {
    if (entry.isIntersecting) {
      setTimeout(() => {
        entry.target.classList.add('visible');
      }, index * 100);
    }
  });
}, observerOptions);

// Smooth Scrolling
function initSmoothScrolling() {
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
      const target = document.querySelector(this.getAttribute('href'));
      if (target) {
        e.preventDefault();
        const navHeight = document.querySelector('.navbar').offsetHeight;
        const targetPosition = target.offsetTop - navHeight;
        window.scrollTo({ top: targetPosition, behavior: 'smooth' });
      }
    });
  });
}

// Active Navigation
function initActiveNavigation() {
  const sections = document.querySelectorAll('section[id]');
  const navLinks = document.querySelectorAll('.nav-link');
  function updateActiveNav() {
    let current = '';
    const scrollPos = window.scrollY + 200;
    sections.forEach(section => {
      const sectionTop = section.offsetTop;
      const sectionHeight = section.clientHeight;
      if (scrollPos >= sectionTop && scrollPos <= sectionTop + sectionHeight) {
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
  let ticking = false;
  function handleScroll() {
    if (!ticking) {
      requestAnimationFrame(() => {
        updateActiveNav();
        ticking = false;
      });
      ticking = true;
    }
  }
  window.addEventListener('scroll', handleScroll);
  updateActiveNav();
}

// Initialize everything
document.addEventListener('DOMContentLoaded', () => {
  new ThemeManager();
  initSmoothScrolling();
  initActiveNavigation();
  createParticles();
  document.querySelectorAll('.fade-in, .fade-in-left, .fade-in-right').forEach(el => {
    observer.observe(el);
  });
  setTimeout(() => {
    document.querySelectorAll('.fade-in').forEach((el, index) => {
      if (el.getBoundingClientRect().top < window.innerHeight) {
        setTimeout(() => {
          el.classList.add('visible');
        }, index * 150);
      }
    });
  }, 300);
});