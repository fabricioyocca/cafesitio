<?php

namespace App\Models\Concerns;

use App\Services\ImageProcessor;
use Illuminate\Database\Eloquent\Model;

/**
 * Deletes stored image files when they are replaced or when the record is deleted.
 * Models list their image columns in managedImageAttributes().
 */
trait HasManagedImages
{
    public static function bootHasManagedImages(): void
    {
        static::updated(function (Model $model): void {
            foreach ($model->managedImageAttributes() as $attribute) {
                if ($model->wasChanged($attribute)) {
                    app(ImageProcessor::class)->delete($model->getOriginal($attribute));
                }
            }
        });

        static::deleted(function (Model $model): void {
            foreach ($model->managedImageAttributes() as $attribute) {
                app(ImageProcessor::class)->delete($model->getAttribute($attribute));
            }
        });
    }

    /**
     * @return list<string>
     */
    public function managedImageAttributes(): array
    {
        return ['image'];
    }
}
