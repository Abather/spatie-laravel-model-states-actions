<?php

namespace Abather\SpatieLaravelModelStatesActions\Services;

use Filament\Actions\ActionGroup;

class StateActionsService extends _BaseService
{
    /**
     * @deprecated Use `actions()` instead, it will be removed in a future version.
     */
    public function tableActions(): array
    {
        return $this->actions();
    }

    public function actions(): array
    {
        return array_map(fn ($state) => $state::action($this->user, $this->field), $this->getOrderedStates());
    }

    //States with the same order will keep the order they were registered in.

    private function getOrderedStates(): array
    {
        return collect($this->getStates())
            ->filter(fn ($state) => $state::includeToActions() || in_array($state, $this->include_states))
            ->sortBy(fn ($state) => $state::order())
            ->values()
            ->all();
    }

    public function actionsAsGroup($record = null, $button = true): ActionGroup
    {
        return ActionGroup::make(
            $this->actions()
        )
            ->when($button, function ($component) {
                $component->button();
            })
            ->when($record?->{$this->field}, function ($component) use ($record) {
                $component->color(fn () => $record->{$this->field}->color())
                    ->label(fn () => $record->{$this->field}->title())
                    ->icon(fn () => $record->{$this->field}->icon());
            });
    }
}
