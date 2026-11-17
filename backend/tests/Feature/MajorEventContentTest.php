<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\Sponsor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MajorEventContentTest extends TestCase
{
    use RefreshDatabase;

    private function payload(): array
    {
        $category = Category::firstOrCreate(['name' => 'Major Events'], ['slug' => 'major-events', 'is_active' => true]);
        return ['category_id' => $category->id, 'title' => 'Major Content Test', 'status' => 'publish',
            'start_date' => now()->addDays(10)->toDateTimeString(), 'end_date' => now()->addDays(11)->toDateTimeString(),
            'registration_start_date' => now()->subDay()->toDateTimeString(), 'registration_end_date' => now()->addDays(9)->toDateTimeString(),
            'price' => 0, 'run_categories' => [['id' => 'short', 'name' => 'Short', 'subtitle' => 'Untuk keluarga', 'description' => "Jalur santai\nRamah pemula"]],
            'participant_notes' => 'Bawa botol minum.', 'route_title' => 'Hutan Batu Cermin', 'route_description' => 'Rute alam',
            'route_map_url' => 'https://maps.app.goo.gl/example', 'latitude' => -0.5, 'longitude' => 117.1,
            'route_elevation' => 500, 'route_water_stations' => 2, 'route_surface' => 'Tanah', 'route_gpx_note' => 'H-3'];
    }

    public function test_organizer_can_render_forms_and_publish_content_with_files(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'organizer']));
        $payload = $this->payload();
        $this->get(route('admin.events.create'))->assertOk()->assertSee('Konten Halaman Major Event');
        $this->post(route('admin.events.store'), $payload + [
            'event_logo' => UploadedFile::fake()->image('logo.png'),
            'rundown_pdf' => UploadedFile::fake()->createWithContent('rundown.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF"),
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.events.index'));
        $event = Event::firstOrFail();
        Storage::disk('public')->assertExists([$event->event_logo, $event->rundown_pdf]);
        $this->get(route('admin.events.show', $event))
            ->assertOk()
            ->assertSee('Pratinjau Tampilan Peserta (UI/UX)')
            ->assertSee('Hutan Batu Cermin');
        $this->get(route('admin.events.edit', $event))->assertOk()->assertSee('Lihat PDF saat ini');
        $this->getJson("/api/v1/major-events/{$event->id}")->assertOk()
            ->assertJsonPath('data.run_categories.0.name', 'Short')->assertJsonPath('data.route_water_stations', 2)
            ->assertJsonPath('data.participant_notes', 'Bawa botol minum.');
        $logo = $event->event_logo;
        $pdf = $event->rundown_pdf;
        unset($payload['run_categories']);
        $this->put(route('admin.events.update', $event), $payload + ['run_categories_present' => 1, 'remove_event_logo' => 1, 'remove_rundown_pdf' => 1])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame([], $event->fresh()->run_categories);
        $this->assertNull($event->fresh()->event_logo);
        $this->assertNull($event->fresh()->rundown_pdf);
        Storage::disk('public')->assertMissing([$logo, $pdf]);
    }

    public function test_invalid_map_and_non_pdf_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'organizer']));
        $payload = $this->payload();
        $payload['route_map_url'] = 'https://google.com.evil.test/maps/embed';
        $payload['latitude'] = 91;
        $payload['rundown_pdf'] = UploadedFile::fake()->image('image.jpg');
        $this->post(route('admin.events.store'), $payload)->assertRedirect()
            ->assertSessionHasErrors(['route_map_url', 'latitude', 'rundown_pdf']);
        $this->assertDatabaseCount('events', 0);
    }

    public function test_sponsor_role_can_assign_different_tiers_to_each_event_and_remove_links(): void
    {
        $major = Event::create($this->payload());
        $other = Event::create($this->payload());
        $regularCategory = Category::create(['name' => 'Weekly Run', 'slug' => 'weekly', 'is_active' => true]);
        $regular = Event::create(array_replace($this->payload(), ['category_id' => $regularCategory->id]));
        $this->actingAs(User::factory()->create(['role' => 'sponsor']));
        $this->get(route('admin.sponsors.create'))->assertOk()->assertSee('Sponsor untuk Event');
        $payload = ['name' => 'Sponsor Bersama', 'tier' => 'silver', 'is_active' => 1, 'show_on_main' => 0, 'event_assignments' => [
            ['event_id' => $major->id, 'tier' => 'platinum', 'status' => 'approved'],
            ['event_id' => $other->id, 'tier' => 'gold', 'status' => 'approved'],
            ['event_id' => $regular->id, 'tier' => 'partner', 'status' => 'approved'],
        ]];
        $this->post(route('admin.sponsors.store'), $payload)->assertSessionHasNoErrors()->assertRedirect();
        $sponsor = Sponsor::firstOrFail();
        $this->get(route('admin.sponsors.edit', $sponsor))->assertOk();
        $this->getJson("/api/v1/major-events/{$major->id}")->assertOk()->assertJsonCount(1, 'data.sponsors')->assertJsonPath('data.sponsors.0.tier', 'platinum');
        $this->getJson("/api/v1/major-events/{$other->id}")->assertOk()->assertJsonPath('data.sponsors.0.tier', 'gold');
        $this->getJson('/api/v1/sponsors')->assertOk()->assertJsonCount(0, 'data');
        $sponsor->events()->updateExistingPivot($major->id, ['status' => 'pending']);
        $this->getJson("/api/v1/major-events/{$major->id}")->assertOk()->assertJsonCount(0, 'data.sponsors');
        unset($payload['event_assignments']);
        $this->put(route('admin.sponsors.update', $sponsor), $payload + ['event_assignments_present' => 1])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('event_sponsors', 0);
        $this->assertDatabaseCount('sponsors', 1);
    }

    public function test_roles_cannot_edit_other_modules(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'sponsor']));
        $this->post(route('admin.events.store'), $this->payload())->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'organizer']));
        $this->post(route('admin.sponsors.store'), ['name' => 'Unauthorized', 'tier' => 'gold'])->assertForbidden();
    }
}
