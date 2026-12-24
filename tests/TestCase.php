<?php

namespace Abather\SpatieLaravelModelStatesActions\Tests;

use Abather\SpatieLaravelModelStatesActions\SpatieLaravelModelStatesActionsServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected $enablesPackageDiscoveries = true;

    protected function getPackageProviders($app)
    {
        return [
            SpatieLaravelModelStatesActionsServiceProvider::class,
        ];
    }

    public function getEnvironmentSetUp($app)
    {
        config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        config()->set('database.default', 'testing');
    }

    protected function defineDatabaseMigrations()
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('state')->nullable();
            $table->string('reason')->nullable();
            $table->timestamps();
        });
    }
}
