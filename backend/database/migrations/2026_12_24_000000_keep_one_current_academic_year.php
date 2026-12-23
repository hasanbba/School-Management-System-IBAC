<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Earlier versions allowed several academic years to be marked current.
     * Keep the most recently added one and clear the flag on the rest.
     */
    public function up(): void
    {
        $keep = DB::table('academic_years')->where('is_current', true)->max('id');

        if ($keep !== null) {
            DB::table('academic_years')->where('is_current', true)->where('id', '!=', $keep)->update(['is_current' => false]);
        }
    }

    public function down(): void
    {
        // The cleared flags cannot be restored.
    }
};
