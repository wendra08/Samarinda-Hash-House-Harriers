<?php

namespace Tests\Feature;

use App\Models\Merchandise;
use App\Models\Participant;
use App\Models\PointTransaction;
use App\Models\User;
use App\Services\MerchandiseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MerchandiseSizeStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_per_size_stock_decrements_blocks_empty_size_and_restores_on_cancel(): void
    {
        $user = User::factory()->create(['role' => 'participant', 'is_active' => true]);
        $participant = Participant::factory()->create(['user_id' => $user->id]);

        $jersey = Merchandise::create([
            'name' => 'Jersey SH3 Borneo Edition',
            'price' => 150000,
            'size_options' => ['S', 'M', 'L'],
            'size_stocks' => ['S' => 2, 'M' => 5, 'L' => 0],
            'stock' => 7,
            'status' => 'available',
        ]);

        // Verify API exposes size_stocks and auto 1 point = Rp 1.000 (150 points)
        $this->getJson('/api/v1/merchandise/' . $jersey->id)
            ->assertOk()
            ->assertJsonPath('data.has_size_stocks', true)
            ->assertJsonPath('data.size_stocks.S', 2)
            ->assertJsonPath('data.size_stocks.M', 5)
            ->assertJsonPath('data.size_stocks.L', 0)
            ->assertJsonPath('data.points_required', 150)
            ->assertJsonPath('data.price_after_points', 0);

        $service = app(MerchandiseService::class);

        // Ordering out-of-stock size L must fail even when total stock = 7
        try {
            $service->createOrder($jersey, [
                'participant_id' => $participant->id,
                'customer_name' => $participant->name,
                'customer_contact' => '08123456789',
                'size' => 'L',
                'quantity' => 1,
            ]);
            $this->fail('Expected ValidationException for out-of-stock size L.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('quantity', $e->errors());
        }

        // Order size S qty 2 -> size S becomes 0, total stock becomes 5
        $order = $service->createOrder($jersey, [
            'participant_id' => $participant->id,
            'customer_name' => $participant->name,
            'customer_contact' => '08123456789',
            'size' => 'S',
            'quantity' => 2,
        ]);

        $jersey->refresh();
        $this->assertSame(0, $jersey->stockForSize('S'));
        $this->assertSame(5, $jersey->stockForSize('M'));
        $this->assertSame(5, $jersey->stock);

        // Cancel order -> size S restored to 2, total stock restored to 7
        $service->cancelOrder($order);
        $jersey->refresh();
        $this->assertSame(2, $jersey->stockForSize('S'));
        $this->assertSame(7, $jersey->stock);
    }

    public function test_merchandise_can_be_bought_with_points_at_1000_rupiah_per_point(): void
    {
        $user = User::factory()->create(['role' => 'participant', 'is_active' => true]);
        $participant = Participant::factory()->create([
            'user_id' => $user->id,
            'point_balance' => 300,
        ]);
        PointTransaction::create([
            'participant_id' => $participant->id,
            'type' => 'EARN',
            'amount' => 300,
            'reward_category' => 'member',
            'source_type' => 'manual',
            'source_id' => 1,
            'note' => 'Seed points',
        ]);

        $shirt = Merchandise::create([
            'name' => 'Kaos Hasher',
            'price' => 125000,
            'size_options' => ['M', 'L'],
            'size_stocks' => ['M' => 3, 'L' => 2],
            'stock' => 5,
            'status' => 'available',
        ]);

        $order = app(MerchandiseService::class)->createOrder($shirt, [
            'participant_id' => $participant->id,
            'customer_name' => $participant->name,
            'customer_contact' => '08123456789',
            'size' => 'M',
            'quantity' => 2,
            'use_points' => true,
        ]);

        $this->assertSame(250, (int) $order->points_used);
        $this->assertSame(0.0, (float) $order->total_price);
        $this->assertSame('paid', $order->payment_status);

        $shirt->refresh();
        $this->assertSame(1, $shirt->stockForSize('M'));
        $this->assertSame(3, $shirt->stock);
    }
}
