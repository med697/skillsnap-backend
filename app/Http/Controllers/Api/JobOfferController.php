<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\JobOffer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class JobOfferController extends Controller
{
    // List all job offers (optionally filter by status)
    public function index(Request $request)
    {
        $query = JobOffer::query();
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        return response()->json(['data' => $query->with('client')->orderBy('created_at', 'desc')->get()]);
    }

    // Create a new job offer (client only)
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'skills_required' => 'required|string',
            'budget_min' => 'nullable|numeric|min:0',
            'budget_max' => 'nullable|numeric|min:0',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }
        $client = Auth::user();
        $jobOffer = JobOffer::create([
            'client_id' => $client->id,
            'title' => $request->title,
            'description' => $request->description,
            'skills_required' => $request->skills_required,
            'budget_min' => $request->budget_min,
            'budget_max' => $request->budget_max,
            'status' => 'OPEN',
        ]);
        return response()->json(['message' => 'Job offer created successfully', 'data' => $jobOffer->load('client')], 201);
    }

    // View a single job offer
    public function show($id)
    {
        $jobOffer = JobOffer::with(['client', 'applications.worker'])->findOrFail($id);
        return response()->json(['data' => $jobOffer]);
    }

    // Update a job offer (client only, if still open)
    public function update(Request $request, $id)
    {
        $jobOffer = JobOffer::findOrFail($id);
        $client = Auth::user();
        if ($jobOffer->client_id !== $client->id || $jobOffer->status !== 'OPEN') {
            return response()->json(['message' => 'Forbidden or job offer not open'], 403);
        }
        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'skills_required' => 'sometimes|required|string',
            'budget_min' => 'nullable|numeric|min:0',
            'budget_max' => 'nullable|numeric|min:0',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }
        $jobOffer->update($request->only(['title', 'description', 'skills_required', 'budget_min', 'budget_max']));
        return response()->json(['message' => 'Job offer updated', 'data' => $jobOffer]);
    }

    // Close or cancel a job offer (client only)
    public function close($id)
    {
        $jobOffer = JobOffer::findOrFail($id);
        $client = Auth::user();
        if ($jobOffer->client_id !== $client->id || $jobOffer->status !== 'OPEN') {
            return response()->json(['message' => 'Forbidden or job offer not open'], 403);
        }
        $jobOffer->status = 'CLOSED';
        $jobOffer->save();
        return response()->json(['message' => 'Job offer closed', 'data' => $jobOffer]);
    }

    public function cancel($id)
    {
        $jobOffer = JobOffer::findOrFail($id);
        $client = Auth::user();
        if ($jobOffer->client_id !== $client->id || $jobOffer->status !== 'OPEN') {
            return response()->json(['message' => 'Forbidden or job offer not open'], 403);
        }
        $jobOffer->status = 'CANCELLED';
        $jobOffer->save();
        return response()->json(['message' => 'Job offer cancelled', 'data' => $jobOffer]);
    }

    // Delete a job offer (client-only, only if not OPEN)
    public function destroy($id)
    {
        $jobOffer = JobOffer::findOrFail($id);
        $client = Auth::user();
        if ($jobOffer->client_id !== $client->id || $jobOffer->status === 'OPEN') {
            return response()->json(['message' => 'Forbidden or cannot delete an OPEN job offer'], 403);
        }
        $jobOffer->delete();
        return response()->json(['message' => 'Job offer deleted']);
    }

    // List job offers created by the authenticated client
    public function myJobOffers(Request $request)
    {
        $client = Auth::user();
        $offers = JobOffer::where('client_id', $client->id)->orderBy('created_at', 'desc')->get();
        return response()->json(['data' => $offers]);
    }
}
