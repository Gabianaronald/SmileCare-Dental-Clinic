<?php

namespace App\Http\Controllers;

use App\Services\JsonStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    private const APPOINTMENT_DURATION_MINUTES = 60;

    private JsonStorageService $jsonStorage;

    public function __construct(JsonStorageService $jsonStorage)
    {
        $this->jsonStorage = $jsonStorage;
    }

    /**
     * Find a patient account using the authenticated session ID.
     */
    private function findUserById($id): ?array
    {
        $users = $this->jsonStorage->readArray('users.json');

        foreach ($users as $user) {
            if (
                is_array($user) &&
                isset($user['id']) &&
                (string) $user['id'] === (string) $id
            ) {
                return $user;
            }
        }

        return null;
    }

    /**
     * Get available appointment times for the selected date.
     */
    public function availableTimes(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
        ]);

        $selectedDate = $validated['date'];

        // The clinic is closed every Sunday.
        $day = Carbon::createFromFormat('Y-m-d', $selectedDate);

        if ($day->dayOfWeekIso === 7) {
            return response()->json([
                'times' => [],
                'message' => 'The clinic is closed on Sundays.',
            ]);
        }

        try {
            $appointments = $this->jsonStorage->readArray(
                'appointments.json'
            );

            // Generate appointment start times: 8 AM to 4 PM.
            $availableTimes = [];

            for ($hour = 8; $hour <= 16; $hour++) {
                $time = sprintf('%02d:00', $hour);

                $newStart = Carbon::createFromFormat(
                    'Y-m-d H:i',
                    $selectedDate . ' ' . $time
                );

                // Do not show past appointment times today.
                if ($newStart->lessThanOrEqualTo(now())) {
                    continue;
                }

                $newEnd = $newStart->copy()->addMinutes(
                    self::APPOINTMENT_DURATION_MINUTES
                );

                $isAvailable = true;

                foreach ($appointments as $existing) {
                    if (!is_array($existing)) {
                        continue;
                    }

                    $status = Str::lower(
                        (string) ($existing['status'] ?? 'pending')
                    );

                    // Only pending and approved appointments reserve a slot.
                    if (!in_array($status, ['pending', 'approved'], true)) {
                        continue;
                    }

                    if (($existing['date'] ?? '') !== $selectedDate) {
                        continue;
                    }

                    try {
                        $existingStart = Carbon::createFromFormat(
                            'Y-m-d H:i',
                            $existing['date'] . ' ' . $existing['time']
                        );

                        $existingDuration = max(
                            1,
                            (int) (
                                $existing['duration_minutes']
                                ?? self::APPOINTMENT_DURATION_MINUTES
                            )
                        );

                        $existingEnd = $existingStart
                            ->copy()
                            ->addMinutes($existingDuration);

                    } catch (\Throwable $e) {
                        continue;
                    }

                    // Check whether the appointments overlap.
                    if (
                        $newStart->lt($existingEnd) &&
                        $newEnd->gt($existingStart)
                    ) {
                        $isAvailable = false;
                        break;
                    }
                }

                if ($isAvailable) {
                    $availableTimes[] = $time;
                }
            }

            return response()->json([
                'times' => $availableTimes,
                'message' => empty($availableTimes)
                    ? 'No available appointment times for this date.'
                    : null,
            ]);

        } catch (\Throwable $e) {
            Log::error('Unable to check appointment availability.', [
                'date' => $selectedDate,
                'exception' => $e,
            ]);

            return response()->json([
                'times' => [],
                'message' => 'Unable to check availability. Please try again.',
            ], 500);
        }
    }

    /**
     * Display the appointment booking page.
     */
    public function create(Request $request)
    {
        $userId = $request->session()->get('user_id');

        if (!$userId) {
            return redirect()->guest(route('login'));
        }

        try {
            $this->jsonStorage->readArray('appointments.json');

            $patient = $this->findUserById($userId);

            if (!$patient) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()
                    ->route('login')
                    ->with('error', 'Please log in again.');
            }

            $availableTimes = [];

            for ($hour = 8; $hour <= 16; $hour++) {
                $availableTimes[] = sprintf('%02d:00', $hour);
            }

            return view('book', [
                'selectedService' => $request->query('service', ''),
                'patient' => $patient,
                'availableTimes' => $availableTimes,
            ]);

        } catch (\Throwable $e) {
            Log::error('Unable to open appointment page.', [
                'user_id' => $userId,
                'exception' => $e,
            ]);

            return redirect()
                ->route('services')
                ->with('error', 'Unable to open the booking page.');
        }
    }

    /**
     * Store a new appointment after validating and checking the one-hour slot.
     */
    public function store(Request $request)
    {
        $userId = $request->session()->get('user_id');

        if (!$userId) {
            return redirect()->guest(route('login'));
        }

        $validated = $request->validate([
            'phone' => 'required|string|max:30',

            'service' => [
                'required',
                'string',
                Rule::in([
                    'Dental Cleaning',
                    'Tooth Extraction',
                    'Dental Braces',
                    'Tooth Filling',
                    'Dentures',
                    'Fluoride Treatment',
                    'Dental Implant',
                    'Root Canal',
                    'Wisdom Tooth Removal',
                ]),
            ],

            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'time' => 'required|date_format:H:i',
        ]);

        // Check if the selected date is Monday to Saturday.
        $selectedDate = Carbon::createFromFormat(
            'Y-m-d',
            $validated['date']
        );

        if ($selectedDate->dayOfWeekIso === 7) {
            return back()
                ->withErrors([
                    'date' => 'The clinic is closed on Sundays. Please choose another date.',
                ])
                ->withInput();
        }

        // Allow appointments only from 8:00 AM to 4:00 PM.
        $availableTimes = [];

        for ($hour = 8; $hour <= 16; $hour++) {
            $availableTimes[] = sprintf('%02d:00', $hour);
        }

        if (!in_array($validated['time'], $availableTimes, true)) {
            return back()
                ->withErrors([
                    'time' => 'Please select an available appointment time between 8:00 AM and 4:00 PM.',
                ])
                ->withInput();
        }

        try {
            $patient = $this->findUserById($userId);

            if (
                !$patient ||
                empty($patient['name']) ||
                empty($patient['email'])
            ) {
                return redirect()
                    ->route('login')
                    ->with('error', 'Patient account not found. Please log in again.');
            }

            $newStart = Carbon::createFromFormat(
                'Y-m-d H:i',
                $validated['date'] . ' ' . $validated['time']
            );

            $newEnd = $newStart->copy()->addMinutes(
                self::APPOINTMENT_DURATION_MINUTES
            );

            if ($newStart->lessThanOrEqualTo(now())) {
                return back()
                    ->withErrors([
                        'time' => 'Please choose a future appointment time.',
                    ])
                    ->withInput();
            }

            // Use JsonStorageService for a safe appointment update.
            $result = $this->jsonStorage->updateArray(
                'appointments.json',
                function (array &$appointments) use (
                    $validated,
                    $patient,
                    $userId,
                    $newStart,
                    $newEnd
                ) {
                    // Only Pending and Approved appointments reserve clinic time.
                    foreach ($appointments as $existing) {
                        if (!is_array($existing)) {
                            continue;
                        }

                        $status = Str::lower(
                            (string) ($existing['status'] ?? 'pending')
                        );

                        if (!in_array($status, ['pending', 'approved'], true)) {
                            continue;
                        }

                        if (($existing['date'] ?? '') !== $validated['date']) {
                            continue;
                        }

                        try {
                            $existingStart = Carbon::createFromFormat(
                                'Y-m-d H:i',
                                ($existing['date'] ?? '') . ' ' .
                                ($existing['time'] ?? '')
                            );
                        } catch (\Throwable $e) {
                            Log::warning(
                                'Skipping appointment with invalid date/time during availability check.',
                                [
                                    'appointment_id' => $existing['id'] ?? null,
                                ]
                            );

                            continue;
                        }

                        $existingDuration = max(
                            1,
                            (int) (
                                $existing['duration_minutes']
                                ?? self::APPOINTMENT_DURATION_MINUTES
                            )
                        );

                        $existingEnd = $existingStart
                            ->copy()
                            ->addMinutes($existingDuration);

                        // Back-to-back appointments are allowed.
                        if (
                            $newStart->lt($existingEnd) &&
                            $newEnd->gt($existingStart)
                        ) {
                            return [
                                'success' => false,
                                'reason' => 'overlap',
                            ];
                        }
                    }

                    // Generate the next numeric ID.
                    $ids = [];

                    foreach ($appointments as $appointment) {
                        if (
                            is_array($appointment) &&
                            isset($appointment['id'])
                        ) {
                            $ids[] = (int) $appointment['id'];
                        }
                    }

                    $nextId = empty($ids) ? 1 : max($ids) + 1;

                    // Generate a unique booking reference.
                    do {
                        $reference = 'SC-' .
                            now()->format('Ymd') .
                            '-' .
                            Str::upper(Str::random(5));

                        $referenceExists = false;

                        foreach ($appointments as $appointment) {
                            if (
                                is_array($appointment) &&
                                isset($appointment['reference']) &&
                                $appointment['reference'] === $reference
                            ) {
                                $referenceExists = true;
                                break;
                            }
                        }

                    } while ($referenceExists);

                    $appointments[] = [
                        'id' => $nextId,
                        'reference' => $reference,
                        'user_id' => $userId,
                        'name' => $patient['name'],
                        'email' => $patient['email'],
                        'phone' => trim($validated['phone']),
                        'service' => trim($validated['service']),
                        'date' => $validated['date'],
                        'time' => $validated['time'],
                        'duration_minutes' => self::APPOINTMENT_DURATION_MINUTES,
                        'status' => 'Pending',
                        'created_at' => now()->toDateTimeString(),
                    ];

                    return [
                        'success' => true,
                        'reference' => $reference,
                    ];
                }
            );

            if (!$result['success']) {
                return back()
                    ->withErrors([
                        'time' => 'This time overlaps with another active appointment. Please choose a different time.',
                    ])
                    ->withInput();
            }

            return redirect()
                ->route('patient.dashboard')
                ->with(
                    'success',
                    'Your appointment has been submitted! Reference: ' .
                    $result['reference']
                );

        } catch (\Throwable $e) {
            Log::error('Failed to save appointment.', [
                'user_id' => $userId,
                'exception' => $e,
            ]);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Unable to save your appointment. Please try again.'
                );
        }
    }

    /**
     * Cancel a future appointment belonging to the logged-in patient.
     */
    public function cancel(Request $request, $id)
    {
        $userId = $request->session()->get('user_id');

        if (!$userId) {
            return redirect()->guest(route('login'));
        }

        if ($request->session()->get('user_role') !== 'patient') {
            abort(403, 'Only patients can cancel their appointments.');
        }

        try {
            $result = $this->jsonStorage->updateArray(
                'appointments.json',
                function (array &$appointments) use ($id, $userId) {
                    foreach ($appointments as &$appointment) {
                        if (
                            !is_array($appointment) ||
                            (string) ($appointment['id'] ?? '') !== (string) $id
                        ) {
                            continue;
                        }

                        // A patient may only change their own appointment.
                        if (
                            (string) ($appointment['user_id'] ?? '') !==
                            (string) $userId
                        ) {
                            return [
                                'success' => false,
                                'reason' => 'not_owned',
                            ];
                        }

                        $status = Str::lower(
                            trim((string) ($appointment['status'] ?? 'pending'))
                        );

                        if (!in_array($status, ['pending', 'approved'], true)) {
                            return [
                                'success' => false,
                                'reason' => 'not_cancellable',
                            ];
                        }

                        try {
                            $start = Carbon::createFromFormat(
                                'Y-m-d H:i',
                                ($appointment['date'] ?? '') . ' ' .
                                ($appointment['time'] ?? '')
                            );
                        } catch (\Throwable $e) {
                            return [
                                'success' => false,
                                'reason' => 'invalid_date',
                            ];
                        }

                        if (!$start || $start->lessThanOrEqualTo(now())) {
                            return [
                                'success' => false,
                                'reason' => 'appointment_started',
                            ];
                        }

                        $appointment['status'] = 'Cancelled';
                        $appointment['cancelled_at'] = now()->toDateTimeString();

                        return ['success' => true];
                    }

                    unset($appointment);

                    return [
                        'success' => false,
                        'reason' => 'not_found',
                    ];
                }
            );

            if ($result['success']) {
                return redirect()
                    ->route('patient.dashboard')
                    ->with(
                        'success',
                        'Your appointment has been cancelled successfully.'
                    );
            }

            $messages = [
                'not_found' => 'Appointment not found.',
                'not_owned' => 'You are not allowed to cancel this appointment.',
                'not_cancellable' => 'This appointment can no longer be cancelled.',
                'invalid_date' => 'This appointment has invalid date or time information.',
                'appointment_started' => 'Appointments can only be cancelled before their scheduled start time.',
            ];

            return redirect()
                ->route('patient.dashboard')
                ->with(
                    'error',
                    $messages[$result['reason']] ??
                    'Unable to cancel this appointment.'
                );

        } catch (\Throwable $e) {
            Log::error('Failed to cancel patient appointment.', [
                'user_id' => $userId,
                'appointment_id' => $id,
                'exception' => $e,
            ]);

            return redirect()
                ->route('patient.dashboard')
                ->with(
                    'error',
                    'Unable to cancel your appointment. Please try again.'
                );
        }
    }
}
