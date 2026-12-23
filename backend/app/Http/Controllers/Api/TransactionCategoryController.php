<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TransactionCategoryController extends Controller
{
    public function index()
    {
        return response()->json(['data' => TransactionCategory::orderBy('type')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $data = $request->validate([
            'type' => ['required', Rule::in(['income', 'expense'])],
            'name' => ['required', 'string', 'max:100', Rule::unique('transaction_categories', 'name')->where(fn ($query) => $query->where('type', $request->input('type')))],
        ]);

        return response()->json(TransactionCategory::create($data)->fresh(), 201);
    }

    public function update(Request $request, TransactionCategory $transactionCategory)
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $data = $request->validate([
            'type' => ['required', Rule::in(['income', 'expense'])],
            'name' => ['required', 'string', 'max:100', Rule::unique('transaction_categories', 'name')->where(fn ($query) => $query->where('type', $request->input('type')))->ignore($transactionCategory->id)],
        ]);

        DB::transaction(function () use ($transactionCategory, $data): void {
            $oldType = $transactionCategory->type;
            $oldName = $transactionCategory->name;
            $transactions = Transaction::where('type', $oldType)->where('category', $oldName)->get();
            Transaction::where('type', $oldType)->where('category', $oldName)->update(['type' => $data['type'], 'category' => $data['name']]);
            foreach ($transactions as $transaction) {
                ActivityLogger::recordSnapshot('updated', 'Transaction', $transaction->id, $transaction->title, [
                    'old' => ['type' => $oldType, 'category' => $oldName],
                    'new' => ['type' => $data['type'], 'category' => $data['name']],
                ]);
            }
            $transactionCategory->update($data);
        });

        return response()->json($transactionCategory->fresh());
    }

    public function archive(TransactionCategory $transactionCategory)
    {
        $transactionCategory->update(['is_active' => false]);

        return response()->json($transactionCategory->fresh());
    }

    public function restore(TransactionCategory $transactionCategory)
    {
        $transactionCategory->update(['is_active' => true]);

        return response()->json($transactionCategory->fresh());
    }
}
