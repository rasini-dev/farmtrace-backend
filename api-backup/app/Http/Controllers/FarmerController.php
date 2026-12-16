<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class FarmerController extends Controller
{
    public function index()
    {
        $farmers = User::where('role', 'farmer')->get();
        return response()->json($farmers);
    }
}
