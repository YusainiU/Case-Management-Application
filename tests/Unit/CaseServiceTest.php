<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Simplydigital\CaseManagement\Models\tickets;
use Simplydigital\CaseManagement\Services\{CaseTicketUtilityServices, CaseLogAdministrationService, EmailService};
use Tests\Support\CreatesCaseFixtures;
use Tests\TestCase;

class CaseServiceTest extends TestCase
{
    use RefreshDatabase, CreatesCaseFixtures;

    public function test_create_case(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $data = $this->caseInput($user);
        $this->mock(EmailService::class)->shouldReceive('caseCreated')->once()
            ->with(\Mockery::type(tickets::class));

        $case = app(CaseTicketUtilityServices::class)->createNewTicket($data);

        $this->assertDatabaseHas('tickets', [
            'id' => $case->id,
            'customer_id' => $data['customer_id'],
            'created_by' => $user->id,
            'sla_applications_id' => $data['sla_applications_id'],
            'short_description' => $data['short_description'],
            'description' => $data['description'],
            'state' => $data['state'],
        ]);
        $this->assertDatabaseHas('sla_tasks', ['ticket_id' => $case->id]);
        $this->assertDatabaseHas('task_logs', ['ticket_id' => $case->id]);
    }

    public function test_create_case_log(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $case = $this->fixtureCase($user);
        $service = app(CaseLogAdministrationService::class);
        $text = $service->buildTicketCreatedText($case);
        $this->assertStringContainsString('Test Customer', $text);
        $log = $service->createSystemLog($case, $text);
        $this->assertDatabaseHas('task_logs', [
            'id' => $log->id,
            'ticket_id' => $case->id,
            'user_id' => $user->id,
            'description' => $text,
            'type' => config('case-management.logs.type.system'),
        ]);
    }
}
