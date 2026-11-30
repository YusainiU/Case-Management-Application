<?php

namespace Tests\Support;

use App\Models\User;
use Simplydigital\CaseManagement\Enums\{CaseCategory, CaseSource, CaseState};
use Simplydigital\CaseManagement\Models\{Customer, Asset, serviceLevelAgreements, slaApplication, tickets};

trait CreatesCaseFixtures
{
    protected function caseInput(User $user): array
    {
        $customer = Customer::factory()->create();
        $agreement = serviceLevelAgreements::query()->create([
            'name' => 'Test support',
            'short_description' => 'Test coverage',
            'start_day' => 'monday',
            'end_day' => 'friday',
            'service_start_time' => 28800,
            'service_end_time' => 61200,
            'type' => 'support',
            'response_time' => 1,
            'fixed_time' => 4,
        ]);
        $application = slaApplication::query()->create([
            'name' => 'Test SLA',
            'customer_id' => $customer->id,
            'service_level_agreement_id' => $agreement->id,
            'priority' => 2,
            'active' => true,
        ]);
        $asset = Asset::query()->create([
            'customer_id' => $customer->id,
            'short_description' => 'Test server',
            'active' => true,
        ]);

        return [
            'customer_id' => $customer->id,
            'sla_applications_id' => $application->id,
            'list_of_assets' => [$asset->id],
            'created_by' => $user->id,
            'category' => CaseCategory::Failure->value,
            'source' => CaseSource::Email->value,
            'state' => CaseState::Open->value,
            'short_description' => 'Test network issue',
            'description' => 'Test connection failure',
            'raised_by_nonuser' => 'Test Customer',
            'contact_telephone' => '',
            'contact_email' => 'customer@example.com',
        ];
    }

    protected function fixtureCase(User $user): tickets
    {
        return tickets::query()->create($this->caseInput($user));
    }
}
