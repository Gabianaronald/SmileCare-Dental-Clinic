<?php

namespace App\Http\Controllers;

use App\Services\JsonStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PatientController extends Controller
{
    private JsonStorageService $jsonStorage;

    public function __construct(JsonStorageService $jsonStorage)
    {
        $this->jsonStorage = $jsonStorage;
    }

    /** Read appointments using JsonStorageService. */
    private function getAppointments(): array
    {
        return $this->jsonStorage->readArray('appointments.json');
    }

    /** Display patient dashboard. */
    public function index(Request $request)
    {
        // Check login.
        if (!$request->session()->has('user_id')) {
            return redirect()->guest(route('login'));
        }

        // Admin should use the admin dashboard.
        if ($request->session()->get('user_role') === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        // Only patients can access this dashboard.
        if ($request->session()->get('user_role') !== 'patient') {
            abort(403, 'Unauthorized Access.');
        }

        try {
            $userId = (string) $request->session()->get('user_id');

            $allAppointments = $this->getAppointments();

            // Get appointments belonging only to this patient.
            $appointments = array_values(array_filter(
                $allAppointments,
                function ($appointment) use ($userId) {
                    return is_array($appointment) &&
                        (string) ($appointment['user_id'] ?? '') === $userId;
                }
            ));

            // Count appointment statuses.
            $pending = 0;
            $approved = 0;
            $rejected = 0;
            $completed = 0;
            $cancelled = 0;

            foreach ($appointments as $appointment) {
                $status = strtolower(
                    trim((string) ($appointment['status'] ?? 'pending'))
                );

                switch ($status) {
                    case 'pending':
                        $pending++;
                        break;

                    case 'approved':
                        $approved++;
                        break;

                    case 'rejected':
                        $rejected++;
                        break;

                    case 'completed':
                        $completed++;
                        break;

                    case 'cancelled':
                        $cancelled++;
                        break;
                }
            }

            // Identify upcoming appointments.
            $now = now()->format('Y-m-d H:i');

            $upcomingAppointments = array_values(array_filter(
                $appointments,
                function ($appointment) use ($now) {
                    $status = strtolower(
                        (string) ($appointment['status'] ?? 'pending')
                    );

                    $appointmentDate = ($appointment['date'] ?? '') .
                        ' ' . ($appointment['time'] ?? '');

                    return in_array(
                        $status,
                        ['pending', 'approved'],
                        true
                    ) && $appointmentDate >= $now;
                }
            ));

            // Sort upcoming appointments from nearest to farthest.
            usort(
                $upcomingAppointments,
                fn ($a, $b) => strcmp(
                    ($a['date'] ?? '') . ' ' . ($a['time'] ?? ''),
                    ($b['date'] ?? '') . ' ' . ($b['time'] ?? '')
                )
            );

            // Everything not upcoming appears in appointment history.
            $upcomingIds = array_map(
                fn ($item) => (string) ($item['id'] ?? ''),
                $upcomingAppointments
            );

            $historyAppointments = array_values(array_filter(
                $appointments,
                function ($appointment) use ($upcomingIds) {
                    return !in_array(
                        (string) ($appointment['id'] ?? ''),
                        $upcomingIds,
                        true
                    );
                }
            ));

            // Sort history from newest to oldest.
            usort(
                $historyAppointments,
                fn ($a, $b) => strcmp(
                    ($b['date'] ?? '') . ' ' . ($b['time'] ?? ''),
                    ($a['date'] ?? '') . ' ' . ($a['time'] ?? '')
                )
            );

            return view('patient.dashboard', compact(
                'appointments',
                'upcomingAppointments',
                'historyAppointments',
                'pending',
                'approved',
                'rejected',
                'completed',
                'cancelled'
            ));

        } catch (\Throwable $e) {
            Log::error('Unable to load patient dashboard.', [
                'user_id' => $request->session()->get('user_id'),
                'exception' => $e,
            ]);

            abort(
                500,
                'Unable to load your appointments. Please try again.'
            );
        }
    }
}
