<?php

namespace App\Traits;

use App\Models\JournalEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Facades\DB;

trait PostsToLedger
{
    public static function bootPostsToLedger(): void
    {
        static::created(function (Model $model): void {
            $model->syncLedgerEntry();
        });

        static::updated(function (Model $model): void {
            if ($model->wasChanged($model->ledgerWatchedAttributes())) {
                $model->syncLedgerEntry();
            }
        });

        static::deleted(function (Model $model): void {
            $model->journalEntry()->delete();
        });
    }

    public function journalEntry(): MorphOne
    {
        return $this->morphOne(JournalEntry::class, 'sourceable');
    }

    public function syncLedgerEntry(): void
    {
        DB::transaction(function (): void {
            $this->journalEntry()->delete();

            if (! $this->shouldPostToLedger()) {
                return;
            }

            $entry = $this->journalEntry()->create([
                'entry_date' => $this->ledgerEntryDate(),
                'description' => $this->ledgerDescription(),
            ]);

            $entry->lines()->create([
                'account_id' => $this->account_id,
                'amount' => $this->ledgerAmount(),
            ]);
        });
    }

    abstract public function shouldPostToLedger(): bool;

    /**
     * @return array<int, string>
     */
    abstract public function ledgerWatchedAttributes(): array;

    abstract public function ledgerEntryDate(): mixed;

    abstract public function ledgerDescription(): string;

    abstract public function ledgerAmount(): float;
}
