<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Supabase;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    public function index($tenantId = null, Supabase $supabase)
    {
        $params = $tenantId ? ['id' => 'eq.' . $tenantId] : [];
        $tenants = $supabase->query('tenants', $params);
        return response()->json($tenants);
    }

    public function store(Request $request, Supabase $supabase)
    {
        $validated = $request->validate(['name' => 'required|string']);
        $tenant = $supabase->insert('tenants', ['name' => $validated['name']]);
        return response()->json($tenant, 201);
    }
}
