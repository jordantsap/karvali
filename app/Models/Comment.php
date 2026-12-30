<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Comment extends Model implements TranslatableContract
{
  use Translatable;

  protected $translatedAttributes = ['comment'];

  protected $fillable = [
    'comment',
    'commentable_id',
    'commentable_type',
    'user_id',
  ];

  protected static function booted()
  {
      // Το 'comment' είναι μεταφραζόμενο πεδίο, αλλά ο πίνακας comments
      // έχει και δική του στήλη comment NOT NULL: χωρίς συγχρονισμό η
      // εισαγωγή έσπαγε με «Field 'comment' doesn't have a default value».
      static::saving(function ($comment) {
          $translation = $comment->translate(app()->getLocale(), false)
              ?: $comment->translations->first();
          if ($translation && filled($translation->comment)) {
              $attrs = $comment->getAttributes();
              $attrs['comment'] = $translation->comment;
              $comment->setRawAttributes($attrs);
          }
      });
  }


  public function commentable(): MorphTo
  {
      return $this->morphTo();
  }
}
