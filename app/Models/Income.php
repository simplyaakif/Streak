<?php

    namespace App\Models;

    use App\Traits\PostsToLedger;
    use Staudenmeir\EloquentHasManyDeep\HasRelationships;
    use Carbon\Carbon;
    use Illuminate\Database\Eloquent\Factories\HasFactory;
    use Illuminate\Database\Eloquent\Model;

    class Income extends Model {
        use HasRelationships;

        use HasFactory;
        use PostsToLedger;

        protected $guarded = [];
        public const Types
            = [
                '0' => 'Student Fine/Penalty',
                '1' => 'Evaluation',
                '2' => 'Misc',
                '3' => 'Cheque',
                '4' => 'Talktime',

            ];

        public function transaction()
        {
            return $this->morphOne(Transaction::class, 'transactionable');
        }

        public function getIncomeTypeAttribute()
        {
            return static::Types[$this->attributes['type']];
        }

        public function getPaidDateAttribute($value)
        {
            return Carbon::parse($this->attributes['created_at'])->format('d-m-Y');
        }

        public function user()
        {
            return $this->belongsTo(User::class);
        }

        public function account()
        {
            return $this->belongsTo(Account::class);
        }

        public function shouldPostToLedger(): bool
        {
            return (bool) $this->account_id;
        }

        public function ledgerWatchedAttributes(): array
        {
            return ['amount', 'account_id'];
        }

        public function ledgerEntryDate(): mixed
        {
            return $this->paid_on ?? $this->created_at ?? now();
        }

        public function ledgerDescription(): string
        {
            $type = static::Types[$this->type] ?? $this->type;

            return "Income: {$type}";
        }

        public function ledgerAmount(): float
        {
            return (float) $this->amount;
        }

    }
