<?php

namespace App\Models\Spes\Deployment;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Organization extends Model
{
    use HasFactory;

    protected $table = 'organization_tbl';
    protected $primaryKey = 'org_id';

    protected $fillable = [
        'org_name',
        'org_type',
        'contact_person',
        'contact_number',
        'email',
        'address',
        'status',
    ];

    public function deployments()
    {
        return $this->hasMany(Deployment::class, 'org_id', 'org_id');
    }
}

