<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Facades\DB;

class Transfer extends Model
{
    /** @use HasFactory<\Database\Factories\TransferFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'transferred_on' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Transfer $transfer): void {
            DB::transaction(function () use ($transfer): void {
                $entry = $transfer->journalEntry()->create([
                    'entry_date' => $transfer->transferred_on,
                    'description' => $transfer->note ?? 'Transfer between accounts',
                    'created_by' => $transfer->created_by,
                ]);

                $entry->lines()->createMany([
                    ['account_id' => $transfer->from_account_id, 'amount' => -$transfer->amount],
                    ['account_id' => $transfer->to_account_id, 'amount' => $transfer->amount],
                ]);
            });
        });
    }

    public function fromAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'from_account_id');
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function journalEntry(): MorphOne
    {
        return $this->morphOne(JournalEntry::class, 'sourceable');
    }
}
