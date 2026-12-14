<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('mcp_insights.database.connection'));

        $schema->create(config('mcp_insights.database.table', 'mcp_insights'), function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('type', 16)->index();
            $table->string('site')->nullable();
            $table->string('client_key', 32)->nullable()->index();
            $table->string('occurred_at', 40)->index();
            $table->longText('payload');
        });
    }

    public function down(): void
    {
        Schema::connection(config('mcp_insights.database.connection'))
            ->dropIfExists(config('mcp_insights.database.table', 'mcp_insights'));
    }
};
