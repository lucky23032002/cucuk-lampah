<?php
namespace App\Models;

class JournalLine extends BaseModel
{
    public $timestamps = false;
    public function entry() { return $this->belongsTo(JournalEntry::class, 'journal_entry_id'); }
    public function account() { return $this->belongsTo(Account::class); }
}
