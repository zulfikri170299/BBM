<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->renameRole('kasubbag', 'pimpinan');
    }

    public function down(): void
    {
        $this->renameRole('pimpinan', 'kasubbag');
    }

    private function renameRole(string $old, string $new): void
    {
        $roles = ['super_admin', $new, 'admin_satker', 'petugas_bbm', 'personel'];

        Schema::table('users', function (Blueprint $table) use ($roles, $old) {
            $table->enum('role', [...$roles, $old])->default('personel')->change();
        });

        DB::table('users')->where('role', $old)->update(['role' => $new]);

        Schema::table('users', function (Blueprint $table) use ($roles) {
            $table->enum('role', $roles)->default('personel')->change();
        });
    }
};
