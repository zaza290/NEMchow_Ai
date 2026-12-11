<?php

namespace Tests\Unit;

use App\Services\PrivateOrderLookup;
use Illuminate\Support\Collection;
use Mockery;
use Tests\TestCase;

class PrivateOrderLookupTest extends TestCase
{
    public function test_order_lookup_uses_only_the_authenticated_users_orders_relation(): void
    {
        $orders = (object) ['result' => [(object) ['order_number' => 'TEST-1']]];
        $query = Mockery::mock();
        $query->shouldReceive('with')->once()->with('store:id,name')->andReturnSelf();
        $query->shouldReceive('latest')->once()->andReturnSelf();
        $query->shouldReceive('limit')->once()->with(3)->andReturnSelf();
        $query->shouldReceive('get')->once()->andReturn(new Collection($orders->result));
        $user = Mockery::mock();
        $user->shouldReceive('orders')->once()->andReturn($query);

        $this->assertSame($orders->result, app(PrivateOrderLookup::class)->recentFor($user));
        $this->assertSame([], app(PrivateOrderLookup::class)->recentFor(null));
    }
}
