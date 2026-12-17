<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        // Seal existing allocation runs.
        DB::table('allocation_run_seals')->insertUsing(
            ['allocation_run_id'],
            DB::table('allocation_runs')
                ->select('id')
                ->whereNotIn('id', function ($query) {
                    $query->select('allocation_run_id')
                        ->from('allocation_run_seals');
                })
        );

        if ($driver === 'mysql') {
            DB::unprepared("
            CREATE TRIGGER allocations_prevent_sealed_insert
            BEFORE INSERT ON allocations
            FOR EACH ROW
            BEGIN
                IF EXISTS (
                    SELECT 1 FROM allocation_run_seals
                    WHERE allocation_run_id = NEW.allocation_run_id
                ) THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Allocation run is sealed';
                END IF;
            END
        ");
        } elseif ($driver === 'sqlite') {
            DB::unprepared("
            CREATE TRIGGER allocations_prevent_sealed_insert
            BEFORE INSERT ON allocations
            FOR EACH ROW
            WHEN EXISTS (
                SELECT 1 FROM allocation_run_seals
                WHERE allocation_run_id = NEW.allocation_run_id
            )
            BEGIN
                SELECT RAISE(ABORT, 'Allocation run is sealed');
            END
        ");
        } else {
            throw new \RuntimeException('Unsupported database driver.');
        }

        foreach (['UPDATE', 'DELETE'] as $operation) {
            $trigger = 'allocation_run_seals_prevent_' . strtolower($operation);

            if ($driver === 'mysql') {
                DB::unprepared("
                CREATE TRIGGER {$trigger}
                BEFORE {$operation} ON allocation_run_seals
                FOR EACH ROW
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Allocation seals are immutable'
            ");
            } else {
                DB::unprepared("
                CREATE TRIGGER {$trigger}
                BEFORE {$operation} ON allocation_run_seals
                FOR EACH ROW
                BEGIN
                    SELECT RAISE(ABORT, 'Allocation seals are immutable');
                END
            ");
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS allocations_prevent_sealed_insert');

        DB::unprepared('DROP TRIGGER IF EXISTS allocation_run_seals_prevent_update');

        DB::unprepared('DROP TRIGGER IF EXISTS allocation_run_seals_prevent_delete');
    }
};
