<?php

namespace App\Models;

class PushLog extends BaseModel
{
    public function sender()
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
