<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const LEGACY_EMAIL = 'admin@watas-pp.test';

    private const SIRIKSA_EMAIL = 'admin@siriksa.test';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $this->renameAdmin(
                self::LEGACY_EMAIL,
                self::SIRIKSA_EMAIL,
                'Administrator WATAS-PP',
                'Administrator SIRIKSA',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::transaction(function (): void {
            $this->renameAdmin(
                self::SIRIKSA_EMAIL,
                self::LEGACY_EMAIL,
                'Administrator SIRIKSA',
                'Administrator WATAS-PP',
            );
        });
    }

    private function renameAdmin(string $sourceEmail, string $targetEmail, string $sourceName, string $targetName): void
    {
        $sourceExists = DB::table('users')->where('email', $sourceEmail)->exists();
        $targetExists = DB::table('users')->where('email', $targetEmail)->exists();

        if ($sourceExists && $targetExists) {
            throw new RuntimeException('Both demo-admin email addresses exist; resolve the duplicate before migrating.');
        }

        if (! $sourceExists) {
            return;
        }

        DB::table('users')->where('email', $sourceEmail)->update(['email' => $targetEmail]);
        DB::table('users')
            ->where('email', $targetEmail)
            ->where('name', $sourceName)
            ->update(['name' => $targetName]);
    }
};
