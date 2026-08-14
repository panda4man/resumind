<?php

namespace Tests\Feature;

use App\Enums\JobApplicationStatusesEnum;
use App\Filament\Widgets\InterviewingApplicationsWidget;
use App\Models\JobApplication;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InterviewingApplicationsWidgetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create());
    }

    public function test_widget_only_shows_interviewing_applications(): void
    {
        $interviewing = JobApplication::factory()->create([
            'status' => JobApplicationStatusesEnum::Interviewing->value,
        ]);
        $applied = JobApplication::factory()->create([
            'status' => JobApplicationStatusesEnum::Applied->value,
        ]);
        $rejected = JobApplication::factory()->create([
            'status' => JobApplicationStatusesEnum::Rejected->value,
        ]);

        Livewire::test(InterviewingApplicationsWidget::class)
            ->assertCanSeeTableRecords([$interviewing])
            ->assertCanNotSeeTableRecords([$applied, $rejected]);
    }

    public function test_widget_orders_by_most_recently_updated_first(): void
    {
        $older = JobApplication::factory()->create([
            'status' => JobApplicationStatusesEnum::Interviewing->value,
            'updated_at' => now()->subDays(2),
        ]);
        $newer = JobApplication::factory()->create([
            'status' => JobApplicationStatusesEnum::Interviewing->value,
            'updated_at' => now()->subHour(),
        ]);

        Livewire::test(InterviewingApplicationsWidget::class)
            ->assertCanSeeTableRecords([$newer, $older], inOrder: true);
    }
}
