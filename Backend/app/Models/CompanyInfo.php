<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyInfo extends Model
{
    //

    protected $table = 'company_info';

    protected $fillable = [
        'name', 'tagline', 'phone_1', 'phone_2', 'email', 'website', 'address', 'copyright',
    ];
}
