<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Osiset\ShopifyApp\Traits\AuthController as ShopifyAuthController;

class AuthController extends Controller
{
    use ShopifyAuthController;
}
