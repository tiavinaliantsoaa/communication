<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('it_tickets') && ! Schema::hasColumn('it_tickets', 'entreprise')) {
            Schema::table('it_tickets', function (Blueprint $table) {
                $table->string('entreprise', 40)->nullable()->after('titre');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('it_tickets') && Schema::hasColumn('it_tickets', 'entreprise')) {
            Schema::table('it_tickets', function (Blueprint $table) {
                $table->dropColumn('entreprise');
            });
        }
    }
};
