<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>InvestWise Financial Solutions</title>
    <link rel="stylesheet" href="styles.css">
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-1499863120623626"
     crossorigin="anonymous"></script>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
    <style>
        .testimonial-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #4361ee;
            margin-right: 0.5rem;
        }
        /* Responsive Navigation */
.hamburger {
    display: none;
    flex-direction: column;
    cursor: pointer;
    margin-left: auto;
    margin-right: 16px;
    height: 40px;
    width: 48px;
    justify-content: center;
    align-items: center;
    background: #fff;
    border: 2px solid #4361ee;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(67,97,238,0.12);
    z-index: 200;
    transition: background 0.2s, border 0.2s;
}
.hamburger:hover {
    background: #4361ee;
    border-color: #2743b8;
}
.hamburger span {
    height: 5px;
    width: 32px;
    background: #4361ee;
    margin: 5px 0;
    border-radius: 3px;
    display: block;
    transition: background 0.3s;
}
.hamburger:hover span {
    background: #fff;
}

@media (max-width: 900px) {
    .nav-links {
        display: none;
        flex-direction: column;
        background: #fff;
        position: absolute;
        top: 70px;
        left: 0;
        width: 100%;
        box-shadow: 0 4px 12px rgba(0,0,0,0.07);
        z-index: 100;
        padding: 0;
        margin: 0;
    }
    .nav-links.active {
        display: flex;
    }
    .nav-links li {
        text-align: center;
        padding: 18px 0;
        border-bottom: 1px solid #eee;
    }
    .hamburger {
        display: flex;
    }
    nav {
        position: relative;
    }
}
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">
                <img src="logoo.jpg" alt="InvestWise Logo">
                <span class="company-name">InvestWise</span>
            </div>
            <ul class="nav-links">
                <li><a href="#home">Home</a></li>
                <li><a href="#about">About Us</a></li>
                <li><a href="#services">Services</a></li>
                <li><a href="#testimonies">Testimonies</a></li>
                <li><a href="login.php" class="cta-button">Login</a></li>
            </ul>
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </nav>
    </header>

    <main>
        <section id="home" class="hero-section">
            <div class="hero-content">
                <h1>Strategic Financial Solutions for Your Future</h1>
                <p>Empowering individuals and businesses to achieve financial freedom through expert guidance and personalized strategies.</p>
                <div class="cta-buttons">
                    <button class="primary-btn" onclick="window.location.href='signup.php'">Get Started</button>
                    <button class="secondary-btn" onclick="window.location.href='#services'">Our Services</button>
                </div>
            </div>
        </section>

        <section id="about" class="about-section">
            <div class="section-header">
                <h2>About <span class="highlight">InvestWise</span></h2>
                <div class="underline"></div>
            </div>
            
            <div class="about-content">
                <div class="about-image">
                    <img src="team.jpg" alt="Our Team">
                </div>
                <div class="about-text">
                    <h3>Your Trusted Financial Partner Since 2005</h3>
                    <p>At InvestWise, we believe that financial success begins with understanding. For over 18 years, we've been transforming complex financial landscapes into clear pathways for our clients.</p>
                    
                    <p>What sets us apart is our commitment to personalized service. We don't just offer generic advice – we craft tailored strategies that align with your unique goals, risk tolerance, and timeline.</p>
                    
                    <div class="stats-container">
                        <div class="stat-item">
                            <i class="fas fa-users"></i>
                            <h4>5,000+</h4>
                            <p>Satisfied Clients</p>
                        </div>
                        <div class="stat-item">
                            <i class="fas fa-chart-line"></i>
                            <h4>$2.3B</h4>
                            <p>Assets Managed</p>
                        </div>
                        <div class="stat-item">
                            <i class="fas fa-award"></i>
                            <h4>15+</h4>
                            <p>Industry Awards</p>
                        </div>
                    </div>
                    
                    <button class="about-cta" onclick="window.location.href='#team'">Meet Our Team</button>
                </div>
            </div>
        </section>
        
        <section id="services" class="services-section">
            <div class="section-header">
                <h2>Our <span class="highlight">Services</span></h2>
                <div class="underline"></div>
            </div>
            <div class="services-cards">
                <div class="service-card">
                    <i class="fas fa-user-friends service-icon"></i>
                    <h3>Personal Financial Planning</h3>
                    <p>One-on-one sessions to help you set financial goals, create budgets, and plan for retirement or major life events.</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-chart-line service-icon"></i>
                    <h3>Investment Advisory</h3>
                    <p>Professional advice on stocks, bonds, mutual funds, and other investment vehicles tailored to your goals and risk profile.</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-coins service-icon"></i>
                    <h3>Wealth Management</h3>
                    <p>Comprehensive management of your assets, including portfolio management, estate planning, and tax optimization.</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-briefcase service-icon"></i>
                    <h3>Business Financial Consulting</h3>
                    <p>Helping businesses with cash flow management, investment strategies, and financial forecasting.</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-piggy-bank service-icon"></i>
                    <h3>Retirement Planning</h3>
                    <p>Personalized retirement plans, including pension advice and long-term savings strategies.</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-shield-alt service-icon"></i>
                    <h3>Insurance Solutions</h3>
                    <p>Guidance on life, health, and property insurance to protect your assets and loved ones.</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-graduation-cap service-icon"></i>
                    <h3>Education Savings Plans</h3>
                    <p>Plan and invest for your children’s education through specialized savings accounts and investment products.</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-file-invoice-dollar service-icon"></i>
                    <h3>Tax Planning & Optimization</h3>
                    <p>Strategies to minimize tax liabilities and maximize after-tax returns for individuals and businesses.</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-laptop service-icon"></i>
                    <h3>Online Financial Literacy Courses</h3>
                    <p>Webinars, workshops, and self-paced courses on budgeting, investing, and financial independence.</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-sync-alt service-icon"></i>
                    <h3>Client Portfolio Reviews</h3>
                    <p>Regular reviews and rebalancing of your portfolio to ensure alignment with your goals and market conditions.</p>
                </div>
            </div>
        </section>
        
        <!-- Testimonials Section -->
        <section id="testimonies" class="testimonies-section">
            <div class="section-header">
                <h2>Client <span class="highlight">Testimonials</span></h2>
                <div class="underline"></div>
            </div>
            <div class="testimonies-cards">
                <div class="testimonial-card">
                    <div class="testimonial-rating">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                    </div>
                    <p class="testimonial-text">
                        "InvestWise helped me create a solid investment plan for my family’s future. Their team is knowledgeable and always available to answer my questions."
                    </p>
                    <div class="testimonial-client">
                        <img src="first.webp" alt="Client 1" class="testimonial-avatar">
                        <span>Mary W., Lucy</span>
                    </div>
                </div>
                <div class="testimonial-card">
                    <div class="testimonial-rating">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i>
                    </div>
                    <p class="testimonial-text">
                        "The financial literacy courses were eye-opening. I now feel confident managing my own finances and planning for retirement."
                    </p>
                    <div class="testimonial-client">
                        <img src="four.jpeg" alt="Client 2" class="testimonial-avatar">
                        <span>James K., mwaniki</span>
                    </div>
                </div>
                <div class="testimonial-card">
                    <div class="testimonial-rating">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                    </div>
                    <p class="testimonial-text">
                        "Their business consulting service helped my company improve cash flow and profitability. Highly recommended!"
                    </p>
                    <div class="testimonial-client">
                        <img src="third.jpeg" alt="Client 3" class="testimonial-avatar">
                        <span>Esther N., dennise</span>
                    </div>
                </div>
                <div class="testimonial-card">
                    <div class="testimonial-rating">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                    </div>
                    <p class="testimonial-text">
                        "I appreciate the personalized approach. InvestWise took the time to understand my goals and created a plan just for me."
                    </p>
                    <div class="testimonial-client">
                        <img src="2nd.aviv" alt="Client 4" class="testimonial-avatar">
                        <span>Samuel O., Edith</span>
                    </div>
                </div>
                <div class="testimonial-card">
                    <div class="testimonial-rating">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i>
                    </div>
                    <p class="testimonial-text">
                        "Their team is professional and trustworthy. I’ve seen real growth in my investments since joining InvestWise."
                    </p>
                    <div class="testimonial-client">
                        <img src="four.jpeg" alt="Client 5" class="testimonial-avatar">
                        <span>Grace M., Melisa</span>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="footer-content">
            <div class="footer-logo">
                <img src="logoo.jpg" alt="InvestWise Logo">
                <span>InvestWise Financial Solutions</span>
            </div>
            <div class="footer-links">
                <div class="footer-column">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="#home">Home</a></li>
                        <li><a href="#about">About Us</a></li>
                        <li><a href="#services">Services</a></li>
                        <li><a href="#testimonies">Testimonials</a></li>
                    </ul>
                </div>
                <div class="footer-column">
                    <h3>Contact Us</h3>
                    <p><i class="fas fa-map-marker-alt"></i> Financial District, New York, NY</p>
                    <p><i class="fas fa-envelope"></i> markmaina9153@gmail.com</p>
                    <p>
    <a href="https://wa.me/254745148610" target="_blank" style="color: #25D366;">
        <i class="fab fa-whatsapp"></i> Chat with us on WhatsApp
    </a>
</p>
                </div>
                <div class="footer-column">
                    <h3>Follow Us</h3>
                    <div class="social-icons">
                        <a href="https://www.facebook.com/profile.php?id=61579745800139"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
            </div>
        </div>
        <div style="text-align:center; color:#888; font-size:0.95rem; margin-top:10px;">
            This website was built by <strong>MK TEcH Limited. PHONE: 0745148610</strong>
        </div>
        <div class="copyright">
            <p>&copy; 2023 InvestWise Financial Solutions. All rights reserved.</p>
        </div>
    </footer>
    
    <script src="script.js"></script>

<script>
const hamburger = document.querySelector('.hamburger');
const navLinks = document.querySelector('.nav-links');

hamburger.addEventListener('click', function() {
    navLinks.classList.toggle('active');
});
</script>
</body>
</html>