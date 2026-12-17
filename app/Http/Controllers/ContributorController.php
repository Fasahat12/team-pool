<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContributorController extends Controller
{
    public function index(Request $request): Response
    {
        $contributions = $request->user()
            ->contributions()
            ->with('pool:id,name')
            ->latest()
            ->get()
            ->map(function ($contribution) {
                return [
                    'amount_cents' => $contribution->amount_cents,
                    'date' => $contribution->created_at->toDateString(),
                    'status' => $contribution->status,
                    'pool_name' => $contribution->pool?->name,
                ];
            });

        return Inertia::render('Contributor/Index', [
            'contributions' => $contributions,
        ]);
    }
}
