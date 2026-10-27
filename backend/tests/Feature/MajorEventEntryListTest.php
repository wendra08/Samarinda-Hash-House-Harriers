<?php

namespace Tests\Feature;

use App\Livewire\MajorEventEntries;
use App\Models\Category;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Participant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MajorEventEntryListTest extends TestCase
{
    use RefreshDatabase;

    private function event(): Event
    {
        $category = Category::firstOrCreate(['name' => 'Major Events'], ['slug' => 'major-events']);
        return Event::factory()->create(['category_id' => $category->id, 'status' => 'publish', 'run_categories' => [
            ['id' => 'short', 'name' => 'Short'], ['id' => 'long', 'name' => 'SuperLong'],
        ]]);
    }

    private function entry(Event $event, string $name, array $attributes = []): EventParticipant
    {
        $participant = Participant::factory()->create(['name' => $name, 'address' => 'PRIVATE FULL ADDRESS', 'email' => strtolower(str_replace(' ', '', $name)).'@private.test']);
        return EventParticipant::factory()->create(array_merge([
            'event_id' => $event->id, 'participant_id' => $participant->id, 'hash_number' => '1234',
            'community' => 'SH3', 'run_category_id' => 'short', 'run_category_name' => 'Short',
            'participant_city' => 'Samarinda', 'jersey_size' => 'M', 'payment_status' => 'confirmed', 'amount' => 100000,
        ], $attributes));
    }

    public function test_livewire_search_filters_stats_and_public_columns(): void
    {
        $event = $this->event();
        $this->entry($event, 'Peserta Alpha');
        $this->entry($event, 'Peserta Beta', ['run_category_id' => 'long', 'run_category_name' => 'SuperLong', 'payment_status' => 'pending', 'participant_city' => 'Balikpapan', 'hash_number' => 'Umum']);
        $this->entry($event, 'Rejected Secret', ['payment_status' => 'rejected']);
        $other = $this->event();
        $this->entry($other, 'Other Event Secret');
        $this->get('/public/major-events/'.$event->id.'/entries')->assertOk()->assertSee('Peserta terdaftar sejauh ini.')->assertDontSee('No Urut WAG')->assertDontSee('PRIVATE FULL ADDRESS');
        Livewire::test(MajorEventEntries::class, ['eventId' => $event->id])
            ->assertViewHas('total', 2)->assertViewHas('paid', 1)
            ->assertSee('Peserta Alpha')->assertSee('Peserta Beta')->assertSee('Menunggu verifikasi')
            ->assertDontSee('Rejected Secret')->assertDontSee('Other Event Secret')->assertDontSee('@private.test')->assertDontSee('PRIVATE FULL ADDRESS')
            ->set('search', 'Alpha')->assertSee('Peserta Alpha')->assertDontSee('Peserta Beta')
            ->assertViewHas('total', 2)
            ->set('search', 'Balikpapan')->assertSee('Peserta Beta')->assertDontSee('Peserta Alpha')
            ->set('search', '')->set('category', 'short')->assertSee('Peserta Alpha')->assertDontSee('Peserta Beta')
            ->set('category', 'long')->set('search', 'Alpha')->assertSee('Tidak ada peserta yang cocok');
    }

    public function test_filter_resets_pagination_and_draft_event_cannot_be_read(): void
    {
        $event = $this->event();
        for ($index = 0; $index < 26; $index++) $this->entry($event, 'Runner '.$index);
        Livewire::test(MajorEventEntries::class, ['eventId' => $event->id])
            ->call('nextPage')->assertSee('Runner 25')->set('search', 'Runner 0')->assertSee('Runner 0')
            ->assertSet('paginators.page', 1);
        $event->update(['status' => 'draft']);
        $this->get('/public/major-events/'.$event->id.'/entries')->assertNotFound();
        Livewire::test(MajorEventEntries::class, ['eventId' => $event->id])->assertNotFound();
    }
}
