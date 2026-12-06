<?php

namespace App\Models\Applicant\Requirements;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Applicant\SpesNewApplicant;

class SpesRequirement extends Model
{
    use HasFactory;

    protected $table = 'spes_requirement_tbl';
    protected $primaryKey = 'spes_requirement_id';

    protected $fillable = [
        'applicant_id',
        'folder1_id',
        'folder1_status',
        'folder2_id',
        'folder2_status',
        'folder3_id',
        'folder3_status',
        'folder4_id',
        'folder4_status',
        'due_date',
    ];

    protected $casts = [
        'due_date' => 'datetime',
    ];

    public function applicant()
    {
        return $this->belongsTo(SpesNewApplicant::class, 'applicant_id', 'applicant_id');
    }

    public function folder1()
    {
        return $this->belongsTo(Folder1::class, 'folder1_id', 'folder1_id');
    }

    public function folder2()
    {
        return $this->belongsTo(Folder2::class, 'folder2_id', 'folder2_id');
    }

    public function folder3()
    {
        return $this->belongsTo(Folder3::class, 'folder3_id', 'folder3_id');
    }

    public function folder4()
    {
        return $this->belongsTo(Folder4::class, 'folder4_id', 'folder4_id');
    }
}

