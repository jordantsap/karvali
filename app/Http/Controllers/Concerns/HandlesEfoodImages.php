<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Image as ImageModel;
use Illuminate\Http\Request;
use Intervention\Image\Facades\Image;

/** Κοινή αποθήκευση εικόνων προϊόντος/καταστήματος Admin + Owner. */
trait HandlesEfoodImages
{
    protected function saveEfoodImages($model, Request $request, string $folder, bool $replaceGallery = false): void
    {
        foreach (['header', 'logo', 'image1', 'image2', 'image3'] as $field) {
            if (!$request->hasFile($field)) {
                continue;
            }
            $image = $request->file($field);
            $filename = \App\Services\SafeUpload::filename($image);
            $path = $image->storeAs('images/' . $folder, $filename);
            Image::make($image)->resize(800, 400)
                ->save(public_path('images/' . $folder . '/' . $filename));
            $model->{$field} = $path;
        }
        if ($request->hasFile('imgfile')) {
            if ($replaceGallery) {
                $model->images()->delete();
            }
            foreach ($request->file('imgfile') as $image) {
                $filename = \App\Services\SafeUpload::filename($image);
                $path = $image->storeAs('images/' . $folder, $filename);
                Image::make($image)->resize(800, 400)
                    ->save(public_path('images/' . $folder . '/' . $filename));
                $model->images()->save(new ImageModel(['path' => $path]));
            }
        }
    }
}
