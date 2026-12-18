<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\JsonResponse;

/** Public (guest) data for the SPA landing pages. */
class PublicApiController extends Controller
{
    /** GET /api/v1/faq  -> [{question, answer, category}] (active FAQs managed by admin/MRC) */
    public function faq(): JsonResponse
    {
        return response()->json(
            Faq::where('is_active', true)->orderBy('id')->get(['question', 'answer', 'category'])
        );
    }
}
