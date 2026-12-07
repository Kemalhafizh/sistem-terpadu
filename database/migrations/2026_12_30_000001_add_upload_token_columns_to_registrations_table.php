<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('registrations')) {
            return;
        }

        Schema::table('registrations', function (Blueprint $table): void {
            if (! Schema::hasColumn('registrations', 'upload_token_hash')) {
                $table->string('upload_token_hash', 64)->nullable()->after('registration_number');
            }
            if (! Schema::hasColumn('registrations', 'upload_token_expires_at')) {
                $table->timestamp('upload_token_expires_at')->nullable()->after('upload_token_hash');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('registrations')) {
            return;
        }

        Schema::table('registrations', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('registrations', 'upload_token_hash') ? 'upload_token_hash' : null,
                Schema::hasColumn('registrations', 'upload_token_expires_at') ? 'upload_token_expires_at' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
