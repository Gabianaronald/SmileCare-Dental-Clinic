<?php

namespace Tests\Feature;

use App\Services\JsonStorageService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    private string $testStorageDirectory;

    private JsonStorageService $jsonStorage;

    protected function setUp(): void
    {
        parent::setUp();

        // Use a separate directory for all test JSON records.
        $this->testStorageDirectory =
            sys_get_temp_dir() .
            DIRECTORY_SEPARATOR .
            'smilecare-tests-' .
            bin2hex(random_bytes(8));

        mkdir($this->testStorageDirectory, 0755, true);

        $this->jsonStorage = new JsonStorageService(
            $this->testStorageDirectory
        );

        // Replace the normal JSON service during tests only.
        $this->app->instance(
            JsonStorageService::class,
            $this->jsonStorage
        );

        // Freeze time to make appointment tests predictable.
        Carbon::setTestNow(
            Carbon::parse('2030-01-01 07:00:00')
        );

        // Clear rate limits used by authentication tests.
        RateLimiter::clear('register|127.0.0.1');
        RateLimiter::clear('patient@example.com|127.0.0.1');
        RateLimiter::clear('admin@example.com|127.0.0.1');

        $this->seedUsers();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        if (isset($this->testStorageDirectory)) {
            File::deleteDirectory($this->testStorageDirectory);
        }

        parent::tearDown();
    }

    /**
     * Create test users in the temporary JSON directory.
     */
    private function seedUsers(): void
    {
        $this->jsonStorage->updateArray(
            'users.json',
            function (array &$users) {
                $users = [
                    [
                        'id' => 1,
                        'name' => 'Test Patient',
                        'email' => 'patient@example.com',
                        'password' => Hash::make('Patient123'),
                        'role' => 'patient',
                    ],
                    [
                        'id' => 2,
                        'name' => 'Test Admin',
                        'email' => 'admin@example.com',
                        'password' => Hash::make('Admin12345'),
                        'role' => 'admin',
                    ],
                ];
            }
        );
    }

    /**
     * Create a sample appointment in temporary JSON storage.
     */
    private function seedAppointment(array $overrides = []): array
    {
        $appointment = array_merge([
            'id' => 1,
            'reference' => 'SC-20300101-ABCDE',
            'user_id' => 1,
            'name' => 'Test Patient',
            'email' => 'patient@example.com',
            'phone' => '09123456789',
            'service' => 'Dental Cleaning',
            'date' => '2030-01-02',
            'time' => '08:00',
            'duration_minutes' => 60,
            'status' => 'Pending',
            'created_at' => '2030-01-01 07:00:00',
        ], $overrides);

        $this->jsonStorage->updateArray(
            'appointments.json',
            function (array &$appointments) use ($appointment) {
                $appointments[] = $appointment;
            }
        );

        return $appointment;
    }

    /**
     * Test public pages.
     */
    public function test_public_pages_load_successfully(): void
    {
        $this->get(route('home'))->assertOk();

        $this->get(route('login'))->assertOk();

        $this->get(route('register'))->assertOk();

        $this->get(route('services'))->assertOk();
    }

    /**
     * Test patient registration.
     */
    public function test_patient_can_register(): void
    {
        $response = $this->post(route('register.submit'), [
            'name' => 'New Patient',
            'email' => 'newpatient@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertRedirect(route('patient.dashboard'));

        $response->assertSessionHas('user_role', 'patient');

        $users = $this->jsonStorage->readArray('users.json');

        $this->assertCount(3, $users);

        $newUser = collect($users)->firstWhere(
            'email',
            'newpatient@example.com'
        );

        $this->assertNotNull($newUser);
        $this->assertSame('patient', $newUser['role']);

        $this->assertTrue(
            Hash::check('Password123', $newUser['password'])
        );
    }

    /**
     * Test that duplicate email registration is rejected.
     */
    public function test_registration_rejects_duplicate_email(): void
    {
        $response = $this->from(route('register'))
            ->post(route('register.submit'), [
                'name' => 'Another Patient',
                'email' => 'patient@example.com',
                'password' => 'Password123',
                'password_confirmation' => 'Password123',
            ]);

        $response->assertRedirect(route('register'));

        $response->assertSessionHasErrors('email');

        $this->assertCount(
            2,
            $this->jsonStorage->readArray('users.json')
        );
    }

    /**
     * Test patient login.
     */
    public function test_patient_can_log_in(): void
    {
        $response = $this->post(route('login.submit'), [
            'email' => 'patient@example.com',
            'password' => 'Patient123',
        ]);

        $response->assertRedirect(route('patient.dashboard'));

        $response->assertSessionHas('user_id', 1);

        $response->assertSessionHas('user_role', 'patient');
    }

    /**
     * Test admin login.
     */
    public function test_admin_can_log_in(): void
    {
        $response = $this->post(route('login.submit'), [
            'email' => 'admin@example.com',
            'password' => 'Admin12345',
        ]);

        $response->assertRedirect(route('admin.dashboard'));

        $response->assertSessionHas('user_id', 2);

        $response->assertSessionHas('user_role', 'admin');
    }

    /**
     * Test that incorrect login credentials are rejected.
     */
    public function test_login_rejects_invalid_credentials(): void
    {
        $response = $this->from(route('login'))
            ->post(route('login.submit'), [
                'email' => 'patient@example.com',
                'password' => 'WrongPassword',
            ]);

        $response->assertRedirect(route('login'));

        $response->assertSessionHasErrors('email');
    }

    /**
     * Test that guests cannot access the patient dashboard.
     */
    public function test_guest_cannot_access_patient_dashboard(): void
    {
        $response = $this->get(route('patient.dashboard'));

        $response->assertRedirect(route('login'));
    }

    /**
     * Test that patients cannot access the admin dashboard.
     */
    public function test_patient_cannot_access_admin_dashboard(): void
    {
        $response = $this
            ->withSession([
                'user_id' => 1,
                'user_role' => 'patient',
            ])
            ->get(route('admin.dashboard'));

        $response->assertForbidden();
    }

    /**
     * Test that admins cannot access patient booking.
     */
    public function test_admin_cannot_access_patient_booking(): void
    {
        $response = $this
            ->withSession([
                'user_id' => 2,
                'user_role' => 'admin',
            ])
            ->get(route('book'));

        $response->assertForbidden();
    }

    /**
     * Test that a patient can open the booking page.
     */
    public function test_patient_can_open_booking_page(): void
    {
        $response = $this
            ->withSession([
                'user_id' => 1,
                'user_role' => 'patient',
            ])
            ->get(route('book'));

        $response->assertOk();
    }

    /**
     * Test successful appointment booking.
     */
    public function test_patient_can_book_an_appointment(): void
    {
        $response = $this
            ->withSession([
                'user_id' => 1,
                'user_role' => 'patient',
            ])
            ->post(route('book.submit'), [
                'phone' => '09123456789',
                'service' => 'Dental Cleaning',
                'date' => '2030-01-02',
                'time' => '08:00',
            ]);

        $response->assertRedirect(route('patient.dashboard'));

        $appointments = $this->jsonStorage->readArray(
            'appointments.json'
        );

        $this->assertCount(1, $appointments);

        $this->assertSame(
            'Pending',
            $appointments[0]['status']
        );

        $this->assertSame(
            1,
            $appointments[0]['user_id']
        );

        $this->assertSame(
            'Dental Cleaning',
            $appointments[0]['service']
        );

        $this->assertSame(
            60,
            $appointments[0]['duration_minutes']
        );

        $this->assertStringStartsWith(
            'SC-20300101-',
            $appointments[0]['reference']
        );
    }

    /**
     * Test that Sunday appointments are rejected.
     */
    public function test_appointment_booking_rejects_sunday(): void
    {
        $response = $this
            ->withSession([
                'user_id' => 1,
                'user_role' => 'patient',
            ])
            ->from(route('book'))
            ->post(route('book.submit'), [
                'phone' => '09123456789',
                'service' => 'Dental Cleaning',
                'date' => '2030-01-06',
                'time' => '08:00',
            ]);

        $response->assertRedirect(route('book'));

        $response->assertSessionHasErrors('date');

        $this->assertCount(
            0,
            $this->jsonStorage->readArray('appointments.json')
        );
    }

    /**
     * Test that overlapping appointments are rejected.
     */
    public function test_overlapping_appointment_is_rejected(): void
    {
        $this->seedAppointment();

        $response = $this
            ->withSession([
                'user_id' => 1,
                'user_role' => 'patient',
            ])
            ->from(route('book'))
            ->post(route('book.submit'), [
                'phone' => '09123456789',
                'service' => 'Tooth Filling',
                'date' => '2030-01-02',
                'time' => '08:00',
            ]);

        $response->assertRedirect(route('book'));

        $response->assertSessionHasErrors('time');

        $this->assertCount(
            1,
            $this->jsonStorage->readArray('appointments.json')
        );
    }

    /**
     * Test that a patient can cancel their own appointment.
     */
    public function test_patient_can_cancel_own_appointment(): void
    {
        $this->seedAppointment();

        $response = $this
            ->withSession([
                'user_id' => 1,
                'user_role' => 'patient',
            ])
            ->post(
                route('patient.appointments.cancel', ['id' => 1])
            );

        $response->assertRedirect(route('patient.dashboard'));

        $appointments = $this->jsonStorage->readArray(
            'appointments.json'
        );

        $this->assertSame(
            'Cancelled',
            $appointments[0]['status']
        );

        $this->assertArrayHasKey(
            'cancelled_at',
            $appointments[0]
        );
    }

    /**
     * Test that a patient cannot cancel another patient's appointment.
     */
    public function test_patient_cannot_cancel_another_patients_appointment(): void
    {
        $this->seedAppointment([
            'user_id' => 3,
        ]);

        $response = $this
            ->withSession([
                'user_id' => 1,
                'user_role' => 'patient',
            ])
            ->post(
                route('patient.appointments.cancel', ['id' => 1])
            );

        $response->assertRedirect(route('patient.dashboard'));

        $response->assertSessionHas(
            'error',
            'You are not allowed to cancel this appointment.'
        );

        $appointments = $this->jsonStorage->readArray(
            'appointments.json'
        );

        $this->assertSame(
            'Pending',
            $appointments[0]['status']
        );
    }

    /**
     * Test that an admin can approve a pending appointment.
     */
    public function test_admin_can_approve_pending_appointment(): void
    {
        $this->seedAppointment();

        $response = $this
            ->withSession([
                'user_id' => 2,
                'user_role' => 'admin',
            ])
            ->post(
                route('admin.appointments.update', [
                    'id' => 1,
                    'status' => 'Approved',
                ])
            );

        $response->assertRedirect();

        $appointments = $this->jsonStorage->readArray(
            'appointments.json'
        );

        $this->assertSame(
            'Approved',
            $appointments[0]['status']
        );
    }

    /**
     * Test that an admin can reject a pending appointment.
     */
    public function test_admin_can_reject_pending_appointment(): void
    {
        $this->seedAppointment();

        $this->withSession([
            'user_id' => 2,
            'user_role' => 'admin',
        ])->post(
            route('admin.appointments.update', [
                'id' => 1,
                'status' => 'Rejected',
            ])
        )->assertRedirect();

        $appointments = $this->jsonStorage->readArray(
            'appointments.json'
        );

        $this->assertSame(
            'Rejected',
            $appointments[0]['status']
        );
    }

    /**
     * Test that an admin cannot process an appointment twice.
     */
    public function test_admin_cannot_process_appointment_twice(): void
    {
        $this->seedAppointment([
            'status' => 'Approved',
        ]);

        $response = $this
            ->withSession([
                'user_id' => 2,
                'user_role' => 'admin',
            ])
            ->from(route('admin.dashboard'))
            ->post(
                route('admin.appointments.update', [
                    'id' => 1,
                    'status' => 'Rejected',
                ])
            );

        $response->assertRedirect(route('admin.dashboard'));

        $response->assertSessionHas(
            'error',
            'This appointment has already been processed.'
        );

        $appointments = $this->jsonStorage->readArray(
            'appointments.json'
        );

        $this->assertSame(
            'Approved',
            $appointments[0]['status']
        );
    }

    /**
     * Test that invalid appointment statuses are rejected.
     */
    public function test_admin_cannot_submit_invalid_appointment_status(): void
    {
        $this->seedAppointment();

        $response = $this
            ->withSession([
                'user_id' => 2,
                'user_role' => 'admin',
            ])
            ->post(
                route('admin.appointments.update', [
                    'id' => 1,
                    'status' => 'Completed',
                ])
            );

        $response->assertStatus(400);
    }

    /**
     * Test appointment availability endpoint.
     */
    public function test_available_times_endpoint_returns_json(): void
    {
        $response = $this->get(
            route('book.available-times', [
                'date' => '2030-01-02',
            ])
        );

        $response->assertOk();

        $response->assertJsonStructure([
            'times',
            'message',
        ]);

        $response->assertJsonFragment([
            'times' => [
                '08:00',
                '09:00',
                '10:00',
                '11:00',
                '12:00',
                '13:00',
                '14:00',
                '15:00',
                '16:00',
            ],
        ]);
    }
}
