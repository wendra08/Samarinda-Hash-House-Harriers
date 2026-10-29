<?php

namespace Tests\Feature;

use App\Models\EventParticipant;
use App\Models\Merchandise;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\PointTransaction;
use App\Models\RewardSetting;
use App\Models\Sponsor;
use App\Models\SponsorContribution;
use App\Models\User;
use App\Services\MerchandiseService;
use App\Services\PaymentService;
use App\Services\RewardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RewardSystemTest extends TestCase
{
    use RefreshDatabase;

    private function member(): Participant
    {
        return Participant::factory()->create(['user_id' => User::factory()->create()->id]);
    }

    private function pay(Participant $p, int $amount): Payment
    {
        $ep = EventParticipant::factory()->create(['participant_id' => $p->id]);
        $payment = Payment::factory()->create(['participant_id' => $p->id, 'paymentable_id' => $ep->id, 'amount' => $amount]);
        app(PaymentService::class)->confirmPayment($payment, User::factory()->admin()->create()->id);

        return $payment->fresh();
    }

    public function test_confirmed_payment_accumulates_remainder_once_and_snapshots_changed_rate(): void
    {
        $p = $this->member();
        $payment = $this->pay($p, 60000);
        $this->assertSame(2, $p->fresh()->point_balance);
        app(PaymentService::class)->confirmPayment($payment, User::factory()->admin()->create()->id);
        $this->assertSame(2, $p->fresh()->point_balance);
        $this->pay($p, 15000);
        $this->assertSame(3, $p->fresh()->point_balance);
        RewardSetting::find(1)->update(['rupiah_per_point' => 50000]);
        $this->pay($p, 50000);
        $this->assertSame(4, $p->fresh()->point_balance);
        $this->assertEquals([25000, 25000, 50000], PointTransaction::orderBy('id')->pluck('point_rate')->all());
    }

    public function test_guest_does_not_earn_and_refund_reverses_earned_points_and_remainder(): void
    {
        $guest = Participant::factory()->create(['user_id' => null]);
        $this->pay($guest, 50000);
        $this->assertSame(0, $guest->fresh()->point_balance);
        $p = $this->member();
        $payment = $this->pay($p, 60000);
        $actor = User::factory()->admin()->create()->id;
        app(PaymentService::class)->refundPayment($payment, $actor);
        app(PaymentService::class)->refundPayment($payment->fresh(), $actor);
        $this->assertSame(0, $p->fresh()->point_balance);
        $summary = app(RewardService::class)->summary($p->fresh());
        $this->assertSame(0, $summary['member_points']);
        $this->assertEquals(0, $summary['member_remainder']);
    }

    public function test_sponsor_goods_and_cash_credit_shared_wallet_but_separate_rankings(): void
    {
        $p = $this->member();
        $s = Sponsor::factory()->create();
        $actor = User::factory()->admin()->create()->id;
        $service = app(RewardService::class);
        $one = $service->contribution(['sponsor_id' => $s->id, 'participant_id' => $p->id, 'kind' => 'goods', 'value' => 60000, 'description' => 'Air mineral', 'reference' => 'GOODS-1'], $actor);
        $service->contribution(['sponsor_id' => $s->id, 'participant_id' => $p->id, 'kind' => 'money', 'value' => 15000, 'description' => 'Transfer', 'reference' => 'CASH-2'], $actor);
        $this->pay($p, 50000);
        $summary = $service->summary($p->fresh());
        $this->assertSame(5, $summary['balance']);
        $this->assertSame(2, $summary['member_points']);
        $this->assertSame(3, $summary['sponsor_points']);
        $this->assertEquals(2, $service->memberRanking()->first()->points);
        $this->assertEquals(3, $service->sponsorRanking()->first()->points);
        $service->voidContribution($one->id, $actor, 'Nilai salah');
        $service->voidContribution($one->id, $actor, 'Ulang');
        $this->assertSame(3, $p->fresh()->point_balance);
        $this->assertEquals(1, $service->sponsorRanking()->first()->points);
    }

    public function test_redeeming_and_cancelling_keeps_tier_and_restores_points_once(): void
    {
        $p = $this->member();
        $this->pay($p, 2750000); // 110 points, Silver
        $m = Merchandise::factory()->create(['price' => 100000, 'points_required' => 100, 'price_after_points' => 10000, 'stock' => 3, 'size_options' => ['M']]);
        $service = app(MerchandiseService::class);
        $order = $service->createOrder($m, ['participant_id' => $p->id, 'customer_name' => 'Test', 'customer_contact' => '08123', 'size' => 'M', 'quantity' => 1, 'use_points' => true]);
        $this->assertSame(10, $p->fresh()->point_balance);
        $this->assertEquals(10000, $order->total_price);
        $this->assertSame('Silver', app(RewardService::class)->summary($p->fresh())['tier']);
        $service->cancelOrder($order);
        $this->assertSame(110, $p->fresh()->point_balance);
        $this->assertEquals(3, $m->fresh()->stock);
        app(RewardService::class)->returnRedemption($order);
        $this->assertSame(110, $p->fresh()->point_balance);
    }

    public function test_full_points_checkout_is_paid_and_insufficient_points_roll_back_stock(): void
    {
        $p = $this->member();
        $this->pay($p, 250000);
        $m = Merchandise::factory()->create(['price' => 100000, 'points_required' => 10, 'price_after_points' => 0, 'stock' => 3, 'size_options' => ['M']]);
        Sanctum::actingAs($p->user);
        $payload = ['merchandise_id' => $m->id, 'customer_name' => 'Test', 'customer_contact' => '08123', 'size' => 'M', 'quantity' => 1, 'use_points' => true];
        $this->postJson('/api/v1/merchandise/order', $payload)->assertCreated()->assertJsonPath('data.payment_status', 'paid');
        $this->assertSame(0, $p->fresh()->point_balance);
        $this->postJson('/api/v1/merchandise/order', $payload)->assertUnprocessable();
        $this->assertEquals(2, $m->fresh()->stock);
    }

    public function test_admin_permissions_settings_and_duplicate_contribution(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin/rewards')->assertForbidden();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/rewards')->assertOk();
        $this->put('/admin/rewards/settings', ['rupiah_per_point' => 30000, 'tiers' => [['name' => 'Bronze', 'minimum' => 0], ['name' => 'Gold', 'minimum' => 500]]])->assertRedirect();
        $this->assertSame(30000, RewardSetting::find(1)->rupiah_per_point);
        $s = Sponsor::factory()->create();
        $payload = ['sponsor_id' => $s->id, 'kind' => 'goods', 'value' => 60000, 'description' => 'Barang', 'reference' => 'UNIQUE-1'];
        $this->post('/admin/rewards/contributions', $payload)->assertRedirect();
        $this->post('/admin/rewards/contributions', $payload)->assertSessionHasErrors('reference');
        $this->assertSame(1, SponsorContribution::count());
    }

    public function test_refund_after_spending_records_debt_without_lowering_tier_and_future_earn_settles_it(): void
    {
        $p = $this->member();
        $payment = $this->pay($p, 2750000);
        $m = Merchandise::factory()->create(['price' => 100000, 'points_required' => 110, 'price_after_points' => 0, 'stock' => 3, 'size_options' => ['M']]);
        app(MerchandiseService::class)->createOrder($m, ['participant_id' => $p->id, 'customer_name' => 'Test', 'customer_contact' => '08123', 'size' => 'M', 'quantity' => 1, 'use_points' => true]);
        app(PaymentService::class)->refundPayment($payment, User::factory()->admin()->create()->id);
        $this->assertSame(110, (int) $p->fresh()->reward_debt);
        $this->assertSame(0, $p->fresh()->point_balance);
        $this->assertSame('Silver', app(RewardService::class)->summary($p->fresh())['tier']);
        $this->pay($p, 3000000);
        $this->assertSame(10, $p->fresh()->point_balance);
        $this->assertSame(0, (int) $p->fresh()->reward_debt);
    }

    public function test_reward_api_is_private_and_excludes_contact_from_rankings(): void
    {
        $p = $this->member();
        $this->pay($p, 50000);
        $this->getJson('/api/v1/rewards')->assertUnauthorized();
        Sanctum::actingAs($p->user);
        $this->getJson('/api/v1/rewards')->assertOk()->assertJsonPath('data.balance', 2);
        $response = $this->getJson('/api/v1/rewards/rankings')->assertOk()->assertJsonPath('data.0.rank', 1);
        $this->assertArrayNotHasKey('email', $response->json('data.0'));
    }

    public function test_sponsor_remainders_are_separate_from_member_wallet_across_brands(): void
    {
        $p = $this->member();
        $actor = User::factory()->admin()->create()->id;
        $r = app(RewardService::class);
        foreach ([Sponsor::factory()->create(), Sponsor::factory()->create()] as $index => $sponsor) {
            $r->contribution(['sponsor_id' => $sponsor->id, 'participant_id' => $p->id, 'kind' => 'money', 'value' => 15000, 'description' => 'Kontribusi', 'reference' => 'BRAND-'.$index], $actor);
        }
        $this->assertSame(1, $p->fresh()->point_balance);
        $this->assertEquals(0, SponsorContribution::sum('points'));
        $this->assertEquals(1, SponsorContribution::sum('member_points'));
    }

    public function test_refunding_merchandise_returns_spent_points_and_reverses_cash_earn_once(): void
    {
        $p = $this->member();
        $this->pay($p, 250000);
        $actor = User::factory()->admin()->create()->id;
        $m = Merchandise::factory()->create(['price' => 100000, 'points_required' => 10, 'price_after_points' => 25000, 'stock' => 3, 'size_options' => ['M']]);
        $order = app(MerchandiseService::class)->createOrder($m, ['participant_id' => $p->id, 'customer_name' => 'Test', 'customer_contact' => '08123', 'size' => 'M', 'quantity' => 1, 'use_points' => true]);
        app(PaymentService::class)->confirmPayment($order->payment, $actor);
        $this->assertSame(1, $p->fresh()->point_balance);
        app(PaymentService::class)->refundPayment($order->payment->fresh(), $actor);
        app(PaymentService::class)->refundPayment($order->payment->fresh(),$actor);
        $this->assertSame(10,$p->fresh()->point_balance);
        $this->assertEquals(3,$m->fresh()->stock);
        $this->assertSame('cancelled',$order->fresh()->payment_status);
    }
}
