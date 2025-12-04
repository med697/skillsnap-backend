<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use App\Models\PortfolioSection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortfolioSectionController extends Controller
{
    public function store(Request $request)
    {
        $portfolio = Portfolio::where('user_id', Auth::id())->firstOrFail();
        $section = $portfolio->sections()->create($request->only(['type', 'order', 'title']));
        return response()->json($section, 201);
    }

    public function update(Request $request, $id)
    {
        $section = PortfolioSection::findOrFail($id);
        $section->update($request->only(['type', 'order', 'title']));
        return response()->json($section);
    }

    public function destroy($id)
    {
        $section = PortfolioSection::findOrFail($id);
        $section->delete();
        return response()->json(['message' => 'Section deleted']);
    }
} 