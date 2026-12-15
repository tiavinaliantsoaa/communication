<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('role')->constrained('roles')->nullOnDelete();
        });

        $roles = DB::table('roles')->pluck('id', 'slug');
        foreach ($roles as $slug => $id) {
            DB::table('users')->where('role', $slug)->update(['role_id' => $id]);
        }

        if (! Schema::hasTable('ecole_etudiants')) {
            return;
        }

        $parentRoleId = $roles['parent'] ?? null;
        $studentRoleId = $roles['etudiant'] ?? null;
        $studentIds = DB::table('ecole_etudiants')->whereNotNull('user_id')->pluck('user_id')->unique()->filter();
        $parentIds = DB::table('ecole_etudiants')->whereNotNull('parent_user_id')->pluck('parent_user_id')->unique()->filter()->diff($studentIds);

        if ($parentRoleId && $parentIds->isNotEmpty()) {
            DB::table('users')
                ->whereIn('id', $parentIds)
                ->whereIn('role', ['parent', 'etudiant', 'responsable_communication'])
                ->update([
                    'role' => 'parent',
                    'role_id' => $parentRoleId,
                ]);
        }

        if ($studentRoleId && $studentIds->isNotEmpty()) {
            DB::table('users')->whereIn('id', $studentIds)->update([
                'role' => 'etudiant',
                'role_id' => $studentRoleId,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
        });
    }
};
