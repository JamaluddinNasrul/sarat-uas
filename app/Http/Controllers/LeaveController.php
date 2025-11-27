<?php

namespace App\Http\Controllers;

use App\Models\Leave;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LeaveController extends Controller
{
    public function index(Request $request)
    {
        $query = Leave::with(['user', 'approver']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by user
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by leave type
        if ($request->has('leave_type')) {
            $query->where('leave_type', $request->leave_type);
        }

        $leaves = $query->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return response()->json($leaves);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'leave_type' => 'required|in:sick,annual,unpaid,emergency,other',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $leave = Leave::create([
            'user_id' => $request->user_id,
            'leave_type' => $request->leave_type,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'reason' => $request->reason,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Leave request submitted successfully',
            'data' => $leave->load('user')
        ], 201);
    }

    public function show($id)
    {
        $leave = Leave::with(['user', 'approver'])->findOrFail($id);
        return response()->json($leave);
    }

    public function approve(Request $request, $id)
    {
        $leave = Leave::findOrFail($id);

        if ($leave->status !== 'pending') {
            return response()->json([
                'message' => 'Leave request has already been processed'
            ], 422);
        }

        $leave->status = 'approved';
        $leave->approved_by = $request->user()->id;
        $leave->approved_at = now();
        $leave->save();

        return response()->json([
            'message' => 'Leave request approved successfully',
            'data' => $leave->load(['user', 'approver'])
        ]);
    }

    public function reject(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'rejection_reason' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $leave = Leave::findOrFail($id);

        if ($leave->status !== 'pending') {
            return response()->json([
                'message' => 'Leave request has already been processed'
            ], 422);
        }

        $leave->status = 'rejected';
        $leave->approved_by = $request->user()->id;
        $leave->approved_at = now();
        $leave->rejection_reason = $request->rejection_reason;
        $leave->save();

        return response()->json([
            'message' => 'Leave request rejected successfully',
            'data' => $leave->load(['user', 'approver'])
        ]);
    }

    public function cancel($id)
    {
        $leave = Leave::findOrFail($id);

        if ($leave->status !== 'pending') {
            return response()->json([
                'message' => 'Only pending leave requests can be cancelled'
            ], 422);
        }

        $leave->status = 'cancelled';
        $leave->save();

        return response()->json([
            'message' => 'Leave request cancelled successfully',
            'data' => $leave
        ]);
    }

    public function myLeaves(Request $request)
    {
        $userId = $request->user()->id;

        $leaves = Leave::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get();

        $stats = [
            'pending' => $leaves->where('status', 'pending')->count(),
            'approved' => $leaves->where('status', 'approved')->count(),
            'rejected' => $leaves->where('status', 'rejected')->count(),
            'total_days_approved' => $leaves->where('status', 'approved')->sum(function($leave) {
                return $leave->getTotalDays();
            }),
        ];

        return response()->json([
            'leaves' => $leaves,
            'statistics' => $stats
        ]);
    }

    public function destroy($id)
    {
        $leave = Leave::findOrFail($id);
        
        if ($leave->status === 'approved') {
            return response()->json([
                'message' => 'Cannot delete approved leave request'
            ], 422);
        }

        $leave->delete();

        return response()->json([
            'message' => 'Leave request deleted successfully'
        ]);
    }
}
