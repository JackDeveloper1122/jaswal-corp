<?php

namespace Tests\Unit;

use App\Models\PaymentApplication;
use App\Models\Project;
use App\Models\ProjectBudget;
use App\Models\User;
use App\Services\PaymentApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentApplicationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_submit_rejects_application_with_no_values(): void
    {
        $project = Project::factory()->create();
        $subcontractor = User::factory()->create();
        $service = new PaymentApplicationService();

        $application = PaymentApplication::create([
            'project_id' => $project->id,
            'aop_type' => 'subcontractor',
            'subcontractor_id' => $subcontractor->id,
            'application_number' => 1,
            'application_date' => now(),
            'period_start' => now()->subMonth()->addDay(),
            'period_end' => now(),
            'original_contract_sum' => 1000,
            'retainage_rate' => 10,
            'status' => 'draft',
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Validation failed');

        $service->submit($application);
    }
}
