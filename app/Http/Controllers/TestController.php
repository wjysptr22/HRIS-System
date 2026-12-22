<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TestController extends Controller
{
    public function index()
    {
        // Test database connection
        try {
            DB::connection()->getPdo();
            $dbStatus = "Connected successfully to database: " . DB::connection()->getDatabaseName();
        } catch (\Exception $e) {
            $dbStatus = "Could not connect to the database. Error: " . $e->getMessage();
        }

        return view('hris-test', [
            'dbStatus' => $dbStatus,
            'phpVersion' => phpversion()
        ]);
    }
}

