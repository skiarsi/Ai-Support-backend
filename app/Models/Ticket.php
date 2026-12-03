<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['ticketgrps','user_id','assigned_to','subject','slug','status','priority','handled_by','ai_category','ai_summary','ai_confidence','is_starred','archived_at','closed_at'])]
class Ticket extends Model
{






    // relations

    public function user(){
        return $this->belongsTo(User::class);
    }
}
