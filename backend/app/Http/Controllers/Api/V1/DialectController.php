<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\DialectResource;
use App\Models\Dialect;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DialectController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return DialectResource::collection(Dialect::active()->get());
    }
}
