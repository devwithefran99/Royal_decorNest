<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Someone who asked for news on the home page. */
class NewsletterSubscriber extends Model
{
    protected $fillable = ['email'];
}
