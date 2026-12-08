
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Book an Appointment | SmileCare</title>

    <link rel="stylesheet" href="{{ asset('css/book.css') }}">
</head>

<body>

    <!-- NAVIGATION -->
    <nav class="navbar">

        <div class="logo">
            <img src="{{ asset('images/logo.png') }}" alt="SmileCare Logo">
            <span>SmileCare</span>
        </div>

        <ul class="nav-links">

            <li>
                <a href="{{ route('home') }}">Home</a>
            </li>

            <li>
                <a href="{{ route('services') }}">Services</a>
            </li>

            @if(session('user_role') === 'patient')
                <li>
                    <a href="{{ route('patient.dashboard') }}">
                        My Dashboard
                    </a>
                </li>
            @endif

            <li>
                <a href="{{ route('home') }}#about">About Us</a>
            </li>

            <li>
                <a href="{{ route('home') }}#contact">Contact</a>
            </li>

            <li>
                <a href="{{ route('book') }}" class="book-btn">
                    Book Appointment
                </a>
            </li>

        </ul>

    </nav>


    <!-- BOOKING SECTION -->
    <main class="booking-container">

        <div class="booking-card">

            <div class="card-content">

                <h2>Book an Appointment</h2>

                <p class="booking-description">
                    Schedule your dental visit with SmileCare.
                    Please complete the form below.
                </p>


                <!-- SUCCESS MESSAGE -->
                @if (session('success'))
                    <div class="success-message" role="status">
                        {{ session('success') }}
                    </div>
                @endif


                <!-- GENERAL ERROR MESSAGE -->
                @if (session('error'))
                    <div class="error-message" role="alert">
                        {{ session('error') }}
                    </div>
                @endif


                <!-- VALIDATION ERRORS -->
                @if ($errors->any())
                    <div class="error-message" role="alert">

                        <strong>Please check the following:</strong>

                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach

                    </div>
                @endif


                <!-- APPOINTMENT FORM -->
                <form action="{{ route('book.submit') }}" method="POST">

                    @csrf


                    <!-- PATIENT NAME -->
                    <div class="input-group">

                        <label for="name">Full Name</label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            placeholder="Full Name"
                            value="{{ old('name', $patient['name'] ?? '') }}"
                            autocomplete="name"
                            readonly
                            required
                        >

                    </div>


                    <!-- EMAIL -->
                    <div class="input-group">

                        <label for="email">Email Address</label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Email Address"
                            value="{{ old('email', $patient['email'] ?? '') }}"
                            autocomplete="email"
                            readonly
                            required
                        >

                    </div>


                    <!-- PHONE NUMBER -->
                    <div class="input-group">

                        <label for="phone">Phone Number</label>

                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            placeholder="Enter your phone number"
                            value="{{ old('phone') }}"
                            autocomplete="tel"
                            maxlength="30"
                            required
                        >

                        @error('phone')
                            <small class="field-error">{{ $message }}</small>
                        @enderror

                    </div>


                    <!-- AVAILABLE DENTAL SERVICES -->
                    @php
                        $availableServices = [
                            'Dental Cleaning',
                            'Tooth Extraction',
                            'Dental Braces',
                            'Tooth Filling',
                            'Dentures',
                            'Fluoride Treatment',
                            'Dental Implant',
                            'Root Canal',
                            'Wisdom Tooth Removal',
                        ];

                        $currentService = old('service', $selectedService ?? '');
                    @endphp

                    <div class="input-group">

                        <label for="service">Choose Dental Service</label>

                        <select id="service" name="service" required>

                            <option value="" disabled
                                {{ $currentService === '' ? 'selected' : '' }}>
                                -- Select a Dental Service --
                            </option>

                            @foreach ($availableServices as $service)

                                <option
                                    value="{{ $service }}"
                                    {{ $currentService === $service ? 'selected' : '' }}
                                >
                                    {{ $service }}
                                </option>

                            @endforeach

                        </select>

                        @error('service')
                            <small class="field-error">{{ $message }}</small>
                        @enderror

                    </div>


                    <!-- APPOINTMENT DATE -->
                    <div class="input-group">

                        <label for="date">Appointment Date</label>

                        <input
                            type="date"
                            id="date"
                            name="date"
                            value="{{ old('date') }}"
                            min="{{ now()->toDateString() }}"
                            required
                        >

                        @error('date')
                            <small class="field-error">{{ $message }}</small>
                        @enderror

                    </div>

                    <!-- APPOINTMENT TIME -->
                    <div class="input-group">
                        <label for="time">Appointment Time</label>

                        <select id="time" name="time" required disabled>
                            <option value="">-- Select a date first --</option>
                        </select>

                        @error('time')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </div>


                    <!-- SUBMIT BUTTON -->
                    <button type="submit" class="bookBtn">
                        Submit Appointment
                    </button>

                </form>

            </div>

        </div>

    </main>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const dateInput = document.getElementById('date');
    const timeSelect = document.getElementById('time');
    const oldTime = @json(old('time'));

    async function loadAvailableTimes() {
        const selectedDate = dateInput.value;

        timeSelect.innerHTML = '';
        timeSelect.disabled = true;

        if (!selectedDate) {
            timeSelect.innerHTML = '<option value="">-- Select a date first --</option>';
            return;
        }

        timeSelect.innerHTML = '<option value="">Loading available times...</option>';

        try {
            const url = new URL(@json(route('book.available-times')), window.location.origin);
            url.searchParams.set('date', selectedDate);

            const response = await fetch(url, {
                headers: {
                    'Accept': 'application/json'
                }
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Unable to load available times.');
            }

            const availableTimes = Array.isArray(data.times) ? data.times : [];

            timeSelect.innerHTML = '';

            if (availableTimes.length === 0) {
                const option = document.createElement('option');
                option.value = '';
                option.textContent = data.message || 'No available appointments';
                timeSelect.appendChild(option);
                return;
            }

            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = '-- Select Appointment Time --';
            placeholder.disabled = true;
            placeholder.selected = true;
            timeSelect.appendChild(placeholder);

            availableTimes.forEach(function (time) {
                const [hour, minute] = time.split(':');
                const formattedTime = new Date(
                    2000, 0, 1, Number(hour), Number(minute)
                ).toLocaleTimeString('en-US', {
                    hour: 'numeric',
                    minute: '2-digit',
                    hour12: true
                });

                const option = document.createElement('option');
                option.value = time;
                option.textContent = formattedTime;

                if (oldTime && oldTime === time) {
                    option.selected = true;
                }

                timeSelect.appendChild(option);
            });

            timeSelect.disabled = false;

        } catch (error) {
            timeSelect.innerHTML = '<option value="">Unable to load available times. Please try again.</option>';
            console.error('Appointment availability error:', error);
        }
    }

    dateInput.addEventListener('change', loadAvailableTimes);

    // Reload the options when returning to the form after validation errors.
    if (dateInput.value) {
        loadAvailableTimes();
    }
});
</script>
</body>
</html>
