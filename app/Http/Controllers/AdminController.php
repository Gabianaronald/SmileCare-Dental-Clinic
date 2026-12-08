<?php

namespace App\Http\Controllers;

use App\Services\JsonStorageService;
use Illuminate\Support\Facades\Log;

class AdminController extends Controller
{
    private JsonStorageService $jsonStorage;

    public function __construct(JsonStorageService $jsonStorage)
    {
        $this->jsonStorage = $jsonStorage;
    }

    // Check whether the current user is an admin.
    private function authorizeAdmin(): void
    {
        if (
            !session()->has('user_id') ||
            session('user_role') !== 'admin'
        ) {
            abort(403, 'Unauthorized Access');
        }
    }

    // Read appointments using JsonStorageService.
    private function getAppointments(): array
    {
        return $this->jsonStorage->readArray('appointments.json');
    }

    // Display admin dashboard.
    public function index()
    {
        $this->authorizeAdmin();

        try {
            $appointments = $this->getAppointments();

        } catch (\Throwable $e) {
            Log::error('Unable to load admin appointments.', [
                'exception' => $e,
            ]);

            abort(
                500,
                'Unable to load appointment records. Please check your JSON storage.'
            );
        }

        // Initialize dashboard statistics.
        $totalBookings = count($appointments);

        $statuses = [
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
            'completed' => 0,
            'cancelled' => 0,
        ];

        // Count appointment statuses.
        foreach ($appointments as $appointment) {
            if (!is_array($appointment)) {
                continue;
            }

            $status = strtolower(
                trim((string) ($appointment['status'] ?? ''))
            );

            if (array_key_exists($status, $statuses)) {
                $statuses[$status]++;
            }
        }

        // Assign statistics for the dashboard.
        $pending = $statuses['pending'];
        $approved = $statuses['approved'];
        $rejected = $statuses['rejected'];
        $completed = $statuses['completed'];
        $cancelled = $statuses['cancelled'];

        return view('admin.dashboard', compact(
            'appointments',
            'totalBookings',
            'pending',
            'approved',
            'rejected',
            'completed',
            'cancelled'
        ));
    }

    /**
     * Update appointment status using JsonStorageService.
     */
    private function changeAppointmentStatus(
        string $id,
        string $newStatus
    ): string {
        return $this->jsonStorage->updateArray(
            'appointments.json',
            function (array &$appointments) use (
                $id,
                $newStatus
            ): string {
                // Find appointment by ID.
                $foundIndex = null;

                foreach ($appointments as $index => $appointment) {
                    if (!is_array($appointment)) {
                        continue;
                    }

                    if (
                        (string) ($appointment['id'] ?? '') === $id
                    ) {
                        $foundIndex = $index;
                        break;
                    }
                }

                if ($foundIndex === null) {
                    return 'not_found';
                }

                // Only pending appointments can be processed.
                $currentStatus = strtolower(
                    trim((string) (
                        $appointments[$foundIndex]['status'] ?? ''
                    ))
                );

                if ($currentStatus !== 'pending') {
                    return 'already_processed';
                }

                // Apply new status.
                $appointments[$foundIndex]['status'] = $newStatus;

                return 'updated';
            }
        );
    }

    // Approve or reject an appointment.
    public function updateStatus($id, $status)
    {
        $this->authorizeAdmin();

        // Only these statuses are allowed.
        if (!in_array($status, ['Approved', 'Rejected'], true)) {
            abort(400, 'Invalid appointment status.');
        }

        try {
            $result = $this->changeAppointmentStatus(
                (string) $id,
                $status
            );

            if ($result === 'not_found') {
                return back()->with(
                    'error',
                    'Appointment not found.'
                );
            }

            if ($result === 'already_processed') {
                return back()->with(
                    'error',
                    'This appointment has already been processed.'
                );
            }

            return back()->with(
                'success',
                'Appointment successfully ' .
                strtolower($status) . '!'
            );

        } catch (\Throwable $e) {
            Log::error('Unable to update appointment status.', [
                'appointment_id' => $id,
                'status' => $status,
                'exception' => $e,
            ]);

            return back()->with(
                'error',
                'Unable to update appointment. Please try again.'
            );
        }
    }

    /**
     * Download JSON records from the server.
     */
    public function exportData(string $filename)
    {
        $this->authorizeAdmin();

        // Only these two files can be exported.
        $allowedFiles = ['users', 'appointments'];

        if (!in_array($filename, $allowedFiles, true)) {
            abort(404);
        }

        try {
            $data = $this->jsonStorage->readArray(
                $filename . '.json'
            );

            return response()->streamDownload(
                function () use ($data) {
                    echo json_encode(
                        $data,
                        JSON_PRETTY_PRINT |
                        JSON_UNESCAPED_SLASHES |
                        JSON_THROW_ON_ERROR
                    );
                },
                $filename . '.json',
                ['Content-Type' => 'application/json']
            );

        } catch (\Throwable $e) {
            Log::error('JSON export failed.', [
                'filename' => $filename,
                'exception' => $e,
            ]);

            abort(500, 'Unable to export JSON data.');
        }
    }
}
