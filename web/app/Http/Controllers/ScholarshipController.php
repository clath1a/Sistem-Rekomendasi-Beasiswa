<?php

namespace App\Http\Controllers;

use App\Models\Beasiswa;
use Illuminate\Http\Request;

class ScholarshipController extends Controller
{
    public function show($id)
    {
        $beasiswa = Beasiswa::findOrFail($id);
        return view('scholarships.show', compact('beasiswa'));
    }
}
