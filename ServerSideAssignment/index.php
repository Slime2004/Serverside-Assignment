<?php
session_start();
require_once 'includes/config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Tracker - Organize Your Student Life</title>
    <meta name="description" content="The ultimate student routine organizer with exercise tracking, diary journaling, money management, and habit building tools.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="home-page">
    <!-- Animated Background Elements -->
    <div class="animated-bg-elements">
        <div class="floating-element element-1"></div>
        <div class="floating-element element-2"></div>
        <div class="floating-element element-3"></div>
        <div class="floating-element element-4"></div>
        <div class="floating-element element-5"></div>
        <div class="floating-element element-6"></div>
    </div>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <img src="images/logo2.png" alt="Student Tracker Logo" style="height: 40px;">
                Student Tracker 
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#features">Features</a>
                    </li>
                    <?php if (isset($_SESSION['userId'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                Dashboard
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="exercise_tracker/dashboard.php"><i class="fas fa-dumbbell me-2"></i>Exercise Tracker</a></li>
                                <li><a class="dropdown-item" href="modules/diary/"><i class="fas fa-book-open me-2"></i>Diary Journal</a></li>
                                <li><a class="dropdown-item" href="modules/money/"><i class="fas fa-wallet me-2"></i>Money Tracker</a></li>
                                <li><a class="dropdown-item" href="modules/habit/"><i class="fas fa-bullseye me-2"></i>Habit Tracker</a></li>
                            </ul>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link fw-bold" href="login.php">Login</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Enhanced Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center min-vh-100">
                <!-- Left Content -->
                <div class="col-lg-5 text-lg-start text-center mb-5 mb-lg-0">
                    <div class="hero-content">
                        <h1 class="hero-title display-3 fw-bold mb-4">
                            Master Your 
                            <span class="text-gradient">Student Life</span>
                        </h1>
                        <p class="lead mb-4 fs-5 text-black-80">
                            Enhance your daily productivity and personal development with Student Tracker. </br>
                            It enables you to Track Fitness Activities, Manage Personal Finances, Record Every Moments, 
                            and Build Positive Habits.
                        </p>
                        
                        <?php if (!isset($_SESSION['userId'])): ?>
                            <div class="hero-cta d-flex flex-wrap gap-3 justify-content-lg-start justify-content-center">
                                <a href="register.php" class="btn btn-light btn-lg px-4 py-3 shadow">
                                    <i class="fas fa-sign-in-alt me-2"></i>
                                    Get Started
                                </a>
                            </div>
                        <?php else: ?>
                            <?php if (isset($_SESSION['username'])): ?>
                                <div class="hero-cta">
                                    <div class="alert alert-light d-inline-block shadow mb-4">
                                        🎉 Welcome! <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?> 
                    </div>
                </div>
                
                <!-- Right Visual - Module Showcase -->
                <div class="col-lg-7">
                    <div class="module-showcase">
                        <!-- Main Display Area -->
                        <div class="module-main-display" id="mainDisplay">
                            <div class="module-display-content">
                                <div class="module-display-header">
                                    <div class="module-display-icon">
                                        <i class="fas fa-dumbbell"></i>
                                    </div>
                                    <div class="module-display-info">
                                        <h3 class="module-display-title">Exercise Tracker</h3>
                                        <div class="module-display-badge">Health & Fitness</div>
                                    </div>
                                </div>
                                <p class="module-display-description">
                                    Log workouts, track duration and calories burned. Monitor your fitness journey 
                                    with detailed exercise records and progress tracking.
                                </p>
                                <div class="module-display-features">
                                    <div class="feature-item"><i class="fas fa-check"></i> Daily workout logging</div>
                                    <div class="feature-item"><i class="fas fa-check"></i> Calorie tracking</div>
                                    <div class="feature-item"><i class="fas fa-check"></i> Progress analytics</div>
                                </div>
                                <?php if (isset($_SESSION['userId'])): ?>
                                    <a href="modules/exercise/" class="btn btn-primary-gradient module-display-btn">
                                        <i class="fas fa-arrow-right me-2"></i>Open Tracker
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Module Cards Grid -->
                        <div class="module-cards-grid">
                            <div class="module-card active" data-module="exercise">
                                <div class="module-card-icon">
                                    <i class="fas fa-dumbbell"></i>
                                </div>
                                <div class="module-card-content">
                                    <h6>Exercise Tracker</h6>
                                    <span>Track Your Workouts and Calories</span>
                                </div>
                            </div>
                            
                            <div class="module-card" data-module="diary">
                                <div class="module-card-icon">
                                    <i class="fas fa-book-open"></i>
                                </div>
                                <div class="module-card-content">
                                    <h6>Diary Journal</h6>
                                    <span>Record Daily Moments</span>
                                </div>
                            </div>
                            
                            <div class="module-card" data-module="money">
                                <div class="module-card-icon">
                                    <i class="fas fa-wallet"></i>
                                </div>
                                <div class="module-card-content">
                                    <h6>Money Tracker</h6>
                                    <span>Manage Your Money</span>
                                </div>
                            </div>
                            
                            <div class="module-card" data-module="habit">
                                <div class="module-card-icon">
                                    <i class="fas fa-bullseye"></i>
                                </div>
                                <div class="module-card-content">
                                    <h6>Habit Tracker</h6>
                                    <span>Build Positive Habits</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="features-section py-5">
        <div class="features-dotted-overlay"></div>
        <div class="container">
            <div class="row justify-content-center mb-5">
                <div class="col-lg-8 text-center">
                    <h2 class="section-title mb-4">Four Powerful Tools, One Platform</h2>
                    <p class="lead text-muted">
                        Each module is designed to address a specific aspect of student life, 
                        working together to create a comprehensive routine management system.
                    </p>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-lg-6 col-md-6">
                    <div class="card feature-card h-100 border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-start mb-3">
                                <div class="feature-icon-container me-3">
                                    <i class="fas fa-dumbbell feature-icon"></i>
                                </div>
                                <div>
                                    <h4 class="mb-2">Exercise Tracker</h4>
                                    <span class="badge bg-light text-primary">Health & Fitness</span>
                                </div>
                            </div>
                            <p class="text-muted mb-4">
                                Log workouts, track duration and calories burned. Monitor your fitness journey 
                                with detailed exercise records and progress tracking.
                            </p>
                            <div class="feature-highlights">
                                <div class="highlight-item">✓ Daily workout logging</div>
                                <div class="highlight-item">✓ Calorie tracking</div>
                                <div class="highlight-item">✓ Exercise history</div>
                                <div class="highlight-item">✓ Progress analytics</div>
                            </div>
                            <?php if (isset($_SESSION['userId'])): ?>
                                <a href="modules/exercise/" class="btn btn-primary-gradient mt-3">
                                    <i class="fas fa-arrow-right me-2"></i>Go to Tracker
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 col-md-6">
                    <div class="card feature-card h-100 border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-start mb-3">
                                <div class="feature-icon-container me-3">
                                    <i class="fas fa-book-open feature-icon"></i>
                                </div>
                                <div>
                                    <h4 class="mb-2">Diary Journal</h4>
                                    <span class="badge bg-light text-primary">Mental Wellness</span>
                                </div>
                            </div>
                            <p class="text-muted mb-4">
                                Record daily thoughts, track moods, and reflect on your experiences. 
                                Build emotional awareness and mental clarity through journaling.
                            </p>
                            <div class="feature-highlights">
                                <div class="highlight-item">✓ Daily journal entries</div>
                                <div class="highlight-item">✓ Mood tracking</div>
                                <div class="highlight-item">✓ Entry history</div>
                                <div class="highlight-item">✓ Reflection insights</div>
                            </div>
                            <?php if (isset($_SESSION['userId'])): ?>
                                <a href="modules/diary/" class="btn btn-primary-gradient mt-3">
                                    <i class="fas fa-arrow-right me-2"></i>Go to Journal
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 col-md-6">
                    <div class="card feature-card h-100 border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-start mb-3">
                                <div class="feature-icon-container me-3">
                                    <i class="fas fa-wallet feature-icon"></i>
                                </div>
                                <div>
                                    <h4 class="mb-2">Money Tracker</h4>
                                    <span class="badge bg-light text-primary">Financial Health</span>
                                </div>
                            </div>
                            <p class="text-muted mb-4">
                                Manage personal finances by tracking income and expenses. 
                                Stay on budget and develop healthy spending habits as a student.
                            </p>
                            <div class="feature-highlights">
                                <div class="highlight-item">✓ Income & expense tracking</div>
                                <div class="highlight-item">✓ Category management</div>
                                <div class="highlight-item">✓ Balance overview</div>
                                <div class="highlight-item">✓ Spending insights</div>
                            </div>
                            <?php if (isset($_SESSION['userId'])): ?>
                                <a href="modules/money/" class="btn btn-primary-gradient mt-3">
                                    <i class="fas fa-arrow-right me-2"></i>Go to Tracker
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 col-md-6">
                    <div class="card feature-card h-100 border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-start mb-3">
                                <div class="feature-icon-container me-3">
                                    <i class="fas fa-bullseye feature-icon"></i>
                                </div>
                                <div>
                                    <h4 class="mb-2">Habit Tracker</h4>
                                    <span class="badge bg-light text-primary">Personal Growth</span>
                                </div>
                            </div>
                            <p class="text-muted mb-4">
                                Build positive routines and track consistency. Create lasting habits 
                                that support your academic success and personal development.
                            </p>
                            <div class="feature-highlights">
                                <div class="highlight-item">✓ Custom habit creation</div>
                                <div class="highlight-item">✓ Daily completion tracking</div>
                                <div class="highlight-item">✓ Streak monitoring</div>
                                <div class="highlight-item">✓ Progress visualization</div>
                            </div>
                            <?php if (isset($_SESSION['userId'])): ?>
                                <a href="modules/habit/" class="btn btn-primary-gradient mt-3">
                                    <i class="fas fa-arrow-right me-2"></i>Go to Tracker
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer py-5">
        <div class="container">
            <div class="row gy-4">
                <!-- Branding and Description -->
                <div class="col-lg-5 col-md-6">
                    <h5 class="mb-3">Student Tracker</h5>
                    <p>
                        A student-centered platform to manage your Routines, Goals and Daily Activities with ease. Built for students, By students.
                    </p>
                </div>

                <!-- Quick Links -->
                <div class="col-lg-3 col-md-6">
                    <h6 class="mb-3">Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="index.php">Home</a></li>
                        <li><a href="#features">Features</a></li>
                        <li><a href="login.php">Login</a></li>
                        <li><a href="register.php">Register Now</a></li>
                    </ul>
                </div>

                <!-- Tools -->
                <div class="col-lg-4 col-md-12">
                    <h6 class="mb-3">Tools</h6>
                    <ul class="list-unstyled">
                        <li><a href="modules/exercise/">Exercise Tracker</a></li>
                        <li><a href="modules/diary/">Diary Journal</a></li>
                        <li><a href="modules/money/">Money Tracker</a></li>
                        <li><a href="modules/habit/">Habit Tracker</a></li>
                    </ul>
                </div>
            </div>

            <div>
                <p>
                    <b>&copy; <?php echo date('Y'); ?> Student Tracker. All rights reserved.</b>
                </p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Module data
        const moduleData = {
            exercise: {
                icon: 'fas fa-dumbbell',
                title: 'Exercise Tracker',
                badge: 'Health & Fitness',
                description: 'Log workouts, track duration and calories burned. Monitor your fitness journey with detailed exercise records and progress tracking.',
                features: ['Daily workout logging', 'Calorie tracking', 'Progress analytics'],
                link: 'exercise_tracker/dashboard.php',
                color: '#ef4444'
            },
            diary: {
                icon: 'fas fa-book-open',
                title: 'Diary Journal',
                badge: 'Mental Wellness',
                description: 'Record daily thoughts, track moods, and reflect on your experiences. Build emotional awareness and mental clarity through journaling.',
                features: ['Daily journal entries', 'Mood tracking', 'Reflection insights'],
                link: 'modules/diary/',
                color: '#00b4d8'
            },
            money: {
                icon: 'fas fa-wallet',
                title: 'Money Tracker',
                badge: 'Financial Health',
                description: 'Manage personal finances by tracking income and expenses. Stay on budget and develop healthy spending habits as a student.',
                features: ['Income & expense tracking', 'Category management', 'Spending insights'],
                link: 'modules/money/',
                color: '#fcbf49'
            },
            habit: {
                icon: 'fas fa-bullseye',
                title: 'Habit Tracker',
                badge: 'Personal Growth',
                description: 'Build positive routines and track consistency. Create lasting habits that support your academic success and personal development.',
                features: ['Custom habit creation', 'Daily completion tracking', 'Progress visualization'],
                link: 'modules/habit/',
                color: '#02c39a'
            }
        };

        // Initialize module showcase
        document.addEventListener('DOMContentLoaded', function() {
            const moduleCards = document.querySelectorAll('.module-card');
            const mainDisplay = document.getElementById('mainDisplay');
            
            // Add click handlers to module cards
            moduleCards.forEach(card => {
                card.addEventListener('click', function() {
                    const moduleType = this.getAttribute('data-module');
                    switchModule(moduleType);
                });
            });
            
            function switchModule(moduleType) {
                const data = moduleData[moduleType];

                moduleCards.forEach(card => {
                    card.classList.remove('active');
                    card.style.borderColor = ''; // Reset any border
                    const iconEl = card.querySelector('.module-card-icon');
                    if (iconEl) {
                        iconEl.style.backgroundColor = ''; // Reset icon color
                        iconEl.style.color = '';           // Reset icon text color
                    }
                });

                const activeCard = document.querySelector(`[data-module="${moduleType}"]`);
                activeCard.classList.add('active');
                activeCard.style.borderColor = data.color;

                const iconEl = activeCard.querySelector('.module-card-icon');
                if (iconEl) {
                    iconEl.style.backgroundColor = data.color;
                    iconEl.style.color = '#fff'; // white icon on colored background
                }

                updateMainDisplay(moduleType);
            }
            
            function updateMainDisplay(moduleType) {
                const data = moduleData[moduleType];
                const displayContent = mainDisplay.querySelector('.module-display-content');

                // Add fade out animation
                mainDisplay.style.opacity = '0.7';
                mainDisplay.style.transform = 'translateY(10px)';

                setTimeout(() => {
                    // Elements to update
                    const icon = displayContent.querySelector('.module-display-icon i');
                    const iconContainer = displayContent.querySelector('.module-display-icon');
                    const title = displayContent.querySelector('.module-display-title');
                    const badge = displayContent.querySelector('.module-display-badge');
                    const description = displayContent.querySelector('.module-display-description');
                    const features = displayContent.querySelector('.module-display-features');
                    const button = displayContent.querySelector('.module-display-btn');

                    // Update icon and container color
                    icon.className = data.icon;
                    iconContainer.style.backgroundColor = data.color;

                    // Update title, badge, and description
                    title.textContent = data.title;
                    badge.textContent = data.badge;
                    badge.style.color = data.color;
                    badge.style.backgroundColor = data.color + "20"; // 20 = low opacity hex
                    description.textContent = data.description;

                    // Update features with colored tick icons
                    features.innerHTML = data.features.map(feature =>
                        `<div class="feature-item">
                            <i class="fas fa-check" style="color: ${data.color};"></i> ${feature}
                        </div>`
                    ).join('');

                    // Update button color
                    if (button) {
                        button.href = data.link;
                        button.style.backgroundColor = data.color;
                        button.style.borderColor = data.color;
                        button.style.color = "#fff";
                    }

                    // Optional: update border color of main display
                    mainDisplay.style.borderColor = data.color;

                    // Fade in animation
                    mainDisplay.style.opacity = '1';
                    mainDisplay.style.transform = 'translateY(0)';
                }, 150);
            }
        }); 

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        function updateNavbarStyle() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 100) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        }

        window.addEventListener('scroll', updateNavbarStyle);
        window.addEventListener('load', updateNavbarStyle); // 💡 Important!

        // Navbar scroll effect
        function updateActiveNavLink() {
            const scrollPos = window.scrollY + 150;
            const sections = document.querySelectorAll("section[id]");
            const navLinks = document.querySelectorAll(".navbar-nav .nav-link");

            let found = false;

            sections.forEach(section => {
                const top = section.offsetTop;
                const bottom = top + section.offsetHeight;
                const id = section.getAttribute('id');

                if (scrollPos >= top && scrollPos < bottom) {
                    found = true;
                    navLinks.forEach(link => {
                        link.classList.remove("active");
                        if (link.getAttribute("href") === `#${id}`) {
                            link.classList.add("active");
                        }
                    });
                }
            });

            // If no section matched and we're near top, highlight Home
            if (!found && scrollPos < 300) {
                navLinks.forEach(link => {
                    link.classList.remove("active");
                    if (link.getAttribute("href") === "index.php") {
                        link.classList.add("active");
                    }
                });
            }
        }

        window.addEventListener('scroll', updateActiveNavLink);
        window.addEventListener('load', updateActiveNavLink);

        // Animation on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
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
        document.addEventListener('DOMContentLoaded', function() {
            const animateElements = document.querySelectorAll('.feature-card');
            animateElements.forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(30px)';
                el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                observer.observe(el);
            });
        });
    </script>
</body>
</html>