<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Training\Actions\RespondToOffer;
use App\Http\Controllers\Controller;
use App\Models\Offer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class OfferController extends Controller
{
    public function respond(Request $request, Offer $offer, RespondToOffer $action): RedirectResponse
    {
        Gate::authorize('respond', $offer);
        $data = $request->validate(['accept' => 'required|boolean', 'exercise_id' => 'nullable|integer']);
        $action->handle($offer, (bool) $data['accept'], isset($data['exercise_id']) ? (int) $data['exercise_id'] : null);

        return redirect()->route('dashboard')->with('status', __($data['accept'] ? 'program.offers.done_accepted' : 'program.offers.done_declined'));
    }
}
