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
                $this->renderLegalHelpCenter();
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
                        <li class="nav-item"><a class="nav-link" href="#legal-help-center">Legal Help</a></li>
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

    private function renderLegalHelpCenter()
    {
        ?>
        <section id="legal-help-center" class="section-padding" style="background: var(--bg-primary);">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title fade-in">Legal Help Center</h2>
                    <p class="section-subtitle fade-in">Comprehensive guides and articles to help you understand legal procedures and your rights</p>
                </div>
                
                <div class="row">
                    <div class="col-lg-12 mb-4">
                        <div class="help-center-nav fade-in">
                            <div class="nav-pills-container">
                                <button class="nav-pill active" data-category="all">All Articles</button>
                                <button class="nav-pill" data-category="Civil Law">Civil Law</button>
                                <button class="nav-pill" data-category="Criminal Law">Criminal Law</button>
                                <button class="nav-pill" data-category="Family Law">Family Law</button>
                                <button class="nav-pill" data-category="Business Law">Business Law</button>
                                <button class="nav-pill" data-category="Property Law">Property Law</button>
                                <button class="nav-pill" data-category="Consumer Rights">Consumer Rights</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row" id="articles-container">
                    <?php foreach ($this->getLegalArticles() as $index => $article): ?>
                        <div class="col-lg-4 col-md-6 mb-4 article-card" data-category="<?= $article['category'] ?>">
                            <div class="help-article-card h-100 fade-in" style="animation-delay: <?= $index * 0.1 ?>s">
                                <div class="article-header">
                                    <div class="article-icon">
                                        <i class="<?= $article['icon'] ?>"></i>
                                    </div>
                                    <div class="article-meta">
                                        <span class="article-category"><?= $article['category'] ?></span>
                                        <span class="article-read-time"><?= $article['readTime'] ?></span>
                                    </div>
                                </div>
                                <div class="article-content">
                                    <h3 class="article-title"><?= $article['title'] ?></h3>
                                    <p class="article-excerpt"><?= $article['excerpt'] ?></p>
                                    <div class="article-tags">
                                        <?php foreach ($article['tags'] as $tag): ?>
                                            <span class="tag"><?= $tag ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="article-footer">
                                    <button class="btn-read-more" onclick="openArticle('<?= strtolower(str_replace(' ', '-', $article['title'])) ?>')">
                                        Read Full Article <i class="bi-arrow-right"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="text-center mt-5 fade-in">
                    <button class="btn btn-outline-primary btn-lg" onclick="showAllArticles()">
                        <i class="bi-book me-2"></i>Browse All Legal Guides
                    </button>
                </div>
            </div>
        </section>

        <style>
        .help-center-nav {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 20px;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
        }

        .nav-pills-container {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }

        .nav-pill {
            background: transparent;
            border: 2px solid var(--primary-light);
            color: var(--text-secondary);
            padding: 8px 20px;
            border-radius: 25px;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
            font-size: 0.9rem;
        }

        .nav-pill:hover,
        .nav-pill.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(var(--primary-rgb), 0.3);
        }

        .help-article-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 25px;
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
            cursor: pointer;
            display: flex;
            flex-direction: column;
        }

        .help-article-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border-color: var(--primary-light);
        }

        .article-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
        }

        .article-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        .article-meta {
            text-align: right;
            font-size: 0.85rem;
        }

        .article-category {
            display: block;
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 4px;
        }

        .article-read-time {
            color: var(--text-secondary);
        }

        .article-content {
            flex-grow: 1;
            margin-bottom: 20px;
        }

        .article-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 12px;
            line-height: 1.4;
        }

        .article-excerpt {
            color: var(--text-secondary);
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .article-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 20px;
        }

        .tag {
            background: rgba(var(--primary-rgb), 0.1);
            color: var(--primary);
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .article-footer {
            margin-top: auto;
        }

        .btn-read-more {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            width: 100%;
            font-size: 0.9rem;
        }

        .btn-read-more:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(var(--primary-rgb), 0.3);
        }

        .btn-read-more i {
            margin-left: 8px;
            transition: transform 0.3s ease;
        }

        .btn-read-more:hover i {
            transform: translateX(5px);
        }

        .article-card.hidden {
            display: none;
        }

        @media (max-width: 768px) {
            .nav-pills-container {
                justify-content: flex-start;
                overflow-x: auto;
                padding-bottom: 10px;
            }

            .nav-pill {
                white-space: nowrap;
                flex-shrink: 0;
            }
        }
        </style>
        <?php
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

    private function getLegalArticles()
    {
        return [
            [
                'title' => 'Understanding Civil Court Procedures',
                'category' => 'Civil Law',
                'excerpt' => 'A comprehensive guide to civil court procedures, from filing a case to final judgment. Learn about documentation, timelines, and what to expect.',
                'readTime' => '8 min read',
                'icon' => 'bi-file-earmark-text',
                'tags' => ['Court Procedures', 'Civil Law', 'Legal Process']
            ],
            [
                'title' => 'Your Rights During Criminal Proceedings',
                'category' => 'Criminal Law',
                'excerpt' => 'Know your fundamental rights when facing criminal charges. Understanding legal protections and procedures that safeguard your interests.',
                'readTime' => '6 min read',
                'icon' => 'bi-shield-check',
                'tags' => ['Rights', 'Criminal Law', 'Legal Protection']
            ],
            [
                'title' => 'Family Law: Divorce and Custody Guide',
                'category' => 'Family Law',
                'excerpt' => 'Navigate the complexities of family law, including divorce proceedings, child custody arrangements, and property division.',
                'readTime' => '10 min read',
                'icon' => 'bi-people',
                'tags' => ['Family Law', 'Divorce', 'Child Custody']
            ],
            [
                'title' => 'Starting a Business: Legal Requirements',
                'category' => 'Business Law',
                'excerpt' => 'Essential legal steps for starting your business, including registration, licenses, contracts, and compliance requirements.',
                'readTime' => '7 min read',
                'icon' => 'bi-building',
                'tags' => ['Business Law', 'Startup', 'Legal Compliance']
            ],
            [
                'title' => 'Property Law: Buying and Selling Guide',
                'category' => 'Property Law',
                'excerpt' => 'Complete guide to property transactions, including legal documentation, title verification, and common pitfalls to avoid.',
                'readTime' => '9 min read',
                'icon' => 'bi-house',
                'tags' => ['Property Law', 'Real Estate', 'Legal Documentation']
            ],
            [
                'title' => 'Consumer Rights and Protection',
                'category' => 'Consumer Rights',
                'excerpt' => 'Understand your rights as a consumer, how to file complaints, and legal remedies available for defective products or services.',
                'readTime' => '5 min read',
                'icon' => 'bi-cart-check',
                'tags' => ['Consumer Rights', 'Legal Remedies', 'Protection']
            ],
            [
                'title' => 'Employment Law: Workers Rights',
                'category' => 'Business Law',
                'excerpt' => 'Know your workplace rights, including fair wages, working conditions, harassment protection, and termination procedures.',
                'readTime' => '8 min read',
                'icon' => 'bi-briefcase',
                'tags' => ['Employment Law', 'Workers Rights', 'Workplace']
            ],
            [
                'title' => 'Legal Aid and Free Legal Services',
                'category' => 'Civil Law',
                'excerpt' => 'Access to justice for all. Learn about free legal aid programs, eligibility criteria, and how to apply for assistance.',
                'readTime' => '4 min read',
                'icon' => 'bi-heart',
                'tags' => ['Legal Aid', 'Free Services', 'Access to Justice']
            ],
            [
                'title' => 'Contract Law Basics for Everyone',
                'category' => 'Business Law',
                'excerpt' => 'Essential principles of contract law, including formation, terms, breach, and remedies. Practical advice for everyday agreements.',
                'readTime' => '6 min read',
                'icon' => 'bi-file-earmark-check',
                'tags' => ['Contract Law', 'Legal Agreements', 'Business']
            ]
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
            
            // Legal Help Center JavaScript
            document.addEventListener('DOMContentLoaded', function() {
                // Category filtering functionality
                const categoryButtons = document.querySelectorAll('.nav-pill');
                const articleCards = document.querySelectorAll('.article-card');

                categoryButtons.forEach(button => {
                    button.addEventListener('click', function() {
                        const category = this.getAttribute('data-category');
                        
                        // Update active button
                        categoryButtons.forEach(btn => btn.classList.remove('active'));
                        this.classList.add('active');
                        
                        // Filter articles
                        articleCards.forEach(card => {
                            if (category === 'all' || card.getAttribute('data-category') === category) {
                                card.classList.remove('hidden');
                            } else {
                                card.classList.add('hidden');
                            }
                        });
                    });
                });
            });

            // Function to open article details
            function openArticle(articleSlug) {
                // Create modal for article details
                const modal = document.createElement('div');
                modal.innerHTML = `
                    <div class="modal fade" id="articleModal" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Legal Guide</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="text-center p-5">
                                        <i class="bi-file-earmark-text" style="font-size: 3rem; color: var(--primary);"></i>
                                        <h4 class="mt-3 mb-3">Article Coming Soon</h4>
                                        <p class="text-muted">This detailed legal guide will be available soon. Our legal experts are preparing comprehensive content to help you understand legal procedures.</p>
                                        <p class="text-muted">For immediate legal assistance, please contact our partner lawyers through the main portal.</p>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="button" class="btn btn-primary" onclick="window.location.href='register.php'">Find a Lawyer</button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                document.body.appendChild(modal);
                const bootstrapModal = new bootstrap.Modal(document.getElementById('articleModal'));
                bootstrapModal.show();
                
                // Remove modal from DOM after hiding
                document.getElementById('articleModal').addEventListener('hidden.bs.modal', function() {
                    modal.remove();
                });
            }

            // Function to show all articles
            function showAllArticles() {
                const allButton = document.querySelector('.nav-pill[data-category="all"]');
                if (allButton) {
                    allButton.click();
                }
                
                // Smooth scroll to articles
                document.getElementById('articles-container').scrollIntoView({ 
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        </script>
        <?php
    }
}

// Render the page
$page = new Page();
$page->render();
?>