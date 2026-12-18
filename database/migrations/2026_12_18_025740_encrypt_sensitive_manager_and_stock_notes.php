<?php

use App\Services\AesGcmEncryption;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farms', function (Blueprint $table) {
            $table->text('manager_name')->nullable()->change();
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->text('note')->nullable()->change();
        });

        $encryption = app(AesGcmEncryption::class);

        DB::table('farms')->whereNotNull('manager_name')->orderBy('id')->each(function ($farm) use ($encryption) {
            if (! $encryption->isEncrypted((string) $farm->manager_name)) {
                DB::table('farms')->where('id', $farm->id)->update([
                    'manager_name' => $encryption->encrypt((string) $farm->manager_name),
                ]);
            }
        });

        DB::table('stock_movements')->whereNotNull('note')->orderBy('id')->each(function ($movement) use ($encryption) {
            if (! $encryption->isEncrypted((string) $movement->note)) {
                DB::table('stock_movements')->where('id', $movement->id)->update([
                    'note' => $encryption->encrypt((string) $movement->note),
                ]);
            }
        });
    }

    public function down(): void
    {
        $encryption = app(AesGcmEncryption::class);

        DB::table('farms')->whereNotNull('manager_name')->orderBy('id')->each(function ($farm) use ($encryption) {
            if ($encryption->isEncrypted((string) $farm->manager_name)) {
                try {
                    DB::table('farms')->where('id', $farm->id)->update([
                        'manager_name' => $encryption->decrypt((string) $farm->manager_name),
                    ]);
                } catch (RuntimeException) {
                    // Les données altérées ne doivent pas être remplacées silencieusement.
                }
            }
        });

        DB::table('stock_movements')->whereNotNull('note')->orderBy('id')->each(function ($movement) use ($encryption) {
            if ($encryption->isEncrypted((string) $movement->note)) {
                try {
                    DB::table('stock_movements')->where('id', $movement->id)->update([
                        'note' => $encryption->decrypt((string) $movement->note),
                    ]);
                } catch (RuntimeException) {
                    // Les données altérées ne doivent pas être remplacées silencieusement.
                }
            }
        });

        Schema::table('farms', function (Blueprint $table) {
            $table->string('manager_name', 255)->nullable()->change();
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->string('note', 255)->nullable()->change();
        });
    }
};
