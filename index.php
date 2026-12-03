<?php
session_start();

class Page
{
    public function render()
    {
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <?php $this->renderHead(); ?>
        </head>
        <body data-theme="light">
            <div class="bg-mesh"></div>
            <div class="particles" id="particles"></div>
            <?php $this->renderThemeToggle(); ?>
            <div class="page-content">
                <?php
                $this->renderNavbar();
                $this->renderHero();
                $this->renderStats();
                $this->renderFeatures();
                $this->renderResources();
                $this->renderFooter();
                ?>
            </div>
            <?php $this->renderScripts(); ?>
        </body>
        </html>
        <?php
    }

    private function renderHead()
    {
        ?>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
        <title>MyCourtConnect | Court Case Tracker & Lawyer Portal</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"/>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
        <style>
            <?php include __DIR__ . '/style.css'; // Move your CSS to style.css ?>
        </style>
        <?php
    }

    private function renderThemeToggle()
    {
        ?>
        <button class="theme-toggle" id="themeToggle" aria-label="Toggle theme">
            <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
        </button>
        <?php
    }

    private function renderNavbar()
    {
        ?>
        <nav class="navbar navbar-expand-lg">
            <div class="container">
                <a class="navbar-brand" href="#home">
                    <i class="bi bi-bank2"></i>
                    MyCourt<span style="color: var(--accent-orange);">Connect</span>
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav ms-auto align-items-center">
                        <li class="nav-item"><a class="nav-link active" href="#home">Home</a></li>
                        <li class="nav-item"><a class="nav-link" href="#features">Features</a></li>
                        <li class="nav-item"><a class="nav-link" href="#resources">Resources</a></li>
                        <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
                        <li class="nav-item ms-3">
                            <a href="login.php" class="btn-login">
                                <i class="bi bi-box-arrow-in-right"></i>
                                Sign In
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
        <?php
    }

    private function renderHero()
    {
        ?>
        <section id="home" class="hero">
            <div class="container">
                <div class="hero-content">
                    <h1 class="fade-in">Legal Excellence<br>Redefined</h1>
                    <p class="hero-subtitle fade-in">Experience the future of legal services with our cutting-edge platform that connects you to verified lawyers, tracks cases in real-time, and provides comprehensive legal resources.</p>
                    <div class="hero-cta fade-in">
                        <a href="register.php" class="btn-hero-primary">
                            Start Your Journey
                            <i class="bi bi-arrow-right-circle-fill"></i>
                        </a>
                    </div>
                </div>
                <?php $this->renderFloatingCards(); ?>
            </div>
        </section>
        <?php
    }

    private function renderFloatingCards()
    {
        ?>
        <div class="floating-card floating-card-1 fade-in-left">
            <div class="d-flex align-items-center gap-3">
                <div style="width: 50px; height: 50px; background: var(--primary-gradient); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                    <i class="bi bi-shield-check text-white fs-4"></i>
                </div>
                <div>
                    <h6 class="mb-1 fw-bold">Secure & Verified</h6>
                    <small class="text-muted">Bank-level encryption</small>
                </div>
            </div>
        </div>
        <div class="floating-card floating-card-2 fade-in-right">
            <div class="d-flex align-items-center gap-3">
                <div style="width: 50px; height: 50px; background: var(--accent-gradient); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                    <i class="bi bi-lightning-charge text-white fs-4"></i>
                </div>
                <div>
                    <h6 class="mb-1 fw-bold">Lightning Fast</h6>
                    <small class="text-muted">Real-time updates</small>
                </div>
            </div>
        </div>
        <div class="floating-card floating-card-3 fade-in-left">
            <div class="d-flex align-items-center gap-3">
                <div style="width: 50px; height: 50px; background: var(--success-green); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                    <i class="bi bi-people-fill text-white fs-4"></i>
                </div>
                <div>
                    <h6 class="mb-1 fw-bold">Expert Network</h6>
                    <small class="text-muted">1200+ lawyers</small>
                </div>
            </div>
        </div>
        <?php
    }

    private function renderStats()
    {
        ?>
        <section class="stats-section">
            <div class="container">
                <div class="row g-4">
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card fade-in">
                            <span class="stat-number">15,000+</span>
                            <span class="stat-label">Cases Tracked</span>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card fade-in">
                            <span class="stat-number">1,200+</span>
                            <span class="stat-label">Expert Lawyers</span>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card fade-in">
                            <span class="stat-number">99.9%</span>
                            <span class="stat-label">Uptime Guarantee</span>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card fade-in">
                            <span class="stat-number">24/7</span>
                            <span class="stat-label">Premium Support</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <?php
    }

    private function renderFeatures()
    {
        ?>
        <section id="features" class="section-padding">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title fade-in">Revolutionary Features</h2>
                    <p class="section-subtitle fade-in">Discover how our advanced technology transforms the legal experience with intelligent automation, seamless connectivity, and unparalleled security.</p>
                </div>
                <div class="feature-grid">
                    <?php foreach ($this->getFeatures() as $feature): ?>
                        <div class="feature-card fade-in">
                            <div class="feature-icon">
                                <i class="bi <?= $feature['icon'] ?>"></i>
                            </div>
                            <h3 class="feature-title"><?= $feature['title'] ?></h3>
                            <p class="feature-description"><?= $feature['desc'] ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php
    }

