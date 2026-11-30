<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Simplydigital\CaseManagement\Services\CaseTicketUtilityServices;
use Tests\Support\CreatesCaseFixtures;
use Tests\TestCase;

class CaseStatusTest extends TestCase
{
    use RefreshDatabase, CreatesCaseFixtures;

    public function test_caseStatus(): void
    {
        $service = app(CaseTicketUtilityServices::class);
        $this->assertSame(['total' => 0], $service->retrieveTicketStatuses());

        $case = $this->fixtureCase(User::factory()->create());
        $status = $service->retrieveTicketStatuses();

        $this->assertSame(1, $status['total']);
        $this->assertArrayHasKey($case->id, $status);
    }
}
