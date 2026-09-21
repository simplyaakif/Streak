<?php

    namespace App\Models;

    use App\Traits\PostsToLedger;
    use Auth;
    use Carbon\Carbon;
    use Illuminate\Database\Eloquent\Factories\HasFactory;
    use Illuminate\Database\Eloquent\Model;

    class Expense extends Model {

        use HasFactory;
        use PostsToLedger;
        protected $guarded = [];
        protected $casts=[
            'is_paid'=>'boolean',
        ];
        public const types
            = [
                '0' => 'Rent',
                '1' => 'Salary',
                '2' => 'Utility Bill',
                '3' => 'Photostat/Printing',
                '4' => 'Print Marketing',
                '5' => 'Misc',

            ];

        public function transaction()
        {
            return $this->morphOne(Transaction::class,'transactionable');
        }

//        public function getPaidByAttribute($value)
//        {
//            return $value ? User::findOrFail($value)->name : '';
//        }

        public function getIsPaidHumanAttribute()
        {
            if($this->is_paid == "1")
                return "Yes";
            else{
                return "No";
            }
        }

        public function getPaidOnHumanAttribute($value){
            return Carbon::parse($value)->format('h:i:s A d-M-Y');
        }

        public function vendor()
        {
            return $this->belongsTo(Vendor::class);
        }

        public function getDueDateHumanAttribute()
        {
            return $this->due_date? Carbon::parse($this->due_date)->format('d-M-Y'):null;
        }

        public function employee()
        {
            return $this->belongsTo(Employee::class,'paid_by');
        }

        public function account()
        {
            return $this->belongsTo(Account::class);
        }


        public function pay_now()
        {
            if($this->is_paid ==0 ){
                $this->paid_on = now();
                $this->paid_by = Auth::user()->employee->id;
                $this->is_paid = 1;
                $this->save();
                return "Paid Successfully";
            }
                return "Already Paid";
        }

        public function shouldPostToLedger(): bool
        {
            return (bool) $this->is_paid && (bool) $this->account_id;
        }

        public function ledgerWatchedAttributes(): array
        {
            return ['is_paid', 'amount', 'account_id'];
        }

        public function ledgerEntryDate(): mixed
        {
            return $this->paid_on ?? now();
        }

        public function ledgerDescription(): string
        {
            $type = static::types[$this->type] ?? $this->type;

            return $this->paid_to ? "Expense: {$type} - {$this->paid_to}" : "Expense: {$type}";
        }

        public function ledgerAmount(): float
        {
            return -1 * (float) $this->amount;
        }


    }
