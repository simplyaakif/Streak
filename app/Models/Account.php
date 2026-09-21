<?php

    namespace App\Models;

    use Carbon\CarbonInterface;
    use Illuminate\Database\Eloquent\Factories\HasFactory;
    use Illuminate\Database\Eloquent\Model;
    use Illuminate\Database\Eloquent\Relations\HasMany;

    class Account extends Model {

        use HasFactory;

        protected $guarded = [];

        public const TYPES
            = [
                'cash'   => 'Cash',
                'bank'   => 'Bank',
                'wallet' => 'Mobile Wallet',
            ];

        public function journalLines(): HasMany
        {
            return $this->hasMany(JournalLine::class);
        }

        public function transfersOut(): HasMany
        {
            return $this->hasMany(Transfer::class, 'from_account_id');
        }

        public function transfersIn(): HasMany
        {
            return $this->hasMany(Transfer::class, 'to_account_id');
        }

        public function getTypeHumanAttribute(): string
        {
            return static::TYPES[$this->attributes['type']] ?? $this->attributes['type'];
        }

        public function getCurrentBalanceAttribute(): float
        {
            return (float) $this->amount + (float) $this->journalLines()->sum('amount');
        }

        public function balanceAsOf(CarbonInterface|string $date): float
        {
            $lines = $this->journalLines()
                ->whereHas('journalEntry', fn ($query) => $query->whereDate('entry_date', '<=', $date))
                ->sum('amount');

            return (float) $this->amount + (float) $lines;
        }
    }
