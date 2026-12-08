<?php

namespace App\Models;

use \DateTimeInterface;
use App\Support\HasAdvancedFilter;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Course extends Model implements HasMedia
{
    use HasFactory;
    use HasAdvancedFilter;
    use SoftDeletes;
    use InteractsWithMedia;
    use Auditable;

    public $table = 'courses';

    public $orderable = [
        'id',
        'title',
        'description',
    ];

    public $filterable = [
        'id',
        'title',
        'description',
    ];

    protected $appends = [
        'featured_image',
    ];

    protected $fillable = [
        'title',
        'description',
        'allow_installments',
        'allow_discount',
    ];

    protected $attributes = [
        'allow_installments' => true,
        'allow_discount' => true,
    ];

    protected $dates = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'allow_installments' => 'boolean',
            'allow_discount' => 'boolean',
        ];
    }

    public function allowsInstallments(): bool
    {
        return (bool) $this->allow_installments;
    }

    public function allowsDiscount(): bool
    {
        return (bool) $this->allow_discount;
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function variations()
    {
        return $this->hasMany(CourseVariation::class);
    }

    public function onlineRegistrations()
    {
        return $this->belongsToMany(OnlineRegistration::class);
    }

    public function whatsappResponses(): MorphToMany
    {
        return $this->morphToMany(
            WhatsappResponse::class,
            'responseable',
            'whatsapp_responseables'
        );
    }



    public function registerMediaConversions(Media $media = null): void
    {
        $thumbnailWidth  = 50;
        $thumbnailHeight = 50;

        $thumbnailPreviewWidth  = 120;
        $thumbnailPreviewHeight = 120;

        $this->addMediaConversion('thumbnail')
            ->width($thumbnailWidth)
            ->height($thumbnailHeight)
            ->fit('crop', $thumbnailWidth, $thumbnailHeight);
        $this->addMediaConversion('preview_thumbnail')
            ->width($thumbnailPreviewWidth)
            ->height($thumbnailPreviewHeight)
            ->fit('crop', $thumbnailPreviewWidth, $thumbnailPreviewHeight);
    }

    public function getFeaturedImageAttribute()
    {
        return $this->getMedia('course_featured_image')->map(function ($item) {
            $media = $item->toArray();
            $media['url'] = $item->getUrl();
            $media['thumbnail'] = $item->getUrl('thumbnail');
            $media['preview_thumbnail'] = $item->getUrl('preview_thumbnail');

            return $media;
        });
    }

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
}
