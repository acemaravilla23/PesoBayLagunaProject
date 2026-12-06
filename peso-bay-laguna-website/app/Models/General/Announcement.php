<?php

namespace App\Models\General;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;
use App\Models\Spes\Core\SpesBatch;

class Announcement extends Model
{
    use HasFactory;

    protected $table = 'announcements_tbl';
    protected $primaryKey = 'announcement_id';

    protected $fillable = [
        'title',
        'content',
        'announcement_type',
        'target_audience',
        'spes_batch_id',
        'district',
        'priority',
        'publish_date',
        'expiry_date',
        'is_published',
        'created_by',
    ];

    protected $casts = [
        'publish_date' => 'datetime',
        'expiry_date' => 'datetime',
        'is_published' => 'boolean',
    ];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    public function spesBatch()
    {
        return $this->belongsTo(SpesBatch::class, 'spes_batch_id', 'spes_batch_id');
    }

    // Scopes
    public function scopePublished($query)
    {
        return $query->where('is_published', true)
                    ->where('publish_date', '<=', now())
                    ->where(function($q) {
                        $q->whereNull('expiry_date')
                          ->orWhere('expiry_date', '>=', now());
                    });
    }

    public function scopeActive($query)
    {
        return $this->scopePublished($query);
    }
}