    private function getFeatures()
    {
        return [
            [
                'icon' => 'bi-search',
                'title' => 'Smart Case Tracking',
                'desc' => 'Advanced search capabilities, real-time case updates, and intelligent notifications keep you informed about every aspect of your legal proceedings with automated reminders and status updates.'
            ],
            [
                'icon' => 'bi-globe-americas',
                'title' => 'Global Lawyer Network',
                'desc' => 'Access a curated network of verified legal professionals across multiple jurisdictions, languages, and specializations with real-time availability and instant booking capabilities.'
            ],
            [
                'icon' => 'bi-shield-lock-fill',
                'title' => 'Enterprise Security',
                'desc' => 'Military-grade encryption, multi-factor authentication, and compliance with international data protection standards ensure complete confidentiality of your legal information.'
            ],
            [
                'icon' => 'bi-graph-up-arrow',
                'title' => 'Advanced Analytics',
                'desc' => 'Comprehensive dashboards with detailed reporting, case progress tracking, and insightful analytics to help you make informed decisions about your legal matters.'
            ],
            [
                'icon' => 'bi-calendar-event-fill',
                'title' => 'Smart Calendar',
                'desc' => 'Intelligent scheduling with automatic conflict detection, hearing reminders, and seamless integration with popular calendar applications for efficient time management.'
            ],
            [
                'icon' => 'bi-mortarboard-fill',
                'title' => 'Learning Platform',
                'desc' => 'Comprehensive legal education hub with courses, webinars, case studies, and apprenticeship programs for continuous professional development and legal knowledge enhancement.'
            ],
        ];
    }

    private function renderResources()
    {
        ?>
        <section id="resources" class="section-padding" style="background: var(--bg-secondary);">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title fade-in">Expert Insights & Resources</h2>
                    <p class="section-subtitle fade-in">Stay ahead with cutting-edge legal analysis, practical guides, and exclusive insights from industry leaders and legal experts.</p>
                </div>
                <div class="blog-grid">
                    <?php foreach ($this->getResources() as $resource): ?>
                        <article class="blog-card fade-in">
                            <img src="<?= $resource['img'] ?>" alt="<?= $resource['alt'] ?>" class="blog-image" loading="lazy">
                            <div class="blog-content">
                                <h3 class="blog-title"><?= $resource['title'] ?></h3>
                                <p class="blog-excerpt"><?= $resource['desc'] ?></p>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php
    }

    private function getResources()
    {
        return [
            [
                'img' => 'https://images.unsplash.com/photo-1589829545856-d10d557cf95f?w=500&h=250&fit=crop&crop=faces,entropy&auto=format',
                'alt' => 'Legal Technology',
                'title' => 'The Future of Legal Technology',
                'desc' => 'Explore how modern technology, blockchain, and automation are revolutionizing the legal industry and what it means for practitioners and clients alike.'
            ],
            [
                'img' => 'https://images.unsplash.com/photo-1450101499163-c8848c66ca85?w=500&h=250&fit=crop&crop=faces,entropy&auto=format',
                'alt' => 'Court Innovation',
                'title' => 'Digital Transformation in Courts',
                'desc' => 'An in-depth look at how digital technologies are streamlining court procedures and improving access to justice worldwide.'
            ],
            [
                'img' => 'https://images.unsplash.com/photo-1521791055366-0d553872125f?w=500&h=250&fit=crop&crop=faces,entropy&auto=format',
                'alt' => 'Legal Career',
                'title' => 'Building a Successful Legal Career',
                'desc' => 'Essential strategies, networking tips, and career development advice for law students and young professionals entering the legal field.'
            ],
        ];
    }

    private function renderFooter()
    {
        ?>
        <footer class="footer">
            <div class="container">
                <div class="text-center">
                    <a href="#" class="footer-brand">
                        <i class="bi bi-bank2"></i>
                        MyCourt<span style="color: var(--accent-orange);">Connect</span>
                    </a>
                    <div class="social-links">
                        <a href="#" class="social-link" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="social-link" aria-label="Twitter"><i class="bi bi-twitter-x"></i></a>
                        <a href="#" class="social-link" aria-label="LinkedIn"><i class="bi bi-linkedin"></i></a>
                        <a href="#" class="social-link" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                        <a href="#" class="social-link" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                    </div>
                    <div class="mb-4">
                        <a href="mailto:hello@mycourtconnect.lk" class="text-decoration-none" style="color: var(--text-secondary); font-weight: 500;">
                            <i class="bi bi-envelope-at-fill me-2"></i>hello@mycourtconnect.lk
                        </a>
                    </div>
                    <p class="mb-0" style="color: var(--text-muted); font-size: 0.95rem;">
                        &copy; 2025 MyCourtConnect. All Rights Reserved. | Crafted with ❤️ for Uva Wellassa University
                    </p>
                </div>
            </div>
        </footer>
        <?php
    }

    private function renderScripts()
    {
        ?>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        <script>
            <?php include __DIR__ . '/main.js'; // Move your JS to main.js ?>
        </script>
        <?php
    }
}

// Render the page
$page = new Page();
$page->render();
?>