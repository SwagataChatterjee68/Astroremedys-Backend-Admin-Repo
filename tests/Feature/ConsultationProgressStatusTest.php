<?php

namespace Tests\Feature;

use App\Models\ConsultationBooking;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ConsultationProgressStatusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDatabaseName() !== ':memory:') {
            $this->fail('This test only runs on an in-memory database.');
        }
        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('value')->nullable();
        });
        Carbon::setTestNow('2026-12-28 15:22:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function progress(string $status, string $acceptance, string $session, string $date = '2026-12-26', string $time = '17:00:00'): string
    {
        return (new ConsultationBooking())->newFromBuilder([
            'id' => 1, 'is_reiki' => 0, 'duration' => 20, 'total_amount' => 490, 'payment_status' => 'paid',
            'booking_date' => $date, 'booking_time' => $time,
            'status' => $status, 'practitioner_acceptance' => $acceptance, 'session_status' => $session,
        ])->progressStatus();
    }

    public function test_only_a_completed_session_is_completed_after_its_slot(): void
    {
        $this->assertSame('Cancelled', $this->progress('cancelled', 'rejected', 'cancelled'));
        $this->assertSame('Cancelled', $this->progress('cancelled', 'accepted', 'cancelled'));
        $this->assertSame('Missed', $this->progress('confirmed', 'accepted', 'missed'));
        $this->assertSame('Missed', $this->progress('confirmed', 'accepted', 'pending'));
        $this->assertSame('Not Started', $this->progress('confirmed', 'pending', 'pending'));
        $this->assertSame('Completed', $this->progress('completed', 'accepted', 'completed'));
        // Connected, slot over, not yet closed by the server.
        $this->assertSame('Completed', $this->progress('confirmed', 'accepted', 'in_progress'));
    }

    public function test_upcoming_and_running_bookings(): void
    {
        $this->assertSame('Not Started', $this->progress('confirmed', 'accepted', 'pending', '2026-12-29'));
        $this->assertSame('In Progress', $this->progress('confirmed', 'accepted', 'pending', '2026-12-28', '15:15:00'));
        $this->assertSame('In Progress', $this->progress('confirmed', 'accepted', 'in_progress', '2026-12-28', '15:15:00'));
    }
}
