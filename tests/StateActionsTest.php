<?php

use Abather\SpatieLaravelModelStatesActions\Services\ChangStateService;
use Abather\SpatieLaravelModelStatesActions\Services\StateActionsService;
use Abather\SpatieLaravelModelStatesActions\Services\StateFilterService;
use Abather\SpatieLaravelModelStatesActions\Tests\Fixtures\Canceled;
use Abather\SpatieLaravelModelStatesActions\Tests\Fixtures\Order;
use Abather\SpatieLaravelModelStatesActions\Tests\Fixtures\OrdersTable;
use Abather\SpatieLaravelModelStatesActions\Tests\Fixtures\Paid;
use Abather\SpatieLaravelModelStatesActions\Tests\Fixtures\Pending;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

function login(bool $allowed = true): User
{
    Gate::define('paid', fn () => $allowed);
    test()->actingAs($user = (new User)->forceFill(['id' => 1]));

    return $user;
}

function order(?string $state = Pending::class): Order
{
    return Order::create(['state' => $state]);
}

function names(array $actions): array
{
    return array_map(fn ($action) => $action->getName(), $actions);
}

it('orders the actions and keeps the registration order for equal orders', function () {
    login();
    $service = StateActionsService::make(Order::class);

    expect(names($service->actions()))->toBe(['Pending', 'Paid', 'Shipped', 'Canceled'])
        ->and(names($service->tableActions()))->toBe(['Pending', 'Paid', 'Shipped', 'Canceled']);
});

it('excludes states from the actions', function () {
    login();

    expect(names(StateActionsService::make(Order::class)->excludeStates(Paid::class)->actions()))
        ->toBe(['Pending', 'Shipped', 'Canceled']);
});

it('displays the title of the current state in the group', function () {
    login();

    expect(StateActionsService::make(Order::class)->actionsAsGroup(order())->getLabel())->toBe('Pending');
});

it('builds the group when the state is null', function () {
    login();

    expect(StateActionsService::make(Order::class)->actionsAsGroup(order(null))->getActions())->toHaveCount(4);
});

it('authorizes by transition and ability', function () {
    $user = login();

    expect(Paid::isAuthorized($user, order()))->toBeTrue()
        ->and(Paid::isAuthorized($user, order(Canceled::class)))->toBeFalse()
        ->and(Paid::isAuthorized(login(allowed: false), order()))->toBeFalse();
});

it('denies when the state is null or there is no user', function () {
    expect(Paid::isAuthorized(login(), order(null)))->toBeFalse()
        ->and(Paid::isAuthorized(null, order()))->toBeFalse()
        ->and(Canceled::isAuthorized(null, order()))->toBeFalse();
});

it('aborts when there is no user', function () {
    ChangStateService::make(order())->to(Paid::class);
})->throws(HttpException::class);

it('aborts when the state is null', function () {
    ChangStateService::make(order(null), login())->to(Paid::class);
})->throws(HttpException::class);

it('changes the state and sends the notification', function () {
    $order = order();
    Paid::transferToMe($order, login());

    expect($order->fresh()->state)->toBeInstanceOf(Paid::class);
    Notification::assertNotified('State changed to Paid.');
});

it('passes the form data to the transition from the table', function () {
    login();
    $order = order();

    Livewire::test(OrdersTable::class)
        ->callAction(TestAction::make('Canceled')->table($order), ['reason' => 'Out of stock'])
        ->assertHasNoFormErrors();

    expect($order->fresh())
        ->state->toBeInstanceOf(Canceled::class)
        ->reason->toBe('Out of stock');
});

it('refreshes the component unless it is disabled in the state', function () {
    login();
    $refresh = '$wire.$refresh()';

    $paid = Livewire::test(OrdersTable::class)
        ->callAction(TestAction::make('Paid')->table(order()));
    $canceled = Livewire::test(OrdersTable::class)
        ->callAction(TestAction::make('Canceled')->table(order()), ['reason' => 'Out of stock']);

    expect(json_encode($paid->effects['xjs'] ?? []))->toContain($refresh)
        ->and(json_encode($canceled->effects['xjs'] ?? []))->not->toContain($refresh);
});

it('renders the table for records without a state', function () {
    login();
    $order = order(null);

    Livewire::test(OrdersTable::class)->assertActionHidden(TestAction::make('Paid')->table($order));
});

it('uses the stored values as filter options', function () {
    expect(StateFilterService::make(Order::class)->tableFilter()->getOptions())
        ->toHaveCount(4)
        ->toHaveKey(Paid::getMorphClass(), 'Paid');
});
