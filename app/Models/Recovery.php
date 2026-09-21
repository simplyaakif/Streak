<?php

    namespace App\Models;

    use App\Traits\PostsToLedger;
    use Carbon\Carbon;
    use Illuminate\Database\Eloquent\Builder;
    use Illuminate\Database\Eloquent\Model;
    use Spatie\MediaLibrary\HasMedia;
    use Spatie\MediaLibrary\InteractsWithMedia;

    class Recovery extends Model implements HasMedia {
        use InteractsWithMedia;
        use PostsToLedger;
        protected $guarded = [];

        protected function casts(): array
        {
            return [
                'meta' => 'array'
            ];
        }

        protected static function booted(): void
        {
            static::addGlobalScope('without_special', function (Builder $builder) {
                $builder->whereRelation('batch_student','is_special',0);
            });
        }

        public function scopeWithouts(Builder $query): void
        {
            $query->whereRelation('batch_student','is_special',0);
        }

        public function student()
        {
            return $this->belongsTo(Student::class);
        }

        public function batch_student()
        {
            return $this->belongsTo(BatchStudent::class);
        }


        public function getStudentDpAttribute()
        {
            $student = Student::find($this->student_id);
            return $student->getMedia('student_dp')->map(function ($item) {
                $media = $item->toArray();
                $media['url'] = $item->getUrl();
                $media['thumbnail'] = $item->getUrl('thumbnail');
                $media['preview_thumbnail'] = $item->getUrl('preview_thumbnail');


                return $media;
            });
        }

        public function getCarbonPaidOnAttribute()
        {
            return $this->attributes['paid_on'] ? Carbon::parse($this->attributes['paid_on']) : null;
        }

        public function course()
        {
            return $this->belongsTo(Course::class);
        }


        public function batch()
        {
            return $this->belongsTo(Batch::class);
        }

        public function account()
        {
            return $this->belongsTo(Account::class);
        }

        public function getPayingDateAttribute()
        {
            return $this->attributes['paid_on'] ? Carbon::parse($this->attributes['paid_on'])->format('d-m-Y') : null;
        }

        public function status()
        {
            if($this->attributes['due_date'] > now()) {
                return 1;
            } else {
                return 0;
            }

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
            return $this->attributes['paid_on'] ?? now();
        }

        public function ledgerDescription(): string
        {
            return "Fee Recovery - Student #{$this->student_id}";
        }

        public function ledgerAmount(): float
        {
            return (float) $this->amount;
        }

    }
