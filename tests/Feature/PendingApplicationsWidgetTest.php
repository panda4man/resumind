<?php

namespace Tests\Feature;

use App\Enums\JobApplicationStatusesEnum;
use App\Filament\Resources\JobApplicationResource;
use App\Filament\Widgets\PendingApplicationsWidget;
use App\Models\JobApplication;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PendingApplicationsWidgetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create());
    }

    public function test_widget_only_shows_applied_applications_without_a_response(): void
    {
        $pending = JobApplication::factory()->create([
            'status' => JobApplicationStatusesEnum::Applied->value,
            'responded_at' => null,
        ]);
        $responded = JobApplication::factory()->create([
            'status' => JobApplicationStatusesEnum::Applied->value,
            'responded_at' => now()->subDay(),
        ]);
        $interviewing = JobApplication::factory()->create([
            'status' => JobApplicationStatusesEnum::Interviewing->value,
            'responded_at' => null,
        ]);
        $rejected = JobApplication::factory()->create([
            'status' => JobApplicationStatusesEnum::Rejected->value,
            'responded_at' => null,
        ]);

        Livewire::test(PendingApplicationsWidget::class)
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$responded, $interviewing, $rejected]);
    }

    public function test_widget_rows_link_to_job_application_view_page(): void
    {
        $app = JobApplication::factory()->create([
            'status' => JobApplicationStatusesEnum::Applied->value,
            'responded_at' => null,
        ]);
        $url = JobApplicationResource::getUrl('view', ['record' => $app]);

        $component = Livewire::test(PendingApplicationsWidget::class);

        $this->assertSame($url, $component->instance()->getTable()->getRecordUrl($app));
        $component->assertSeeHtml($url);
    }
}
