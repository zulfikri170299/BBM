<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PERSONEL_REFERENCES = [
        'riwayat_transfer_saldo_personels' => ['personel_id'],
        'riwayat_transfer_antar_personels' => ['sender_id', 'receiver_id'],
        'riwayat_topups' => ['personel_id'],
    ];

    public function up(): void
    {
        $this->updateDeletePolicy(true);
    }

    public function down(): void
    {
        if (DB::table('riwayat_transfer_antar_personels')->whereNull('sender_id')->exists()) {
            throw new RuntimeException('Rollback dibatalkan karena ada riwayat transfer dengan personel pengirim yang sudah dihapus.');
        }

        $this->updateDeletePolicy(false);
    }

    private function updateDeletePolicy(bool $preserveHistory): void
    {
        foreach (self::PERSONEL_REFERENCES as $name => $columns) {
            Schema::table($name, function (Blueprint $table) use ($columns, $preserveHistory) {
                foreach ($columns as $column) {
                    $table->dropForeign([$column]);
                    $table->foreignId($column)->nullable($preserveHistory || $column !== 'sender_id')->change();
                    $table->foreign($column)->references('id')->on('personels')
                        ->onDelete($preserveHistory ? 'set null' : 'cascade');
                }
            });
        }
    }
};
