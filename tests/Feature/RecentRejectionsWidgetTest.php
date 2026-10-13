<?php

namespace Tests\Feature;

use App\Enums\JobApplicationStatusesEnum;
use App\Filament\Resources\JobApplicationResource;
use App\Filament\Widgets\RecentRejectionsWidget;
use App\Models\JobApplication;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RecentRejectionsWidgetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create());
    }

    public function test_widget_only_shows_rejected_applications(): void
    {
        $rejected = JobApplication::factory()->create([
            'status' => JobApplicationStatusesEnum::Rejected->value,
        ]);
        $applied = JobApplication::factory()->create([
            'status' => JobApplicationStatusesEnum::Applied->value,
        ]);
        $interviewing = JobApplication::factory()->create([
            'status' => JobApplicationStatusesEnum::Interviewing->value,
        ]);

        Livewire::test(RecentRejectionsWidget::class)
            ->assertCanSeeTableRecords([$rejected])
            ->assertCanNotSeeTableRecords([$applied, $interviewing]);
    }

    public function test_widget_rows_link_to_job_application_view_page(): void
    {
        $app = JobApplication::factory()->create([
            'status' => JobApplicationStatusesEnum::Rejected->value,
        ]);
        $url = JobApplicationResource::getUrl('view', ['record' => $app]);

        $component = Livewire::test(RecentRejectionsWidget::class);

        $this->assertSame($url, $component->instance()->getTable()->getRecordUrl($app));
        $component->assertSeeHtml($url);
    }
}
