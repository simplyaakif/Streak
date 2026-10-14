<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The account that receives MCP access when the table is created.
     */
    private const OWNER_EMAIL = 'simply.aakif@gmail.com';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('mcp_accesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('is_enabled')->default(true);
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        $ownerId = DB::table('users')->where('email', self::OWNER_EMAIL)->value('id');

        if ($ownerId) {
            DB::table('mcp_accesses')->insert([
                'user_id' => $ownerId,
                'is_enabled' => true,
                'granted_by' => $ownerId,
                'notes' => 'Owner',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mcp_accesses');
    }
};
