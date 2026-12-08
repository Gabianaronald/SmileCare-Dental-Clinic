<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Dashboard | SmileCare</title>

    <link rel="stylesheet" href="{{ asset('css/patient.css') }}">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        .patient-cancel-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 9px 13px;
            border: 1px solid #dc3545;
            border-radius: 7px;
            background: #fff;
            color: #dc3545;
            font: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background .2s ease, color .2s ease;
            white-space: nowrap;
        }

        .patient-cancel-btn:hover {
            background: #dc3545;
            color: #fff;
        }

        .patient-cancel-btn:focus-visible {
            outline: 3px solid rgba(220, 53, 69, .25);
            outline-offset: 2px;
        }
    </style>
</head>

<body class="patient-page">

    <!-- HEADER -->
    <header class="patient-header">

        <a href="{{ route('home') }}" class="patient-logo">
            <img src="{{ asset('images/logo.png') }}" alt="SmileCare Logo">
            <span>SmileCare</span>
        </a>

        <nav class="patient-nav">
            <a href="{{ route('home') }}">Home</a>
            <a href="{{ route('services') }}">Services</a>
            <a href="{{ route('book') }}" class="patient-book-btn">
                <i class="fa-solid fa-calendar-plus"></i>
                Book Appointment
            </a>
        </nav>

        <form action="{{ route('logout') }}" method="POST">
            @csrf

            <button type="submit" class="patient-logout-btn">
                <i class="fa-solid fa-right-from-bracket"></i>
                Logout
            </button>
        </form>

    </header>


    <main class="patient-container">

        <!-- WELCOME -->
        <section class="patient-welcome">

            <div>
                <span class="patient-eyebrow">PATIENT PORTAL</span>

                <h1>
                    Welcome back,
                    {{ session('user_name', 'Patient') }}!
                </h1>

                <p>
                    Manage your dental appointments and keep track
                    of your SmileCare visits.
                </p>
            </div>

            <div class="patient-welcome-icon">
                <i class="fa-solid fa-tooth"></i>
            </div>

        </section>


        <!-- NOTIFICATIONS -->
        @if(session('success'))
            <div class="patient-alert patient-alert-success" role="status">
                <i class="fa-solid fa-circle-check"></i>
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="patient-alert patient-alert-error" role="alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                {{ session('error') }}
            </div>
        @endif


        <!-- STATISTICS -->
        <section class="patient-stat-grid">

            <div class="patient-stat-card">
                <div class="patient-stat-icon icon-total">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>

                <div>
                    <p>Total Appointments</p>
                    <h2>{{ count($appointments) }}</h2>
                </div>
            </div>


            <div class="patient-stat-card">
                <div class="patient-stat-icon icon-pending">
                    <i class="fa-solid fa-clock"></i>
                </div>

                <div>
                    <p>Pending</p>
                    <h2>{{ $pending }}</h2>
                </div>
            </div>


            <div class="patient-stat-card">
                <div class="patient-stat-icon icon-approved">
                    <i class="fa-solid fa-circle-check"></i>
                </div>

                <div>
                    <p>Approved</p>
                    <h2>{{ $approved }}</h2>
                </div>
            </div>


            <div class="patient-stat-card">
                <div class="patient-stat-icon icon-completed">
                    <i class="fa-solid fa-clipboard-check"></i>
                </div>

                <div>
                    <p>Completed</p>
                    <h2>{{ $completed }}</h2>
                </div>
            </div>

        </section>


        <!-- UPCOMING APPOINTMENTS -->
        <section class="patient-section">

            <div class="patient-section-heading">

                <div>
                    <span class="patient-section-label">YOUR SCHEDULE</span>
                    <h2>Upcoming Appointments</h2>

                    <p>
                        Your pending and approved future appointments.
                    </p>
                </div>

                <a href="{{ route('book') }}" class="patient-small-btn">
                    <i class="fa-solid fa-plus"></i>
                    New Appointment
                </a>

            </div>


            <div class="patient-table-wrapper">

                <table class="patient-table">

                    <thead>
                        <tr>
                            <th>Service</th>
                            <th>Appointment Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($upcomingAppointments as $appointment)

                            @php
                                $status = strtolower(
                                    trim((string) ($appointment['status'] ?? 'pending'))
                                );
                            @endphp

                            <tr>

                                <td>
                                    <strong>
                                        {{ $appointment['service'] ?? 'N/A' }}
                                    </strong>
                                </td>

                                <td>{{ $appointment['date'] ?? 'N/A' }}</td>

                                <td>{{ $appointment['time'] ?? 'N/A' }}</td>

                                <td>
                                    <span class="patient-status status-{{ $status }}">
                                        {{ ucfirst($status) }}
                                    </span>
                                </td>

                                <td>
                                    @if(in_array($status, ['pending', 'approved'], true))
                                        <form
                                            action="{{ route('patient.appointments.cancel', $appointment['id']) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to cancel this appointment?');"
                                        >
                                            @csrf

                                            <button type="submit" class="patient-cancel-btn">
                                                <i class="fa-solid fa-calendar-xmark"></i>
                                                Cancel
                                            </button>
                                        </form>
                                    @else
                                        <span>—</span>
                                    @endif
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="5">

                                    <div class="patient-empty">

                                        <i class="fa-regular fa-calendar"></i>

                                        <h3>No Upcoming Appointments</h3>

                                        <p>
                                            You don't have any pending or approved
                                            future appointments.
                                        </p>

                                        <a href="{{ route('book') }}">
                                            Book Your First Appointment
                                        </a>

                                    </div>

                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </section>


        <!-- APPOINTMENT HISTORY -->
        <section class="patient-section">

            <div class="patient-section-heading">

                <div>
                    <span class="patient-section-label">PAST RECORDS</span>

                    <h2>Appointment History</h2>

                    <p>
                        Review your previous and processed appointments.
                    </p>
                </div>

            </div>


            <div class="patient-table-wrapper">

                <table class="patient-table">

                    <thead>
                        <tr>
                            <th>Service</th>
                            <th>Appointment Date</th>
                            <th>Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($historyAppointments as $appointment)

                            @php
                                $status = strtolower(
                                    trim((string) ($appointment['status'] ?? 'pending'))
                                );
                            @endphp

                            <tr>

                                <td>
                                    <strong>
                                        {{ $appointment['service'] ?? 'N/A' }}
                                    </strong>
                                </td>

                                <td>{{ $appointment['date'] ?? 'N/A' }}</td>

                                <td>{{ $appointment['time'] ?? 'N/A' }}</td>

                                <td>
                                    <span class="patient-status status-{{ $status }}">
                                        {{ ucfirst($status) }}
                                    </span>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="4">
                                    <div class="patient-empty">
                                        <i class="fa-solid fa-clock-rotate-left"></i>

                                        <h3>No Appointment History</h3>

                                        <p>
                                            Your processed appointments will
                                            appear here.
                                        </p>
                                    </div>
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </section>


        <!-- BOTTOM MESSAGE -->
        <section class="patient-footer-message">

            <i class="fa-solid fa-heart"></i>

            <div>
                <h3>Thank you for choosing SmileCare!</h3>

                <p>
                    Your smile and dental health matter to us.
                    We look forward to seeing you.
                </p>
            </div>

        </section>

    </main>


    <!-- FOOTER -->
    <footer class="patient-footer">

        <p>
            &copy; {{ date('Y') }} SmileCare Dental Clinic.
            All rights reserved.
        </p>

    </footer>

</body>
</html>
