<?php

namespace App\Http\Controllers;

use App\Models\Ticketgrp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TicketgrpController extends Controller
{
    public function all(){
        $userId = auth('api')->id();
        $tickets = Ticketgrp::where('user_id', $userId)->orderBy('position', 'asc')->get();

        return response()->json($tickets);
    }

    public function reorder(Request $request)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|integer',
            'items.*.position' => 'required|integer',
        ]);

        $userId = auth('api')->id();

        foreach ($request->items as $item) {
            Ticketgrp::where('id', $item['id'])
                ->where('user_id', $userId) // Just auth user's group
                ->update(['position' => $item['position']]);
        }

        return response()->json(['message' => 'Order updated']);
    }

    // create new group
    public function group(Request $request){
        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $group = Ticketgrp::create([
            'user_id' => $request->user('api')->id,
            'title' => $request->title,
            'description' => $request->description,
        ]);

        return response()->json([
            'message' => 'Ticket group created successfully.',
            'group' => $group,
        ], 201);
    }

    public function show($slug)
    {
        $userId = auth('api')->id();

        $group = Ticketgrp::where('slug', $slug)
            ->where('user_id', $userId)
            ->with(['tickets' => function ($query) {
                $query
                    // ->where('status', 'open')
                    ->whereNull('archived_at')
                    ->orderByDesc('is_starred')
                    ->latest();
            }])
            ->firstOrFail();

        return response()->json([
            'group' => $group,
            'open_tickets_count' => $group->tickets->count(),
        ]);
    }
}
