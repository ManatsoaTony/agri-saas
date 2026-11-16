<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farms', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('location');
            $t->string('type')->default('maraichage');
            $t->decimal('area', 10, 2)->default(0);
            $t->string('manager_name')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('farm_id')->nullable()->constrained()->nullOnDelete();
            $t->string('role')->default('agent'); // admin | manager | agent
        });

        Schema::create('plots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $t->string('code');
            $t->string('name');
            $t->decimal('area', 10, 2);
            $t->string('location')->nullable();
            $t->string('type')->default('plein champ');
            $t->string('status')->default('disponible');
            $t->timestamps();
            $t->unique(['farm_id', 'code']);
        });

        Schema::create('crops', function (Blueprint $t) {
            $t->id();
            $t->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('unit')->default('kg');
            $t->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $t->foreignId('plot_id')->constrained()->cascadeOnDelete();
            $t->foreignId('crop_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->date('start_date');
            $t->date('expected_end_date');
            $t->string('status')->default('en_cours'); // en_cours | terminee | annulee
            $t->timestamps();
        });

        Schema::create('activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $t->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type');
            $t->date('date');
            $t->text('description')->nullable();
            $t->decimal('cost', 12, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('intrants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('category'); // semence | engrais | phytosanitaire | consommable
            $t->string('unit')->default('kg');
            $t->decimal('quantity', 12, 2)->default(0);
            $t->decimal('min_threshold', 12, 2)->default(0);
            $t->unsignedInteger('pre_harvest_days')->default(0); // délai avant récolte
            $t->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $t->foreignId('intrant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('campaign_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type'); // initial | entree | sortie | consommation | ajustement
            $t->decimal('quantity', 12, 2);
            $t->decimal('balance_after', 12, 2);
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::create('treatments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $t->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $t->foreignId('intrant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->decimal('dose', 12, 2);
            $t->date('applied_at');
            $t->date('safe_harvest_date'); // applied_at + délai avant récolte
            $t->timestamps();
        });

        Schema::create('harvests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $t->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('harvested_at');
            $t->decimal('quantity', 12, 2);
            $t->string('unit')->default('kg');
            $t->string('quality')->default('A');
            $t->timestamps();
        });

        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $t->foreignId('campaign_id')->nullable()->constrained()->nullOnDelete();
            $t->string('category');
            $t->decimal('amount', 12, 2);
            $t->date('date');
            $t->string('description')->nullable();
            $t->timestamps();
        });

        Schema::create('incomes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $t->foreignId('campaign_id')->nullable()->constrained()->nullOnDelete();
            $t->string('source');
            $t->decimal('amount', 12, 2);
            $t->date('date');
            $t->string('description')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['incomes','expenses','harvests','treatments','stock_movements','intrants','activities','campaigns','crops','plots'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('farm_id');
            $t->dropColumn('role');
        });
        Schema::dropIfExists('farms');
    }
};
