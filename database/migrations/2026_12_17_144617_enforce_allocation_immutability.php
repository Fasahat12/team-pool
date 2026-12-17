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

        foreach (['allocation_runs', 'allocations'] as $table) {
            foreach (['UPDATE', 'DELETE'] as $operation) {
                $trigger = $table . '_prevent_' . strtolower($operation);

                if ($driver === 'mysql') {
                    DB::unprepared("
                    CREATE TRIGGER {$trigger}
                    BEFORE {$operation} ON {$table}
                    FOR EACH ROW
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Allocation records are immutable'
                ");
                } elseif ($driver === 'sqlite') {
                    DB::unprepared("
                    CREATE TRIGGER {$trigger}
                    BEFORE {$operation} ON {$table}
                    FOR EACH ROW
                    BEGIN
                        SELECT RAISE(ABORT, 'Allocation records are immutable');
                    END
                ");
                } else {
                    throw new \RuntimeException(
                        'Unsupported database driver.'
                    );
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['allocation_runs', 'allocations'] as $table) {
            foreach (['UPDATE', 'DELETE'] as $operation) {
                $trigger = $table . '_prevent_' . strtolower($operation);

                DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
            }
        }
    }
};
