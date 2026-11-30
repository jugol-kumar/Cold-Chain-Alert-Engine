<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWebhookEndpointsRequest;
use App\Http\Requests\UpdateWebhookEndpointsRequest;
use App\Models\WebhookEndpoints;

class WebhookEndpointsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreWebhookEndpointsRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(WebhookEndpoints $webhookEndpoints)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(WebhookEndpoints $webhookEndpoints)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateWebhookEndpointsRequest $request, WebhookEndpoints $webhookEndpoints)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(WebhookEndpoints $webhookEndpoints)
    {
        //
    }
}
