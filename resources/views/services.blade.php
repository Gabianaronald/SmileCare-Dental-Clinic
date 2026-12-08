
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Our Dental Services | SmileCare</title>

    <link rel="stylesheet" href="{{ asset('css/services-page.css') }}">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="svc-page">

    <!-- NAVIGATION -->
    <header class="svc-header">

        <nav class="svc-navbar">

            <a href="{{ route('home') }}" class="svc-logo">
                <img src="{{ asset('images/logo.png') }}" alt="SmileCare Logo">
                <span>SmileCare</span>
            </a>

            <ul class="svc-nav-links">
                <li>
                    <a href="{{ route('home') }}">Home</a>
                </li>

                <li>
                    <a href="{{ route('services') }}" class="active">
                        Services
                    </a>
                </li>

                <li>
                    <a href="{{ route('home') }}#about">About Us</a>
                </li>

                <li>
                    <a href="{{ route('home') }}#contact">Contact</a>
                </li>
            </ul>

            <div class="svc-nav-actions">

                @if (session()->has('user_id'))

                    <span class="svc-welcome">
                        Hello, {{ session('user_name') }}
                    </span>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="svc-login-btn">
                            Logout
                        </button>
                    </form>

                @else

                    <a href="{{ route('login') }}" class="svc-login-btn">
                        Login
                    </a>

                @endif

                <a href="{{ route('book') }}" class="svc-book-btn">
                    Book Appointment
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>

        </nav>

    </header>


    <!-- PAGE INTRODUCTION -->
    <main>

        <section class="svc-hero">

            <div class="svc-hero-content">

                <span class="svc-eyebrow">
                    <i class="fa-solid fa-tooth"></i>
                    SMILECARE DENTAL CLINIC
                </span>

                <h1>
                    Quality Dental Care
                    <span>For Your Smile.</span>
                </h1>

                <p>
                    Explore our dental services and find the right
                    appointment option for your needs. Your journey
                    to a healthier smile starts here.
                </p>

                <a href="#service-list" class="svc-explore-btn">
                    Explore Services
                    <i class="fa-solid fa-arrow-down"></i>
                </a>

            </div>

        </section>


        <!-- SERVICES SECTION -->
        <section id="service-list" class="svc-section">

            <div class="svc-section-heading">

                <span class="svc-section-label">OUR SERVICES</span>

                <h2>Explore Our Dental Services</h2>

                <p>
                    Choose from our available dental services
                    and request an appointment online.
                </p>

            </div>


            @php
                $services = [
                    [
                        'name' => 'Dental Cleaning',
                        'image' => 'dental-cleaning.jpg',
                        'description' => 'Professional cleaning to help maintain good oral hygiene.',
                        'icon' => 'fa-tooth',
                    ],
                    [
                        'name' => 'Tooth Extraction',
                        'image' => 'toothextraction.jpg',
                        'description' => 'Dental evaluation and treatment for teeth that may need removal.',
                        'icon' => 'fa-teeth',
                    ],
                    [
                        'name' => 'Dental Braces',
                        'image' => 'dental-braces.jpg',
                        'description' => 'Orthodontic treatment to help improve tooth alignment.',
                        'icon' => 'fa-teeth-open',
                    ],
                    [
                        'name' => 'Tooth Filling',
                        'image' => 'tooth-filling.jpg',
                        'description' => 'Treatment to restore teeth affected by cavities or damage.',
                        'icon' => 'fa-tooth',
                    ],
                    [
                        'name' => 'Dentures',
                        'image' => 'dentures.jpg',
                        'description' => 'Dental replacement options for missing teeth.',
                        'icon' => 'fa-teeth',
                    ],
                    [
                        'name' => 'Fluoride Treatment',
                        'image' => 'flouride.jpg',
                        'description' => 'Preventive dental care to help strengthen tooth enamel.',
                        'icon' => 'fa-shield-heart',
                    ],
                    [
                        'name' => 'Dental Implant',
                        'image' => 'implant.jpg',
                        'description' => 'An option for replacing missing teeth with implant-supported restorations.',
                        'icon' => 'fa-tooth',
                    ],
                    [
                        'name' => 'Root Canal',
                        'image' => 'rootcanal.jpg',
                        'description' => 'Treatment for problems affecting the inside of a tooth.',
                        'icon' => 'fa-teeth-open',
                    ],
                    [
                        'name' => 'Wisdom Tooth Removal',
                        'image' => 'wisdom.jpg',
                        'description' => 'Dental assessment and treatment for problematic wisdom teeth.',
                        'icon' => 'fa-tooth',
                    ],
                ];
            @endphp


            <div class="svc-grid">

                @foreach ($services as $service)

                    <article class="svc-card">

                        <div class="svc-card-image">

                            <img
                                src="{{ asset('images/' . $service['image']) }}"
                                alt="{{ $service['name'] }}"
                                loading="lazy"
                            >

                            <span class="svc-card-icon">
                                <i class="fa-solid {{ $service['icon'] }}"></i>
                            </span>

                        </div>


                        <div class="svc-card-content">

                            <h3>{{ $service['name'] }}</h3>

                            <p>{{ $service['description'] }}</p>

                            <a
                                href="{{ route('book', ['service' => $service['name']]) }}"
                                class="svc-card-btn"
                            >
                                Book This Service
                                <i class="fa-solid fa-arrow-right"></i>
                            </a>

                        </div>

                    </article>

                @endforeach

            </div>

        </section>


        <!-- CALL TO ACTION -->
        <section class="svc-cta">

            <div class="svc-cta-content">

                <span>YOUR SMILE MATTERS</span>

                <h2>Ready to Schedule Your Dental Visit?</h2>

                <p>
                    Choose your preferred service and submit
                    an appointment request through SmileCare.
                </p>

                <a href="{{ route('book') }}" class="svc-cta-btn">
                    Book an Appointment
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>

            <div class="svc-cta-icon">
                <i class="fa-solid fa-tooth"></i>
            </div>

        </section>

    </main>


    <!-- FOOTER -->
    <footer class="svc-footer">

        <div class="svc-footer-content">

            <div class="svc-footer-brand">

                <a href="{{ route('home') }}" class="svc-logo">
                    <img src="{{ asset('images/logo.png') }}" alt="SmileCare Logo">
                    <span>SmileCare</span>
                </a>

                <p>
                    Making dental appointment scheduling
                    easier and more convenient.
                </p>

            </div>


            <div class="svc-footer-column">

                <h3>Explore</h3>

                <a href="{{ route('home') }}">Home</a>
                <a href="{{ route('services') }}">Services</a>
                <a href="{{ route('home') }}#about">About Us</a>
                <a href="{{ route('book') }}">Book Appointment</a>

            </div>


            <div class="svc-footer-column">

                <h3>Contact</h3>

                <a href="tel:09932349806">
                    <i class="fa-solid fa-phone"></i>
                    09932349806
                </a>

                <a href="mailto:SmileCare@gmail.com">
                    <i class="fa-solid fa-envelope"></i>
                    SmileCare@gmail.com
                </a>

                <p>
                    <i class="fa-solid fa-location-dot"></i>
                    Sanjose, Plaridel, Bulacan
                </p>

            </div>

        </div>


        <div class="svc-footer-bottom">

            &copy; {{ date('Y') }} SmileCare Dental Clinic.
            All rights reserved.

        </div>

    </footer>

</body>
</html>
