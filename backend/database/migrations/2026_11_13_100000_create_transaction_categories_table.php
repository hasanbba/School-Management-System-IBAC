<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_categories', function (Blueprint $table) {
            $table->id();
            $table->string('type', 16);
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['type', 'name']);
        });

        $now = now();
        $categories = [];
        foreach (DB::table('transactions')->select('type', 'category')->distinct()->get() as $row) {
            $type = strtolower(trim((string) $row->type));
            $name = trim((string) $row->category);
            if (in_array($type, ['income', 'expense'], true) && $name !== '') {
                $categories[] = ['type' => $type, 'name' => $name, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
            }
        }

        foreach ([
            'income' => ['Tuition fee', 'Admission fee', 'Exam fee', 'Donation', 'Grant', 'Other income'],
            'expense' => ['Salary', 'Utilities', 'Rent', 'Supplies', 'Maintenance', 'Transport', 'Other expense'],
        ] as $type => $names) {
            foreach ($names as $name) {
                $categories[] = ['type' => $type, 'name' => $name, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
            }
        }

        foreach (array_chunk($categories, 100) as $chunk) {
            DB::table('transaction_categories')->insertOrIgnore($chunk);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_categories');
    }
};
