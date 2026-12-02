<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Safely drop Attendance, Leave, and Payroll tables in reverse FK order
     * without affecting Staff, Roster, Sales, Batch, or Audit tables.
     */
    public function up(): void
    {
        Schema::dropIfExists('payroll_lines');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('salary_advances');
        Schema::dropIfExists('salary_profiles');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('attendances');
    }

    public function down(): void
    {
        // Intentionally left empty: Attendance, Leave, and Payroll modules were decommissioned.
    }
};
