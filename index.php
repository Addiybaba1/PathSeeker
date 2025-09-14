<?php
\session_start();
if (isset($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}

$counter_file = 'visitor_count.txt';
$visitor_count = file_exists($counter_file) ? (int) file_get_contents($counter_file) : 0;
if (!isset($_SESSION['visited'])) {
    $visitor_count++;
    file_put_contents($counter_file, $visitor_count);
    $_SESSION['visited'] = true;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PathSeeker - World's Leading Career Guidance Platform</title>
    <meta name="description"
        content="Discover your ideal career path with AI-powered assessments, personalized guidance, and connections to opportunities worldwide.">

    <meta property="og:title" content="PathSeeker - Career Guidance Platform">
    <meta property="og:description"
        content="Discover your ideal career path with AI-powered assessments and personalized guidance.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://pathseeker.example.com">
    <meta property="og:image" content="https://pathseeker.example.com/assets/images/og-image.jpg">

    <link rel="preload" href="Frontassets/fonts/montserrat-v25-latin-600.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="Frontassets/css/main.css" as="style">
    <link rel="preload" href="Frontassets/js/main.js" as="script">

    <!-- CSS -->
    <link rel="stylesheet" href="Frontassets/css/main.css">
    <link rel="stylesheet" href="Frontassets/css/animations.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="Frontassets/path seeker final icon-01.png">

    <!-- Favicon -->
    <!-- <link rel="apple-touch-icon" sizes="180x180" href="assets/favicon/apple-touch-icon.png">
  <link rel="icon" type="image/png" sizes="32x32" href="assets/favicon/favicon-32x32.png">
  <link rel="icon" type="image/png" sizes="16x16" href="assets/favicon/favicon-16x16.png">
  <link rel="manifest" href="assets/favicon/site.webmanifest"> -->


    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Anton&family=Boldonse&family=Edu+NSW+ACT+Cursive:wght@400..700&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap"
        rel="stylesheet">
</head>

<body>

    <div class="cursor-dot" data-cursor-dot></div>
    <div class="cursor-outline" data-cursor-outline></div>

    <!-- Loading Screen
  <div id="loading">
    <div class="loader">
      <div class="loader-circle"></div>
      <p>Preparing your career journey...</p>
    </div>
  </div> -->

    <!-- Notification Toast -->
    <div id="toast" class="toast hidden">
        <span id="toast-message"></span>
        <button onclick="hideToast()">&times;</button>
    </div>

    <!-- Header -->
    <header class="header">
        <nav class="nav container">
            <a href="index.php" class="nav-logo">
                <img src="Frontassets/path seeker final-01.png" alt="PathSeeker Logo">
            </a>

            <div class="nav-menu" id="nav-menu">
                <ul class="nav-list">
                    <li class="nav-item"><a href="index.php" class="nav-link">Home</a></li>
                    <li class="nav-item"><a href="#career" class="nav-link">Career</a></li>
                    <li class="nav-item"><a href="#quize" class="nav-link">Ai Quizes</a></li>
                    <li class="nav-item"><a href="#features" class="nav-link">Features</a></li>
                    <li class="nav-item"><a href="#testimonials" class="nav-link">Success Stories</a></li>
                    <li class="nav-item"><a href="#about" class="nav-link">About</a></li>
                    <li class="nav-item"><a href="#contact" class="nav-link">Contact</a></li>
                </ul>

                <div class="nav-actions">
                    <a href="login.php" class="btn btn-outline">Login</a>
                    <a href="CreateAccount.php" class="btn btn-primary">Get Started</a>
                </div>
            </div>

            <div class="nav-toggle" id="nav-toggle">
                <i class="fas fa-bars"></i>
            </div>
        </nav>
    </header>

    <main>
        <!-- Hero Section -->
        <section class="hero" id="vanta-bg">
            <div class="hero-container container">
                <div class="hero-content">
                    <h1 class="hero-title">Discover Your Perfect Career Path</h1>
                    <p class="hero-description">AI-powered career guidance platform that matches your skills, personality, and
                        aspirations with ideal career opportunities worldwide.</p>

                    <div class="hero-actions">
                        <a href="#assessment" class="btn btn-primary btn-large">Explore Career</a>
                        <a href="#video-tour" class="btn btn-outline btn-large">
                            <i class="fas fa-play-circle"></i> Watch Demo
                        </a>
                    </div>

                    <div class="hero-stats">
                        <div class="stat">
                            <span class="stat-number" data-count="<?php echo $visitor_count; ?>">0</span>
                            <span class="stat-label">Careers Discovered</span>
                        </div>
                        <div class="stat">
                            <span class="stat-number" data-count="96">0</span>
                            <span class="stat-label">Success Rate</span>
                        </div>
                        <div class="stat">
                            <span class="stat-number" data-count="15000">0</span>
                            <span class="stat-label">Opportunities</span>
                        </div>
                    </div>
                </div>

                <div class="hero-visual">
                    <div class="floating-card card-1">
                        <i class="fas fa-graduation-cap"></i>
                        <h4>Student Path</h4>
                        <p>Find your direction</p>
                    </div>
                    <div class="floating-card card-2">
                        <i class="fas fa-user-graduate"></i>
                        <h4>Graduate Path</h4>
                        <p>Launch your career</p>
                    </div>
                    <div class="floating-card card-3">
                        <i class="fas fa-briefcase"></i>
                        <h4>Professional Path</h4>
                        <p>Advance your journey</p>
                    </div>
                    <div class="main-visual">
                        <img src="Frontassets/logo1.png" alt="Career Path Visualization">
                    </div>
                </div>
            </div>
        </section>

        <!-- Role Selection Section -->
        <section class="roles-section animate-on-scroll" id="career">
            <div class="container">
                <h2 class="section-title">Start Your Journey</h2>
                <p class="section-subtitle">Select your current stage to receive personalized guidance</p>

                <div class="roles-grid">
                    <div class="role-card">
                        <div class="role-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <h3>I'm a Student</h3>
                        <p>Exploring educational paths and future career options</p>
                        <ul class="role-features">
                            <li>Major selection guidance</li>
                            <li>Skill development roadmap</li>
                            <li>Internship opportunities</li>
                        </ul>
                        <a href="CreateAccount.php" class="btn btn-outline">Explore Student Career</a>
                    </div>

                    <div class="role-card highlighted">
                        <div class="role-icon">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <h3>I'm a Graduate</h3>
                        <p>Transitioning from education to the professional world</p>
                        <ul class="role-features">
                            <li>Job market preparation</li>
                            <li>Resume and interview guidance</li>
                            <li>Career entry strategies</li>
                        </ul>
                        <a href="CreateAccount.php" class="btn btn-primary">Explore Graduate Career</a>
                    </div>

                    <div class="role-card">
                        <div class="role-icon">
                            <i class="fas fa-briefcase"></i>
                        </div>
                        <h3>I'm a Professional</h3>
                        <p>Advancing or changing your career trajectory</p>
                        <ul class="role-features">
                            <li>Career progression planning</li>
                            <li>Skills gap analysis</li>
                            <li>Networking opportunities</li>
                        </ul>
                        <a href="CreateAccount.php" class="btn btn-outline">Explore Professional Career</a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Assessment Preview Section -->
        <section class="assessment-preview animate-on-scroll" id="quize">
            <div class="container">
                <div class="preview-content">
                    <h2>AI-Powered Career Quizes</h2>
                    <p>Our advanced assessment analyzes your skills, personality, values, and interests to match you with ideal
                        career paths.</p>

                    <div class="assessment-features">
                        <div class="feature">
                            <i class="fas fa-brain"></i>
                            <h4>Cognitive Abilities</h4>
                            <p>Identify your natural strengths and thinking patterns</p>
                        </div>
                        <div class="feature">
                            <i class="fas fa-heart"></i>
                            <h4>Interest Inventory</h4>
                            <p>Discover what truly motivates and engages you</p>
                        </div>
                        <div class="feature">
                            <i class="fas fa-chart-line"></i>
                            <h4>Skills Evaluation</h4>
                            <p>Assess your current abilities and potential for growth</p>
                        </div>
                    </div>

                    <a href="assessment-intro.php" class="btn btn-primary btn-large">Start Free Quizzes</a>
                </div>


                <div class="users-color-container">
                    <span class="item" style="--i: 1"></span>
                    <img class="item"
                        src="https://github.com/ecemgo/mini-samples-great-tricks/assets/13468728/274f29ce-0d3f-4ac2-a2aa-f9b7bd188b2a"
                        style="--i: 2" alt="Decorative image" />
                    <span class="item" style="--i: 3"></span>
                    <img class="item"
                        src="https://github.com/ecemgo/mini-samples-great-tricks/assets/13468728/b8a14493-3d9f-4b9b-b93a-56d0bc7243e9"
                        style="--i: 4" alt="Decorative image" />

                    <img class="item"
                        src="https://github.com/ecemgo/mini-samples-great-tricks/assets/13468728/03e51e1e-9750-45a5-b75e-a1e341d4562a"
                        style="--i: 10" alt="Decorative image" />
                    <span class="item" style="--i: 11"></span>
                    <img class="item"
                        src="https://github.com/ecemgo/mini-samples-great-tricks/assets/13468728/5eb50f89-3e5a-480e-860c-8d40d3ba9ffe"
                        style="--i: 12" alt="Decorative image" />
                    <span class="item" style="--i: 5"></span>

                    <span class="item" style="--i: 9"></span>
                    <img class="item"
                        src="https://github.com/ecemgo/mini-samples-great-tricks/assets/13468728/86c71a79-2efe-4567-8665-b1e5a1fd9735"
                        style="--i: 8" alt="Decorative image" />
                    <span class="item" style="--i: 7"></span>
                    <img class="item"
                        src="https://github.com/ecemgo/mini-samples-great-tricks/assets/13468728/97ef9643-5202-41aa-80f0-ceeabccdd099"
                        style="--i: 6" alt="Decorative image" />
                </div>

            </div>
        </section>

        <!-- Features Section -->
        <section class="features-section animate-on-scroll" id="features">
            <div class="container">
                <h2 class="section-title">Comprehensive Career Development</h2>
                <p class="section-subtitle">Everything you need to navigate your career journey successfully</p>

                <div class="features-tabs">
                    <div class="tab-headers">
                        <button class="tab-header active" data-tab="tab-1">Personalized Dashboard</button>
                        <button class="tab-header" data-tab="tab-2">Skill Development</button>
                        <button class="tab-header" data-tab="tab-3">Career Matching</button>
                        <button class="tab-header" data-tab="tab-4">Networking</button>
                    </div>

                    <div class="tab-contents">
                        <div class="tab-content active" id="tab-1">
                            <div class="tab-visual">
                                <img src="Frontassets/abc.png" alt="Personalized Dashboard">
                            </div>
                            <div class="tab-info">
                                <h3>Your Career Command Center</h3>
                                <p>Access a personalized dashboard that tracks your progress, recommends next steps, and keeps all your
                                    career resources in one place.</p>
                                <ul>
                                    <li>Progress tracking and milestones</li>
                                    <li>Personalized recommendations</li>
                                    <li>Career timeline visualization</li>
                                    <li>Goal setting and achievement tracking</li>
                                </ul>
                            </div>
                        </div>

                        <div class="tab-content" id="tab-2">
                            <div class="tab-visual">
                                <img src="Frontassets/skill.png" alt="Skill Development">
                            </div>
                            <div class="tab-info">
                                <h3>Build In-Demand Skills</h3>
                                <p>Access personalized learning paths and resources to develop the skills employers are looking for.</p>
                                <ul>
                                    <li>Personalized learning recommendations</li>
                                    <li>Skill gap analysis</li>
                                    <li>Progress tracking and certifications</li>
                                    <li>Micro-learning modules</li>
                                </ul>
                            </div>
                        </div>

                        <div class="tab-content" id="tab-3">
                            <div class="tab-visual">
                                <img src="Frontassets/wale.png" alt="Career Matching">
                            </div>
                            <div class="tab-info">
                                <h3>Find Your Perfect Career Match</h3>
                                <p>Our AI algorithm matches your unique profile with ideal career opportunities.</p>
                                <ul>
                                    <li>Personalized career recommendations</li>
                                    <li>Company culture matching</li>
                                    <li>Salary insights and comparisons</li>
                                    <li>Job market trends analysis</li>
                                </ul>
                            </div>
                        </div>

                        <div class="tab-content" id="tab-4">
                            <div class="tab-visual">
                                <img src="Frontassets/walee.png" alt="Networking">
                            </div>
                            <div class="tab-info">
                                <h3>Connect with Professionals</h3>
                                <p>Build your professional network and connect with mentors, peers, and industry leaders.</p>
                                <ul>
                                    <li>Industry-specific networking events</li>
                                    <li>Mentor matching program</li>
                                    <li>Professional community forums</li>
                                    <li>Virtual career fairs</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Testimonials Section -->
        <section class="testimonials-section animate-on-scroll" id="testimonials">
            <div class="container">
                <h2 class="section-title">Success Stories</h2>
                <p class="section-subtitle">Hear from people who transformed their careers with PathSeeker</p>

                <div class="testimonials-slider">
                    <div class="testimonial active">
                        <div class="testimonial-content">
                            <div class="quote-icon">"</div>
                            <p>PathSeeker helped me transition from marketing to data science. Their skill gap analysis and learning
                                roadmap made it possible in just 9 months!</p>
                        </div>
                        <div class="testimonial-author">
                            <img src="Frontassets/t1.jpg" alt="Sarah Johnson">
                            <div class="author-info">
                                <h4>Sarah Johnson</h4>
                                <p>Data Analyst at TechVision</p>
                            </div>
                        </div>
                    </div>

                    <div class="testimonial">
                        <div class="testimonial-content">
                            <div class="quote-icon">"</div>
                            <p>As a recent graduate, I was lost about my career direction. PathSeeker's assessment pinpointed my
                                strengths and connected me with perfect entry-level opportunities.</p>
                        </div>
                        <div class="testimonial-author">
                            <img src="Frontassets/t2.jpg" alt="Michael Chen">
                            <div class="author-info">
                                <h4>Michael Chen</h4>
                                <p>Software Developer at InnoTech</p>
                            </div>
                        </div>
                    </div>

                    <div class="testimonial">
                        <div class="testimonial-content">
                            <div class="quote-icon">"</div>
                            <p>After 10 years in finance, I wanted a career change but didn't know where to start. PathSeeker showed
                                me how my skills transfer to product management and guided my transition.</p>
                        </div>
                        <div class="testimonial-author">
                            <img src="Frontassets/t3.jpg" alt="Jessica Williams">
                            <div class="author-info">
                                <h4>Jessica Williams</h4>
                                <p>Product Manager at FinSolutions</p>
                            </div>
                        </div>
                    </div>

                    <div class="testimonial-nav">
                        <button class="testimonial-prev"><i class="fas fa-chevron-left"></i></button>
                        <button class="testimonial-next"><i class="fas fa-chevron-right"></i></button>
                    </div>
                </div>
            </div>
        </section>



        <!-- About Section -->
        <section class="ps-about-section animate-on-scroll" id="about">
            <div class="ps-container">
                <div class="ps-about-header">
                    <h2 class="ps-section-title">Redefining Career Guidance</h2>
                    <p class="ps-section-subtitle">Where cutting-edge technology meets human potential</p>
                </div>

                <div class="ps-about-content">
                    <div class="ps-about-visual">
                        <div class="ps-floating-shapes">
                            <div class="ps-shape ps-shape-1"></div>
                            <div class="ps-shape ps-shape-2"></div>
                            <div class="ps-shape ps-shape-3"></div>
                            <div class="ps-shape ps-shape-4"></div>
                        </div>
                        <div class="ps-main-image">
                            <img src="Frontassets/about.png" alt="PathSeeker Technology" class="ps-scale-in">
                        </div>
                        <div class="ps-stats-overlay">
                            <div class="ps-stat-item ps-fade-in-up" data-delay="0">
                                <span class="ps-stat-number" data-count="500000">0</span>
                                <span class="ps-stat-label">Users Transformed</span>
                            </div>
                            <div class="ps-stat-item ps-fade-in-up" data-delay="100">
                                <span class="ps-stat-number" data-count="96">0</span>
                                <span class="ps-stat-label">Satisfaction Rate</span>
                            </div>
                            <div class="ps-stat-item ps-fade-in-up" data-delay="200">
                                <span class="ps-stat-number" data-count="150">0</span>
                                <span class="ps-stat-label">Countries Served</span>
                            </div>
                        </div>
                    </div>

                    <div class="ps-about-info">
                        <div class="ps-info-tabs">
                            <div class="ps-tab-headers">
                                <button class="ps-tab-header active" data-tab="mission">
                                    <i class="fas fa-bullseye"></i>
                                    <span>Our Mission</span>
                                </button>
                                <button class="ps-tab-header" data-tab="vision">
                                    <i class="fas fa-eye"></i>
                                    <span>Our Vision</span>
                                </button>
                                <button class="ps-tab-header" data-tab="values">
                                    <i class="fas fa-heart"></i>
                                    <span>Our Values</span>
                                </button>
                            </div>

                            <div class="ps-tab-contents">
                                <div class="ps-tab-content active" id="mission">
                                    <h3>Empowering Career Journeys</h3>
                                    <p>We believe everyone deserves a fulfilling career. Our mission is to democratize career guidance
                                        through AI-powered technology that makes personalized career development accessible to all.</p>
                                    <ul>
                                        <li><i class="fas fa-check"></i> Make career guidance accessible to everyone</li>
                                        <li><i class="fas fa-check"></i> Leverage AI to provide personalized insights</li>
                                        <li><i class="fas fa-check"></i> Bridge the gap between education and employment</li>
                                    </ul>
                                </div>

                                <div class="ps-tab-content" id="vision">
                                    <h3>A World of Fulfilling Careers</h3>
                                    <p>We envision a future where individuals worldwide can easily discover and pursue careers aligned
                                        with their unique strengths, values, and aspirations.</p>
                                    <ul>
                                        <li><i class="fas fa-check"></i> Reduce career uncertainty and dissatisfaction</li>
                                        <li><i class="fas fa-check"></i> Create more efficient talent markets</li>
                                        <li><i class="fas fa-check"></i> Help organizations find ideal talent matches</li>
                                    </ul>
                                </div>

                                <div class="ps-tab-content" id="values">
                                    <h3>What Guides Us</h3>
                                    <p>Our values are the foundation of everything we do, from product development to user support.</p>
                                    <ul>
                                        <li><i class="fas fa-check"></i> <strong>Empathy:</strong> We listen first and design with
                                            compassion</li>
                                        <li><i class="fas fa-check"></i> <strong>Innovation:</strong> We continuously push boundaries</li>
                                        <li><i class="fas fa-check"></i> <strong>Integrity:</strong> We're transparent and ethical in all we
                                            do</li>
                                        <li><i class="fas fa-check"></i> <strong>Impact:</strong> We measure success by lives transformed
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ps-team-section">
                    <h3 class="ps-section-titles">Our Leadership Team</h3>
                    <div class="ps-team-grid">
                        <div class="ps-team-member">
                            <div class="ps-member-image">
                                <img src="Frontassets/waleed.png" alt="Sarah Johnson, CEO">
                                <div class="ps-member-overlay">
                                    <div class="ps-social-links">
                                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                                        <a href="#"><i class="fab fa-twitter"></i></a>
                                    </div>
                                </div>
                            </div>
                            <h4>Waleed</h4>
                            <p>CEO & Founder</p>
                        </div>

                        <div class="ps-team-member">
                            <div class="ps-member-image">
                                <img src="Frontassets/zohair.png" alt="Michael Chen, CTO">
                                <div class="ps-member-overlay">
                                    <div class="ps-social-links">
                                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                                        <a href="#"><i class="fab fa-twitter"></i></a>
                                    </div>
                                </div>
                            </div>
                            <h4>Michael Chen</h4>
                            <p>Chief Technology Officer</p>
                        </div>

                        <div class="ps-team-member">
                            <div class="ps-member-image">
                                <img src="Frontassets/waleed.png" alt="Jessica Williams, CPO">
                                <div class="ps-member-overlay">
                                    <div class="ps-social-links">
                                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                                        <a href="#"><i class="fab fa-twitter"></i></a>
                                    </div>
                                </div>
                            </div>
                            <h4>Jessica Williams</h4>
                            <p>Chief Product Officer</p>
                        </div>

                        <div class="ps-team-member">
                            <div class="ps-member-image">
                                <img src="Frontassets/waleed.png" alt="David Kim, Head of AI">
                                <div class="ps-member-overlay">
                                    <div class="ps-social-links">
                                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                                        <a href="#"><i class="fab fa-twitter"></i></a>
                                    </div>
                                </div>
                            </div>
                            <h4>David Kim</h4>
                            <p>Head of AI Research</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Contact Section -->
        <section class="contact-section animate-on-scroll" id="contact">
            <div class="container">
                <h2 class="section-title">Get In Touch</h2>
                <p class="section-subtitle">Have questions about your career path? We're here to help!</p>

                <div class="contact-container">
                    <div class="contact-info">
                        <div class="contact-item">
                            <div class="contact-icon">
                                📍
                            </div>
                            <div class="contact-details">
                                <h4>Our Location</h4>
                                <p>123 Career Street, Guidance City, GC 12345</p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                📞
                            </div>
                            <div class="contact-details">
                                <h4>Phone Number</h4>
                                <p>+1 (555) 123-4567</p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                ✉
                            </div>
                            <div class="contact-details">
                                <h4>Email Address</h4>
                                <p>info@pathseeker.com</p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                🕒
                            </div>
                            <div class="contact-details">
                                <h4>Working Hours</h4>
                                <p>Monday - Friday: 9AM - 6PM</p>
                            </div>
                        </div>
                    </div>

                    <div class="contact-form-container">
                        <form id="contactForm" class="contact-form" method="POST">
                            <!-- Honeypot field for spam protection -->
                            <div style="position: absolute; left: -5000px;" aria-hidden="true">
                                <input type="text" name="honeypot" tabindex="-1">
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="name">Full Name *</label>
                                    <input type="text" id="name" name="name">
                                    <span class="error-message" id="name-error"></span>
                                </div>

                                <div class="form-group">
                                    <label for="email">Email Address *</label>
                                    <input type="email" id="email" name="email">
                                    <span class="error-message" id="email-error"></span>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="phone">Phone Number</label>
                                    <input type="tel" id="phone" name="phone">
                                    <span class="error-message" id="phone-error"></span>
                                </div>

                                <div class="form-group">
                                    <label for="subject">Subject *</label>
                                    <input type="text" id="subject" name="subject">
                                    <span class="error-message" id="subject-error"></span>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="message">Your Message *</label>
                                <textarea id="message" name="message" rows="5"></textarea>
                                <span class="error-message" id="message-error"></span>
                            </div>

                            <button type="submit" class="btn btn-primary btn-large" id="submitBtn">
                                <span id="submitText">Send Message</span>
                                <div id="submitSpinner" class="spinner"></div>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <!-- Notification Toast -->
        <div id="toast" class="toast hidden">
            <span id="toast-message"></span>
            <button onclick="hideToast()">&times;</button>

        </div>

        <!-- CTA Section -->
        <section class="cta-section animate-on-scroll">
            <div class="container">
                <div class="cta-content">
                    <h2>Ready to Discover Your Ideal Career Path?</h2>
                    <p>Join thousands who have found their purpose and direction with PathSeeker</p>
                    <a href="CreateAccount.php" class="btn btn-primary btn-large">Create Your Account</a>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="footer animate-on-scroll">
        <div class="container">
            <div class="footer-content">
                <div class="footer-brand">
                    <a href="index.php" class="footer-logo">
                        <img src="Frontassets/path seeker final icon-01.png" alt="PathSeeker Logo">
                        <span>PathSeeker</span>
                    </a>
                    <p>Helping individuals worldwide discover and pursue fulfilling careers through AI-powered guidance and
                        resources.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>

                <div class="footer-links">
                    <div class="footer-column">
                        <h4>Platform</h4>
                        <ul>
                            <li><a href="features.php">Features</a></li>
                            <li><a href="pricing.php">Pricing</a></li>
                            <li><a href="success-stories.php">Success Stories</a></li>
                            <li><a href="security.php">Security</a></li>
                        </ul>
                    </div>

                    <div class="footer-column">
                        <h4>Resources</h4>
                        <ul>
                            <li><a href="blog.php">Career Blog</a></li>
                            <li><a href="webinars.php">Webinars</a></li>
                            <li><a href="ebooks.php">E-Books</a></li>
                            <li><a href="career-resources.php">Career Resources</a></li>
                        </ul>
                    </div>

                    <div class="footer-column">
                        <h4>Company</h4>
                        <ul>
                            <li><a href="about.php">About Us</a></li>
                            <li><a href="careers.php">Careers</a></li>
                            <li><a href="contact.php">Contact</a></li>
                            <li><a href="press.php">Press</a></li>
                        </ul>
                    </div>

                    <div class="footer-column">
                        <h4>Support</h4>
                        <ul>
                            <li><a href="help-center.php">Help Center</a></li>
                            <li><a href="faq.php">FAQ</a></li>
                            <li><a href="privacy.php">Privacy Policy</a></li>
                            <li><a href="terms.php">Terms of Service</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> PathSeeker. All rights reserved.</p>
                <div class="footer-bottom-links">
                    <a href="accessibility.php">Accessibility</a>
                    <a href="sitemap.php">Sitemap</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r134/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/vanta@latest/dist/vanta.birds.min.js"></script>
    <script src="Frontassets/js/main.js"></script>
    <script src="Frontassets/js/scroll-animations.js"></script>
</body>

</html>