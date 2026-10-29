<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\Participant;
use App\Models\PointTransaction;
use App\Models\Sponsor;
use App\Models\SponsorApplication;
use App\Models\SponsorContribution;
use App\Models\User;
use App\Services\RewardService;
use App\Services\SponsorApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SponsorApplicationTest extends TestCase
{
    use RefreshDatabase;

    private function member(): Participant
    {
        return Participant::factory()->create(['user_id' => User::factory()->create()->id]);
    }

    private function event(array $attrs = []): Event
    {
        return Event::factory()->create($attrs + ['category_id' => Category::factory()->create(['name' => 'Major Events'])->id]);
    }

    private function payload(array $attrs = []): array
    {
        return $attrs + ['request_key' => (string) Str::uuid(), 'sponsor_name' => 'Usaha Member', 'contact_phone' => '081234567890', 'kind' => 'money', 'proposed_value' => 1000000, 'description' => 'Kontribusi acara'];
    }

    private function submit(Participant $p, Event $event, array $attrs = []): SponsorApplication
    {
        Sanctum::actingAs($p->user);
        $this->postJson('/api/v1/major-events/'.$event->id.'/sponsor-applications', $this->payload($attrs))->assertCreated();

        return SponsorApplication::latest('id')->firstOrFail();
    }

    private function approval(): array
    {
        return ['verified_value' => 1000000, 'tier' => 'gold', 'received' => 1];
    }

    public function test_only_logged_in_member_can_submit_and_no_points_are_awarded_while_pending(): void
    {
        $event = $this->event();
        $url = '/api/v1/major-events/'.$event->id.'/sponsor-applications';
        $this->postJson($url, $this->payload())->assertUnauthorized();
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->postJson($url, $this->payload())->assertForbidden();
        $p = $this->member();
        $other = $this->member();
        $a = $this->submit($p, $event, ['participant_id' => $other->id, 'status' => 'approved', 'verified_value' => 999999999, 'tier' => 'platinum']);
        $this->assertEquals($p->id, $a->participant_id);
        $this->assertSame('pending', $a->status);
        $this->assertNull($a->verified_value);
        $this->assertEquals(0, $p->fresh()->point_balance);
        $this->assertSame(0, SponsorContribution::count());
        $this->assertSame(0, Sponsor::count());
    }

    public function test_duplicate_submission_is_idempotent_and_second_pending_is_blocked(): void
    {
        $p = $this->member();
        $event = $this->event();
        Sanctum::actingAs($p->user);
        $payload = $this->payload();
        $url = '/api/v1/major-events/'.$event->id.'/sponsor-applications';
        $one = $this->postJson($url, $payload)->assertCreated();
        $this->postJson($url, $payload)->assertCreated()->assertJsonPath('data.id', $one->json('data.id'));
        $this->postJson($url, $this->payload())->assertUnprocessable()->assertJsonValidationErrors('application');
        $this->assertSame(1, SponsorApplication::count());
    }

    public function test_approval_publishes_event_sponsor_and_credits_member_exactly_once(): void
    {
        $p = $this->member();
        $event = $this->event();
        $a = $this->submit($p, $event);
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin, 'web')->post('/admin/sponsor-applications/'.$a->id.'/review', ['tier'=>'gold'])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($admin, 'web')->post('/admin/sponsor-applications/'.$a->id.'/approve', $this->approval())->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($admin, 'web')->post('/admin/sponsor-applications/'.$a->id.'/approve', $this->approval())->assertRedirect();
        $a->refresh();
        $this->assertSame('approved', $a->status);
        $this->assertSame(40, $p->fresh()->point_balance);
        $this->assertSame(1, SponsorContribution::count());
        $this->assertSame(1, PointTransaction::count());
        $this->assertFalse($a->sponsor->show_on_main);
        $this->getJson('/api/v1/major-events/'.$event->id)->assertOk()->assertJsonPath('data.sponsors.0.name', 'Usaha Member')->assertJsonPath('data.sponsors.0.tier', 'gold');
    }

    public function test_goods_use_admin_valuation_and_can_reuse_existing_sponsor(): void
    {
        $p = $this->member();
        $event = $this->event();
        $a = $this->submit($p, $event, ['kind' => 'goods', 'proposed_value' => null, 'description' => '20 dus air mineral']);
        $s = Sponsor::factory()->create(['name' => 'Sponsor Lama']);
        $admin = User::factory()->admin()->create();
        app(SponsorApplicationService::class)->review($a->id, ['tier'=>'partner','sponsor_id'=>$s->id], $admin->id);
        app(SponsorApplicationService::class)->approve($a->id, ['verified_value' => 500000, 'tier' => 'partner', 'sponsor_id' => $s->id], $admin->id);
        $this->assertSame(20, $p->fresh()->point_balance);
        $this->assertSame(1, Sponsor::count());
        $this->assertSame('Sponsor Lama', $s->fresh()->name);
        $this->assertDatabaseHas('event_sponsors', ['event_id' => $event->id, 'sponsor_id' => $s->id, 'package' => 'partner', 'status' => 'approved']);
    }

    public function test_pending_proof_is_private_and_invalid_upload_is_rejected(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $p = $this->member();
        $event = $this->event();
        $a = $this->submit($p, $event, ['logo' => UploadedFile::fake()->image('logo.png'), 'proof' => UploadedFile::fake()->image('proof.jpg')]);
        Storage::disk('local')->assertExists($a->proof);
        Storage::disk('public')->assertMissing($a->proof);
        Storage::disk('public')->assertExists($a->logo);
        $this->actingAs($p->user, 'web')->get('/admin/sponsor-applications/'.$a->id.'/proof')->assertForbidden();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin, 'web')->get('/admin/sponsor-applications/'.$a->id.'/proof')->assertOk();
        Sanctum::actingAs($p->user);
        $r = $this->getJson('/api/v1/major-events/'.$event->id.'/sponsor-applications')->assertOk();
        $this->assertArrayNotHasKey('proof', $r->json('data.0'));
        $this->postJson('/api/v1/major-events/'.$event->id.'/sponsor-applications', $this->payload(['logo' => UploadedFile::fake()->create('bad.svg', 1, 'image/svg+xml')]))->assertUnprocessable()->assertJsonValidationErrors('logo');
    }

    public function test_history_is_scoped_to_current_member_and_event(): void
    {
        $p = $this->member();
        $other = $this->member();
        $event = $this->event();
        $a = $this->submit($p, $event);
        $this->submit($other, $event);
        Sanctum::actingAs($p->user);
        $this->getJson('/api/v1/major-events/'.$event->id.'/sponsor-applications')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $a->id);
        $this->getJson('/api/v1/major-events/999999/sponsor-applications')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_closed_draft_and_regular_events_do_not_accept_applications(): void
    {
        $p = $this->member();
        Sanctum::actingAs($p->user);
        $event = $this->event(['end_date' => now()->subDay(), 'status' => 'completed']);
        $this->postJson('/api/v1/major-events/'.$event->id.'/sponsor-applications', $this->payload())->assertUnprocessable();
        $event->update(['status' => 'draft']);
        $this->postJson('/api/v1/major-events/'.$event->id.'/sponsor-applications', $this->payload())->assertNotFound();
        $event->update(['status' => 'publish', 'category_id' => Category::factory()->create(['name' => 'Regular Events'])->id]);
        $this->postJson('/api/v1/major-events/'.$event->id.'/sponsor-applications', $this->payload())->assertNotFound();
    }

    public function test_review_permissions_require_received_confirmation_and_rejection_reason(): void
    {
        $p = $this->member();
        $a = $this->submit($p, $this->event());
        $this->actingAs($p->user, 'web')->post('/admin/sponsor-applications/'.$a->id.'/approve', $this->approval())->assertForbidden();
        $this->actingAs(User::factory()->admin()->create(), 'web');
        $this->get('/admin/sponsor-applications')->assertOk();
        $this->get('/admin/sponsor-applications/'.$a->id)->assertOk();
        $this->post('/admin/sponsor-applications/'.$a->id.'/approve', ['verified_value' => 1000000, 'tier' => 'gold'])->assertSessionHasErrors('received');
        $this->post('/admin/sponsor-applications/'.$a->id.'/reject', [])->assertSessionHasErrors('review_note');
        $this->assertSame('pending', $a->fresh()->status);
    }

    public function test_rejection_does_not_credit_points_and_allows_new_application(): void
    {
        $p = $this->member();
        $event = $this->event();
        $a = $this->submit($p, $event);
        $admin = User::factory()->admin()->create();
        app(SponsorApplicationService::class)->reject($a->id, 'Mohon lengkapi penyerahan barang.', $admin->id);
        $this->assertSame(0, PointTransaction::count());
        $this->assertSame('rejected', $a->fresh()->status);
        $this->submit($p, $event);
        $this->assertSame(2, SponsorApplication::count());
    }

    public function test_voiding_approved_contribution_updates_member_status_and_event_visibility(): void
    {
        $p = $this->member();
        $event = $this->event();
        $a = $this->submit($p, $event);
        $admin = User::factory()->admin()->create();
        app(SponsorApplicationService::class)->review($a->id, ['tier'=>'gold'], $admin->id);
        app(SponsorApplicationService::class)->approve($a->id, $this->approval(), $admin->id);
        $a->refresh();
        app(RewardService::class)->voidContribution($a->sponsor_contribution_id, $admin->id, 'Kontribusi dikembalikan.');
        $this->assertSame(0, $p->fresh()->point_balance);
        Sanctum::actingAs($p->user);
        $this->getJson('/api/v1/major-events/'.$event->id.'/sponsor-applications')->assertOk()->assertJsonPath('data.0.status','voided');
        $this->getJson('/api/v1/major-events/'.$event->id)->assertOk()->assertJsonCount(0,'data.sponsors');
    }
    public function test_two_stage_roles_order_and_no_intermediate_points(): void
    {
        $p=$this->member(); $event=$this->event(); $a=$this->submit($p,$event);
        $sponsorAdmin=User::factory()->create(['role'=>'sponsor']);
        $finance=User::factory()->create(['role'=>'bendahara']);
        $root=User::factory()->admin()->create();
        $base='/admin/sponsor-applications/'.$a->id;
        $this->actingAs($finance,'web')->post($base.'/review',['tier'=>'gold'])->assertForbidden();
        $this->actingAs($finance,'web')->post($base.'/approve',$this->approval())->assertSessionHasErrors('status');
        $this->actingAs($root,'web')->post($base.'/approve',$this->approval())->assertSessionHasErrors('status');
        $this->actingAs($sponsorAdmin,'web')->post($base.'/approve',$this->approval())->assertForbidden();
        $this->actingAs($finance,'web')->post($base.'/reject',['review_note'=>'Tidak sesuai'])->assertForbidden();
        $this->actingAs($sponsorAdmin,'web')->post($base.'/review',['tier'=>'silver','review_note'=>'Logo sudah sesuai.'])->assertSessionHasNoErrors();
        $this->assertSame('pending_finance',$a->fresh()->status);
        $this->assertEquals($sponsorAdmin->id,$a->fresh()->sponsor_reviewed_by);
        $this->assertSame(0,SponsorContribution::count()); $this->assertSame(0,PointTransaction::count());
        $this->getJson('/api/v1/major-events/'.$event->id)->assertJsonCount(0,'data.sponsors');
        $this->actingAs($sponsorAdmin,'web')->get($base)->assertOk()->assertDontSee('Selesaikan verifikasi &amp; tambahkan poin',false);
        $this->actingAs($sponsorAdmin,'web')->post($base.'/reject',['review_note'=>'Ditolak'])->assertForbidden();
        Sanctum::actingAs($p->user);
        $this->getJson('/api/v1/major-events/'.$event->id.'/sponsor-applications')->assertJsonPath('data.0.status','pending_finance');
        $this->postJson('/api/v1/major-events/'.$event->id.'/sponsor-applications',$this->payload())->assertUnprocessable();
        $this->actingAs($finance,'web')->get($base)->assertOk();
        $this->actingAs($finance,'web')->post($base.'/approve',$this->approval()+['sponsor_id'=>999999])->assertSessionHasNoErrors();
        $this->assertSame('silver',$a->fresh()->tier); // Finance cannot overwrite stage-one decision.
        $this->assertEquals($finance->id,$a->fresh()->reviewed_by);
        $this->assertSame(40,$p->fresh()->point_balance);
        $this->actingAs($finance,'web')->post($base.'/approve',$this->approval())->assertSessionHasNoErrors();
        $this->assertSame(1,SponsorContribution::count());
    }

    public function test_finance_can_reject_after_review_without_crediting_points(): void
    {
        $p=$this->member();$a=$this->submit($p,$this->event());
        $sponsorAdmin=User::factory()->create(['role'=>'sponsor']);$finance=User::factory()->create(['role'=>'bendahara']);
        app(SponsorApplicationService::class)->review($a->id,['tier'=>'gold'],$sponsorAdmin->id);
        $this->actingAs($finance,'web')->post('/admin/sponsor-applications/'.$a->id.'/reject',['review_note'=>'Barang belum diterima.'])->assertSessionHasNoErrors();
        $this->assertSame('rejected',$a->fresh()->status); $this->assertSame(0,PointTransaction::count());
        $this->assertEquals($sponsorAdmin->id,$a->fresh()->sponsor_reviewed_by);
    }
}
