# Laravel Model States Actions for Filament

![Spatie Laravel Model States Actions](https://raw.githubusercontent.com/Abather/spatie-laravel-model-states-actions/main/art/spatie-laravel-model-states-actions-banner.jpg)

[![Latest Version on Packagist](https://img.shields.io/packagist/v/abather/spatie-laravel-model-states-actions.svg?style=flat-square)](https://packagist.org/packages/abather/spatie-laravel-model-states-actions)
[![Total Downloads](https://img.shields.io/packagist/dt/abather/spatie-laravel-model-states-actions.svg?style=flat-square)](https://packagist.org/packages/abather/spatie-laravel-model-states-actions)
[![Supported Filament versions](https://img.shields.io/badge/filament-4.x%20%7C%205.x-f59e0b.svg?style=flat-square)](https://filamentphp.com)

Display, filter and change the states of [spatie/laravel-model-states](https://spatie.be/docs/laravel-model-states/v2/01-introduction) in Filament:

- **Actions** to change the state from tables and pages. Only the allowed transitions are displayed.
- **Authorization** with your model policies.
- **Forms** to ask for more information before changing the state.
- **Column, entry and select** to display the state with its title, color and icon.
- **Table filter** by state.
- **Notifications** after the state changes, translated into English and Arabic.

![Orders table with the state of each order and its available actions](https://raw.githubusercontent.com/Abather/spatie-laravel-model-states-actions/main/art/table.jpg)

## Requirements

- PHP 8.2+ (8.4+ for Laravel 13)
- Laravel 11.28+, 12 or 13
- Filament 4 or 5

## Installation

Install the package via Composer:

```bash
composer require abather/spatie-laravel-model-states-actions
```

## Usage

Follow the [laravel-model-states documentation](https://spatie.be/docs/laravel-model-states/v2/01-introduction) to create your states, but extend `Abather\SpatieLaravelModelStatesActions\State` in your base state class:

```php
use Abather\SpatieLaravelModelStatesActions\State;
use Spatie\ModelStates\StateConfig;

abstract class OrderState extends State
{
    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Pending::class)
            ->allowTransition(Pending::class, Paid::class)
            ->allowTransition(Pending::class, Canceled::class);
    }
}
```

Then add the state to your resource table:

```php
use Abather\SpatieLaravelModelStatesActions\Services\StateActionsService;
use Abather\SpatieLaravelModelStatesActions\Services\StateFilterService;
use Filament\Tables\Table;

public static function table(Table $table): Table
{
    return $table
        ->columns([
            OrderState::textColumn(),
        ])
        ->filters([
            StateFilterService::make(Order::class)->tableFilter(),
        ])
        ->recordActions([
            ...StateActionsService::make(Order::class)->actions(),
        ]);
}
```

## Actions

`actions()` returns an array of `Filament\Actions\Action` objects, so you can use it anywhere that accepts actions. An action is displayed only when the transition is allowed and the user is [authorized](#authorization).

> `tableActions()` and `tableAction()` are deprecated and will be removed in a future version. Use `actions()` and `action()` instead.

### In a page

```php
use Abather\SpatieLaravelModelStatesActions\Services\StateActionsService;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...StateActionsService::make(Order::class)->actions(),
        ];
    }
}
```

### As a group

Pass the record to display its current state on the group button:

```php
protected function getHeaderActions(): array
{
    return [
        StateActionsService::make(Order::class)->actionsAsGroup($this->record),
    ];
}
```

![Order page with the available actions grouped under the current state](https://raw.githubusercontent.com/Abather/spatie-laravel-model-states-actions/main/art/group.jpg)

### Order

Set `$order` in each state to order the actions. States with the same order keep the order they were registered in.

```php
class Paid extends OrderState
{
    public static int $order = 1;
}
```

### Include or exclude states

Hide a state from all the actions by setting `$exclude_from_actions`:

```php
class Pending extends OrderState
{
    public static bool $exclude_from_actions = true;
}
```

Or change what is displayed in one place:

```php
StateActionsService::make(Order::class)
    ->includeStates(Pending::class)
    ->excludeStates([Paid::class, Canceled::class])
    ->actions();
```

### Form

Override `getActionForm()` to ask the user for more information before changing the state:

```php
use Filament\Forms\Components\Textarea;
use Illuminate\Database\Eloquent\Model;

class Canceled extends OrderState
{
    public static function getActionForm(?Model $record = null): array
    {
        return [
            Textarea::make('reason')->required(),
        ];
    }
}
```

![Cancel action asking for a reason](https://raw.githubusercontent.com/Abather/spatie-laravel-model-states-actions/main/art/form.jpg)

The form data is passed as an array to your [custom transition class](https://spatie.be/docs/laravel-model-states/v2/working-with-transitions/02-custom-transition-classes), after the model:

```php
use Spatie\ModelStates\Transition;

class ToCanceled extends Transition
{
    public function __construct(private Order $order, private array $data = [])
    {
    }

    public function handle(): Order
    {
        $this->order->cancel_reason = $this->data['reason'];
        $this->order->state = new Canceled($this->order);
        $this->order->save();

        return $this->order;
    }
}
```

Register the transition class in the base state class:

```php
->allowTransition(Pending::class, Canceled::class, ToCanceled::class)
```

Keep the default value `$data = []`, because the transition is also created without data to check if the action should be displayed.

If your transition extends `Spatie\ModelStates\DefaultTransition`, the data is passed after `$model`, `$field` and `$newState`.

### Confirmation

Every action asks for confirmation. To disable it, set `$requires_confirmation` to `false` in one state, or in the base state class to disable it for all of them:

```php
class Paid extends OrderState
{
    protected static ?bool $requires_confirmation = false;
}
```

## Authorization

The package checks the model policy before it displays an action or changes the state. The ability name is the state class name in camel case, so `Paid` uses `paid`. Set `$ability` to use another name:

```php
class Canceled extends OrderState
{
    protected static ?string $ability = 'cancel';
}
```

```php
class OrderPolicy
{
    public function cancel(User $user, Order $order): bool
    {
        return $user->id === $order->user_id;
    }
}
```

To skip the policy, set `$skip_authorization` to `true`:

```php
protected static ?bool $skip_authorization = true;
```

The transition itself is always checked using [`canTransitionTo()`](https://spatie.be/docs/laravel-model-states/v2/working-with-transitions/01-configuring-transitions), even if the policy is skipped. Actions are never displayed to guests.

## Displaying the state

In a table:

```php
OrderState::textColumn()
```

In an infolist:

```php
use Filament\Schemas\Schema;

public static function infolist(Schema $schema): Schema
{
    return $schema
        ->components([
            OrderState::textEntry(),
        ]);
}
```

In a form, as a select with all the states:

```php
use Filament\Schemas\Schema;

public static function form(Schema $schema): Schema
{
    return $schema
        ->components([
            OrderState::formSelect(Order::class),
        ]);
}
```

In the header of a page, as a disabled button:

```php
protected function getHeaderActions(): array
{
    return [
        $this->record->state->display(),
    ];
}
```

Pass `without_icon: true` to `textColumn()`, `textEntry()` or `display()` to hide the icon.

### Color and icon

```php
class Canceled extends OrderState
{
    protected static ?string $color = 'danger';

    protected static ?string $icon = 'heroicon-o-x-circle';
}
```

See the Filament documentation about [colors](https://filamentphp.com/docs/5.x/styling/colors) and [icons](https://filamentphp.com/docs/5.x/styling/icons).

### Title and label

Each state has a `title` to display it, like "Paid", and a `label` for its action button, like "Pay". Both use the class name by default. To change or translate them, create `lang/en/states.php`:

```php
return [
    'Paid' => [
        'title' => 'Paid',
        'label' => 'Pay',
    ],
];
```

## Filters

Add a state filter to your table:

```php
StateFilterService::make(Order::class)->tableFilter()
```

Hide a state from the filter by setting `$exclude_from_filters`:

```php
class Canceled extends OrderState
{
    public static bool $exclude_from_filters = true;
}
```

## Using another field

The package expects the state in a field called `state`. If you use another one, pass it to the services and methods:

```php
StateActionsService::make(Order::class, 'importance')->actions();
StateFilterService::make(Order::class, 'importance')->tableFilter();

ImportanceState::textColumn('importance');
ImportanceState::textEntry('importance');
ImportanceState::formSelect(Order::class, 'importance');
```

For the methods of the state, you can set `$state_key` in the base state class instead of passing the field every time:

```php
abstract class ImportanceState extends State
{
    public static string $state_key = 'importance';
}
```

## Notifications

A success notification is sent after the state changes:

![Notification displayed after the state changed to Paid](https://raw.githubusercontent.com/Abather/spatie-laravel-model-states-actions/main/art/notification.jpg)

Customize it in the state:

```php
class Paid extends OrderState
{
    protected static ?string $success_notification_title = 'Order paid!';

    protected static ?string $success_notification_body = 'The order is ready to be shipped.';
}
```

If you need a translation, override the methods instead:

```php
class Paid extends OrderState
{
    public static function successNotificationTitle(): ?string
    {
        return __('orders.notifications.paid', ['state' => static::title()]);
    }
}
```

Or disable it:

```php
protected static ?bool $send_notification = false;
```

## Refreshing the page

After the state changes, the Livewire component is refreshed. Tables, `textEntry()` and `actionsAsGroup()` display the new state without it. It is only needed when your header actions read the current state while they are built, like `$this->record->state->display()`.

If you don't need it, save the extra request by disabling it in the state, or in the base state class for all of them:

```php
protected static ?bool $refresh_component = false;
```

## Testing

```bash
composer test
```

## Changelog

See [CHANGELOG](CHANGELOG.md) for what has changed recently.

## Contributing

Pull requests are welcome. Please add a test for your change and run `composer test` before you open one.

## Security Vulnerabilities

Please report vulnerabilities privately, as described in [our security policy](https://github.com/Abather/spatie-laravel-model-states-actions/security/policy).

## Credits

- [Mohammed Aljuraysh](https://github.com/Abather)
- [All Contributors](https://github.com/Abather/spatie-laravel-model-states-actions/graphs/contributors)

## License

The MIT License (MIT). See [License File](LICENSE.md) for more information.
