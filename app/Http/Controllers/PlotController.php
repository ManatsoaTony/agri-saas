<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePlotRequest;
use App\Models\Plot;
use Illuminate\Support\Facades\Gate;

class PlotController extends Controller
{
    public function store(StorePlotRequest $request)
    {
        Gate::authorize('create', Plot::class);

        Plot::create($request->validated());

        return redirect()->route('admin.index')->with('status', 'Unité de production créée.');
    }
}
