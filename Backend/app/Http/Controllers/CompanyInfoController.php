<?php

namespace App\Http\Controllers;

use App\Http\Resources\CompanyInfoResource;
use App\Models\CompanyInfo;

class CompanyInfoController extends Controller
{
    //

    public function show(): CompanyInfoResource
    {
        return CompanyInfoResource::make(CompanyInfo::firstOrFail());
    }
}
