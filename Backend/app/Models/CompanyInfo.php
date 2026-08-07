<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyInfo extends Model
{
    /** @use HasFactory<\Database\Factories\CompanyInfoFactory> */
    use HasFactory;

    protected $table = 'company_info';

    use Concerns\HasTranslations;

    protected $fillable = [
        'name', 'tagline', 'tagline_es', 'phone_1', 'phone_2', 'email', 'website', 'address',
        'copyright', 'copyright_es',
    ];
}
