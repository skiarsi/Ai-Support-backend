<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable(['user_id','slug','title','description','position','active'])]
class Ticketgrp extends Model
{


    public function getRouteKeyName(): string
    {
        return 'slug';
    }



    // create a slug from title
    protected static function booted(): void
    {
        static::creating(function (Ticketgrp $group) {
            if (empty($group->slug)) {
                $baseSlug = Str::slug($group->title);
                $slug = $baseSlug;
                $counter = 1;

                while (static::where('slug', $slug)->exists()) {
                    $slug = "{$baseSlug}-{$counter}";
                    $counter++;
                }

                $group->slug = $slug;
            }
        });
    }




    // relations


    public function user(){
        return $this->belongsTo(User::class);
    }


    public function tickets()
    {
        return $this->hasMany(Ticket::class, 'ticketgrp_id');
    }
}
