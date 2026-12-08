<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SmileCare | Dental Clinic</title>

    <link rel="stylesheet" href="{{ asset('css/home.css') }}">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="home-page">

    <!-- NAVIGATION -->
    <header id="image" class="home-hero-shell">

        <nav class="home-navbar">

            <a href="{{ route('home') }}" class="home-logo">
                <img src="{{ asset('images/logo.png') }}" alt="SmileCare Logo">
                <span>SmileCare</span>
            </a>

            <ul class="home-nav-links">
                <li><a href="#home" class="active">Home</a></li>

                <li>
                    <a href="{{ route('services') }}">Services</a>
                </li>

                <li>
                    <a href="#about">About Us</a>
                </li>

                <li>
                    <a href="#contact">Contact</a>
                </li>
            </ul>

            <div class="home-nav-actions">

                @if (session()->has('user_id'))

                    <span class="home-user-name">
                        Hi, {{ session('user_name') }}
                    </span>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf

                        <button type="submit" class="home-login-btn">
                            Logout
                        </button>
                    </form>

                @else

                    <a href="{{ route('login') }}" class="home-login-btn">
                        Login
                    </a>

                @endif

                <a href="{{ route('book') }}" class="home-book-btn">
                    Book Appointment
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>

        </nav>


        <!-- HERO SECTION -->
        <section id="home" class="home-hero">

            <div class="home-hero-content">

                <span class="home-eyebrow">
                    <i class="fa-solid fa-tooth"></i>
                    WELCOME TO SMILECARE
                </span>

                <h1>
                    Your Smile Deserves
                    <span>the Best Care.</span>
                </h1>

                <p>
                    We make dental care easier and more convenient
                    through professional service and simple online
                    appointment scheduling.
                </p>

                <div class="home-hero-actions">

                    <a href="{{ route('book') }}" class="home-primary-btn">
                        Book an Appointment
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                    <a href="{{ route('services') }}" class="home-secondary-btn">
                        Explore Our Services
                    </a>

                </div>

                <div class="home-hero-note">
                    <i class="fa-solid fa-calendar-check"></i>
                    A simpler way to schedule your dental visit.
                </div>

            </div>

        </section>

    </header>


    <main>

        <!-- INTRODUCTION / ABOUT -->
        <section id="about" class="home-about-section">

            <div class="home-section-heading">

                <span class="home-section-label">ABOUT SMILECARE</span>

                <h2>
                    Taking Care of Your Smile
                    <span>Starts Here.</span>
                </h2>

                <p>
                    SmileCare is a dental clinic appointment platform
                    designed to make scheduling dental visits easier.
                    Our goal is to provide a convenient experience
                    for patients looking for dental care.
                </p>

            </div>


            <!-- MISSION AND VISION -->
            <div class="home-purpose-grid">

                <article class="home-purpose-card">

                    <div class="home-icon">
                        <i class="fa-solid fa-bullseye"></i>
                    </div>

                    <h3>Our Mission</h3>

                    <p>
                        To provide quality dental care through
                        professional service, patient-centered
                        attention, and convenient appointment
                        scheduling.
                    </p>

                </article>


                <article class="home-purpose-card">

                    <div class="home-icon">
                        <i class="fa-solid fa-eye"></i>
                    </div>

                    <h3>Our Vision</h3>

                    <p>
                        To become a trusted dental clinic recognized
                        for helping individuals and families achieve
                        healthy and confident smiles.
                    </p>

                </article>

            </div>

        </section>


        <!-- WHY CHOOSE US -->
        <section class="home-why-section">

            <div class="home-section-heading">

                <span class="home-section-label">WHY CHOOSE SMILECARE?</span>

                <h2>
                    Dental Care Made
                    <span>More Convenient.</span>
                </h2>

                <p>
                    We focus on making your dental appointment
                    experience simple, accessible, and comfortable.
                </p>

            </div>


            <div class="home-feature-grid">

                <article class="home-feature-card">

                    <div class="home-feature-icon">
                        <i class="fa-solid fa-user-doctor"></i>
                    </div>

                    <h3>Professional Dental Care</h3>

                    <p>
                        Dental services focused on patient care
                        and individual needs.
                    </p>

                </article>


                <article class="home-feature-card">

                    <div class="home-feature-icon">
                        <i class="fa-solid fa-calendar-days"></i>
                    </div>

                    <h3>Easy Online Booking</h3>

                    <p>
                        Request your dental appointment online
                        without the hassle of manual scheduling.
                    </p>

                </article>


                <article class="home-feature-card">

                    <div class="home-feature-icon">
                        <i class="fa-solid fa-heart"></i>
                    </div>

                    <h3>Patient-Focused Experience</h3>

                    <p>
                        We aim to make every patient's
                        appointment experience convenient.
                    </p>

                </article>

            </div>

        </section>


        <!-- BOOKING CALL TO ACTION -->
        <section class="home-cta-section">

            <div class="home-cta-content">

                <span class="home-section-label">
                    YOUR JOURNEY TO A HEALTHIER SMILE
                </span>

                <h2>
                    Ready for a Healthier,
                    Brighter Smile?
                </h2>

                <p>
                    Take the first step toward better dental care.
                    Book your appointment with SmileCare today.
                </p>

                <a href="{{ route('book') }}" class="home-cta-btn">
                    Schedule an Appointment
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>

            <div class="home-cta-icon">
                <i class="fa-solid fa-tooth"></i>
            </div>

        </section>

    </main>


    <!-- FOOTER -->
    <footer id="contact" class="home-footer">

        <div class="home-footer-grid">


            <!-- BRAND -->
            <div class="home-footer-brand">

                <a href="{{ route('home') }}" class="home-footer-logo">

                    <img src="{{ asset('images/logo.png') }}" alt="SmileCare Logo">

                    <span>SmileCare</span>

                </a>

                <p>
                    Making dental appointment scheduling
                    easier and more convenient for everyone.
                </p>

                <div class="home-social-links">

                    <a href="https://www.facebook.com/benedict.hipe20" target="_blank" rel="noopener noreferrer"
                        aria-label="Facebook">

                        <i class="fa-brands fa-facebook-f"></i>

                    </a>

                    <a href="mailto:SmileCare@gmail.com" aria-label="Email">

                        <i class="fa-solid fa-envelope"></i>

                    </a>

                    <a href="https://www.instagram.com/bene3eee/?hl=en" target="_blank" rel="noopener noreferrer"
                        aria-label="Instagram">

                        <i class="fa-brands fa-instagram"></i>

                    </a>

                </div>

            </div>


            <!-- QUICK LINKS -->
            <div class="home-footer-column">

                <h3>Explore</h3>

                <ul>

                    <li>
                        <a href="{{ route('home') }}">Home</a>
                    </li>

                    <li>
                        <a href="{{ route('services') }}">Services</a>
                    </li>

                    <li>
                        <a href="#about">About Us</a>
                    </li>

                    <li>
                        <a href="{{ route('book') }}">Book Appointment</a>
                    </li>

                </ul>

            </div>


            <!-- CONTACT -->
            <div class="home-footer-column">

                <h3>Contact Information</h3>

                <p>
                    <i class="fa-solid fa-phone"></i>
                    <a href="tel:09932349806">09932349806</a>
                </p>

                <p>
                    <i class="fa-solid fa-envelope"></i>
                    <a href="mailto:SmileCare@gmail.com">
                        SmileCare@gmail.com
                    </a>
                </p>

                <p>
                    <i class="fa-solid fa-location-dot"></i>
                    Sanjose, Plaridel, Bulacan
                </p>

            </div>


            <!-- OPERATING HOURS -->
            <div class="home-footer-column">

                <h3>Operating Hours</h3>

                <p>
                    <i class="fa-regular fa-clock"></i>
                    Monday - Saturday
                </p>

                <p class="home-footer-hours">
                    8:00 AM - 10:00 PM
                </p>

            </div>

        </div>


        <!-- EDUCATIONAL DISCLAIMER -->
        <div class="home-footer-disclaimer">

            <div class="disclaimer-icon">
                <i class="fa-solid fa-circle-info"></i>
            </div>

            <div class="disclaimer-content">

                <h4>Educational Project Notice</h4>

                <p>
                    SmileCare is a student-developed website created
                    for educational purposes only. It does not represent
                    an actual dental clinic or provide real dental services.
                </p>

            </div>

        </div>


        <!-- COPYRIGHT -->
        <div class="home-footer-bottom">

            <p>
                &copy; {{ date('Y') }} SmileCare Dental Clinic.
                All rights reserved.
            </p>

        </div>

    </footer>

</body>

</html>