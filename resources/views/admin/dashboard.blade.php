
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SmileCare | Admin Dashboard</title>

    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="admin-page">

    <!-- HEADER -->
    <header class="header">

        <div class="admin-brand">
            <div>
                <h2>
                    <i class="fa-solid fa-tooth"></i>
                    SmileCare
                </h2>

                <p>Administration Dashboard</p>
            </div>
        </div>

        <div class="admin-header-actions">

            <div class="admin-welcome">
                <span>Welcome back,</span>
                <strong>{{ session('user_name', 'Admin') }}</strong>
            </div>

            <form class="logout" action="{{ route('logout') }}" method="POST">
                @csrf

                <button type="submit">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Logout
                </button>
            </form>

        </div>

    </header>


    <main class="container">

        <!-- PAGE HEADING -->
        <section class="dashboard-heading">

            <div>
                <span class="dashboard-label">ADMINISTRATION</span>

                <h1>Dashboard Overview</h1>

                <p>
                    Monitor dental appointments and manage patient booking requests.
                </p>
            </div>

            <div class="dashboard-date">
                <i class="fa-regular fa-calendar"></i>
                {{ now()->format('F d, Y') }}
            </div>

        </section>


        <!-- SUCCESS MESSAGE -->
        @if(session('success'))
            <div class="alert-success" role="status">
                <i class="fa-solid fa-circle-check"></i>
                {{ session('success') }}
            </div>
        @endif


        <!-- ERROR MESSAGE -->
        @if(session('error'))
            <div class="alert-error" role="alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                {{ session('error') }}
            </div>
        @endif


        <!-- DASHBOARD STATISTICS -->
        <section class="dashboard-stats">

            <div class="stats">

                <div class="stat-card stat-total">
                    <div class="stat-icon">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>

                    <h3>Total Bookings</h3>
                    <h2>{{ $totalBookings }}</h2>
                </div>


                <div class="stat-card stat-pending">
                    <div class="stat-icon">
                        <i class="fa-solid fa-clock"></i>
                    </div>

                    <h3>Pending</h3>
                    <h2>{{ $pending }}</h2>
                </div>


                <div class="stat-card stat-approved">
                    <div class="stat-icon">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>

                    <h3>Approved</h3>
                    <h2>{{ $approved }}</h2>
                </div>


                <div class="stat-card stat-rejected">
                    <div class="stat-icon">
                        <i class="fa-solid fa-circle-xmark"></i>
                    </div>

                    <h3>Rejected</h3>
                    <h2>{{ $rejected }}</h2>
                </div>


                <div class="stat-card stat-completed">
                    <div class="stat-icon">
                        <i class="fa-solid fa-clipboard-check"></i>
                    </div>

                    <h3>Completed</h3>
                    <h2>{{ $completed }}</h2>
                </div>


                <div class="stat-card stat-cancelled">
                    <div class="stat-icon">
                        <i class="fa-solid fa-ban"></i>
                    </div>

                    <h3>Cancelled</h3>
                    <h2>{{ $cancelled }}</h2>
                </div>

            </div>

        </section>


        <!-- JSON DATA EXPORT -->
        <section class="appointment-section" style="margin-bottom: 30px;">

            <div class="appointment-heading">

                <div>
                    <span class="dashboard-label">DATA BACKUP</span>

                    <h2>Download JSON Records</h2>

                    <p>
                        Download your website records and save a backup
                        on your computer.
                    </p>
                </div>

            </div>


            <div style="display: flex; gap: 15px; flex-wrap: wrap; margin-top: 20px;">

                <!-- DOWNLOAD USERS -->
                <a
                    href="{{ route('admin.export', ['filename' => 'users']) }}"
                    style="display: inline-block; padding: 12px 20px; background: #2563eb; color: white; text-decoration: none; border-radius: 8px; font-weight: 600;"
                >
                    <i class="fa-solid fa-users"></i>
                    Download Users JSON
                </a>


                <!-- DOWNLOAD APPOINTMENTS -->
                <a
                    href="{{ route('admin.export', ['filename' => 'appointments']) }}"
                    style="display: inline-block; padding: 12px 20px; background: #0f766e; color: white; text-decoration: none; border-radius: 8px; font-weight: 600;"
                >
                    <i class="fa-solid fa-calendar-check"></i>
                    Download Appointments JSON
                </a>

            </div>


            <p style="margin-top: 15px; font-size: 13px; color: #777;">
                <i class="fa-solid fa-shield-halved"></i>
                Keep downloaded backups private. Users JSON contains
                password hashes and personal information.
            </p>

        </section>


        <!-- APPOINTMENT MANAGEMENT -->
        <section class="appointment-section">

            <div class="appointment-heading">

                <div>
                    <span class="dashboard-label">PATIENT RECORDS</span>
                    <h2>Appointment Management</h2>

                    <p>
                        Review, search, and manage patient appointments.
                    </p>
                </div>

            </div>


            <!-- SEARCH AND FILTER -->
            <div class="table-controls">

                <div class="search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>

                    <input
                        type="search"
                        id="searchInput"
                        placeholder="Search name, email, phone, or service..."
                        aria-label="Search appointments"
                    >
                </div>


                <div class="filter-box">

                    <select id="statusFilter" aria-label="Filter by appointment status">

                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>

                    </select>

                </div>

            </div>


            <div class="table-summary">
                <span id="searchResults">
                    Showing {{ count($appointments) }} appointments
                </span>
            </div>


            <!-- APPOINTMENT TABLE -->
            <div class="table-wrapper">

                <table id="appointmentTable">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Patient Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Service</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>


                    <tbody id="appointmentBody">

                        @forelse($appointments as $appointment)

                            @php
                                $statusKey = strtolower(
                                    trim((string) ($appointment['status'] ?? 'Pending'))
                                );

                                $statusLabel = ucfirst($statusKey);

                                $appointmentId = $appointment['id'] ?? null;

                                $searchText = strtolower(implode(' ', [
                                    $appointment['name'] ?? '',
                                    $appointment['email'] ?? '',
                                    $appointment['phone'] ?? '',
                                    $appointment['service'] ?? '',
                                ]));
                            @endphp


                            <tr
                                class="appointment-row"
                                data-status="{{ $statusKey }}"
                                data-search="{{ $searchText }}"
                            >

                                <td>
                                    #{{ $appointmentId ?? 'N/A' }}
                                </td>


                                <td>
                                    <strong>
                                        {{ $appointment['name'] ?? 'N/A' }}
                                    </strong>
                                </td>


                                <td>
                                    {{ $appointment['email'] ?? 'N/A' }}
                                </td>


                                <td>
                                    {{ $appointment['phone'] ?? 'N/A' }}
                                </td>


                                <td>
                                    {{ $appointment['service'] ?? 'N/A' }}
                                </td>


                                <td>
                                    {{ $appointment['date'] ?? 'N/A' }}
                                </td>


                                <td>
                                    {{ $appointment['time'] ?? 'N/A' }}
                                </td>


                                <!-- STATUS BADGE -->
                                <td>

                                    <span class="status-badge status-{{ $statusKey }}">
                                        {{ $statusLabel }}
                                    </span>

                                </td>


                                <!-- ACTION BUTTONS -->
                                <td>

                                    @if($statusKey === 'pending' && $appointmentId !== null)

                                        <div class="action-buttons">

                                            <!-- APPROVE -->
                                            <form
                                                action="{{ route('admin.appointments.update', [
                                                    'id' => $appointmentId,
                                                    'status' => 'Approved'
                                                ]) }}"
                                                method="POST"
                                            >
                                                @csrf

                                                <button
                                                    type="submit"
                                                    class="approve-btn"
                                                    onclick="return confirm('Are you sure you want to approve this appointment?')"
                                                >
                                                    <i class="fa-solid fa-check"></i>
                                                    Approve
                                                </button>

                                            </form>


                                            <!-- REJECT -->
                                            <form
                                                action="{{ route('admin.appointments.update', [
                                                    'id' => $appointmentId,
                                                    'status' => 'Rejected'
                                                ]) }}"
                                                method="POST"
                                            >
                                                @csrf

                                                <button
                                                    type="submit"
                                                    class="reject-btn"
                                                    onclick="return confirm('Are you sure you want to reject this appointment?')"
                                                >
                                                    <i class="fa-solid fa-xmark"></i>
                                                    Reject
                                                </button>

                                            </form>

                                        </div>

                                    @elseif($statusKey === 'pending')

                                        <span>Missing appointment ID</span>

                                    @else

                                        <span class="no-action">
                                            Already Processed
                                        </span>

                                    @endif

                                </td>

                            </tr>


                        @empty

                            <tr class="empty-row">
                                <td colspan="9">

                                    <div class="empty-state">

                                        <i class="fa-regular fa-calendar-xmark"></i>

                                        <h3>No Appointments Yet</h3>

                                        <p>
                                            Patient appointment requests will appear here.
                                        </p>

                                    </div>

                                </td>
                            </tr>

                        @endforelse


                        <!-- NO SEARCH RESULTS -->
                        <tr id="noResultsRow" hidden>

                            <td colspan="9">

                                <div class="empty-state">

                                    <i class="fa-solid fa-magnifying-glass"></i>

                                    <h3>No Matching Appointments</h3>

                                    <p>
                                        Try another search term or status filter.
                                    </p>

                                </div>

                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>

        </section>

    </main>


    <!-- SEARCH AND FILTER SCRIPT -->
    <script>

        const searchInput = document.getElementById('searchInput');
        const statusFilter = document.getElementById('statusFilter');

        const appointmentRows = document.querySelectorAll(
            '.appointment-row'
        );

        const noResultsRow = document.getElementById('noResultsRow');
        const searchResults = document.getElementById('searchResults');

        function filterAppointments() {

            const searchValue = searchInput.value
                .trim()
                .toLowerCase();

            const selectedStatus = statusFilter.value.toLowerCase();

            let visibleCount = 0;

            appointmentRows.forEach(row => {

                const searchText = row.dataset.search || '';
                const status = row.dataset.status || '';

                const matchesSearch =
                    searchText.includes(searchValue);

                const matchesStatus =
                    !selectedStatus || status === selectedStatus;

                const isVisible = matchesSearch && matchesStatus;

                row.hidden = !isVisible;

                if (isVisible) {
                    visibleCount++;
                }

            });


            // Display message when there are no matching results
            noResultsRow.hidden =
                appointmentRows.length === 0 || visibleCount > 0;


            // Update result count
            searchResults.textContent =
                `Showing ${visibleCount} of ${appointmentRows.length} appointments`;

        }


        searchInput.addEventListener(
            'input',
            filterAppointments
        );

        statusFilter.addEventListener(
            'change',
            filterAppointments
        );

    </script>

</body>
</html>
