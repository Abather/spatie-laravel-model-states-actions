# Changelog

## v3.0.0
- **breaking:** require php `^8.2` and Laravel `^11.28`, the same versions that Filament v4 and v5 need.
- **breaking:** the data of `getActionForm()` is now passed as an array to the transition class, before it was ignored. if your transition has other parameters after the model check that they accept it.
- **breaking:** remove `notificationAbility()`, `$notification_ability`, the facade, the `SpatieLaravelModelStatesActions` class and the config file, none of them were used.
- deprecate `tableAction()` and `tableActions()`, use `action()` and `actions()` instead. they still work, but they will be removed in a future version. if you override `tableAction()` in your states override `action()` instead, because the package doesn't call `tableAction()` anymore.
- add `$refresh_component` to the state, set it to `false` to disable refreshing the Livewire component after the state changed.
- add `data()` to `ChangStateService` to pass data to the transition class.
- fix the order of the actions when more than one state have the same `$order`.
- fix the label of `actionsAsGroup($record)` to display the `title()` of the current state instead of its `label()`.
- fix the errors when the state of the record is null or there is no logged in user, the action will be hidden.
- change the default notification title to `State changed to :state.`.
- use `schema()` instead of the deprecated `form()` in the actions.

## v2.1.1
- send a success notification when the state changed, you can disable or customize it for each state.
- refresh the Livewire component after the state changed from a page action.

## v2.1.0
- support states that define `$name`, states are now resolved back to their class names before they are used, and the options of `formSelect()`, `formSelectWithAuth()` and `tableFilter()` are keyed by the stored value.
- pass the field to the actions, so `StateActionsService::make(Order::class, 'importance')` will authorize and change the right field without overriding `$state_key`.
- `tableFilter()` uses the field that passed to the service instead of always using `state`.
- fix `includeToFilters()` to depend on `excludeFromFilters()` instead of `excludeFromActions()`.
- add the missing `$label` parameter to `formSelect()`.

## v2.0.1
- support Laravel 13 and Filament v5.
- allow newer `laravel/pint` and `nunomaduro/collision` versions.

## v2.0.0
- support Filament v4, the table actions and the page actions are unified, so `tableAction()` returns `Filament\Actions\Action` as well.
- use `formatStateUsing()` instead of `state()` in `textColumn()` and `textEntry()`.
- require php `^8.1` and add `filament/filament` to the required packages.

## v1.0.9
- support Laravel 12.

## v1.0.8
- add `formSelectWithAuth`.

## v1.0.7:
- add icons to `TextEntry` and `TextColumn`.
- add the ability to display the state without icon by passing `true` with functions `textEntry(without_icon: true)`, `textColumn(without_icon: true)`, and `display(without_icon: true)`
- add action group so you can group the actions and display current state as label.

### v1.0.6:
- include table filters `StateFilterService::make(static::getModel())->tableFilter()`.
- prevent State from shown in actions even if the authorization disabled based on `canTransitionTo()` method.