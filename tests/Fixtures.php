<?php

namespace Abather\SpatieLaravelModelStatesActions\Tests\Fixtures;

use Abather\SpatieLaravelModelStatesActions\Services\StateActionsService;
use Abather\SpatieLaravelModelStatesActions\State;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;
use Spatie\ModelStates\HasStates;
use Spatie\ModelStates\StateConfig;
use Spatie\ModelStates\Transition;

class Order extends Model
{
    use HasStates;

    protected $guarded = [];

    protected $casts = ['state' => OrderState::class];
}

abstract class OrderState extends State
{
    public static function config(): StateConfig
    {
        return parent::config()
            ->registerState([Pending::class, Shipped::class, Paid::class, Canceled::class])
            ->allowTransition(Pending::class, Paid::class)
            ->allowTransition(Pending::class, Canceled::class, ToCanceled::class)
            ->allowTransition(Paid::class, Shipped::class);
    }
}

class Pending extends OrderState
{
    public static function label(): string
    {
        return 'Reopen';
    }
}

class Shipped extends OrderState
{
    public static int $order = 2;
}

class Paid extends OrderState {}

class Canceled extends OrderState
{
    public static int $order = 3;

    protected static ?bool $refresh_component = false;

    protected static ?bool $skip_authorization = true;

    public static function getActionForm(?Model $record = null): array
    {
        return [TextInput::make('reason')->required()];
    }
}

class ToCanceled extends Transition
{
    public function __construct(private Order $order, private array $data = []) {}

    public function handle(): Order
    {
        $this->order->reason = $this->data['reason'] ?? null;
        $this->order->state = new Canceled($this->order);
        $this->order->save();

        return $this->order;
    }
}

class OrdersTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query())
            ->columns([OrderState::textColumn()])
            ->recordActions(StateActionsService::make(Order::class)->actions());
    }

    public function render(): string
    {
        return '<div>{{ $this->table }}</div>';
    }
}
