<?php

namespace App\Http\Controllers;

use App\Http\Requests\FaceDescriptorRequest;
use App\Models\Customer;
use App\Models\FaceTemplate;
use App\Models\Pass;
use App\Services\AuditLogger;
use App\Services\FaceMatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * BantayPass M4: consent-based, one-to-one face verification.
 *
 * The browser turns the webcam frame into 128 numbers (face descriptor)
 * after a blink check. Only those numbers reach the server; no photo is
 * sent or stored. Matching is one-to-one against the template linked to
 * the visitor on the pass, never a search across all visitors.
 */
class FaceController extends Controller
{
    public function __construct(
        private FaceMatcher $matcher,
        private AuditLogger $audit,
    ) {}

    public function enrollCreate(Customer $customer): View
    {
        return view('face.enroll', compact('customer'));
    }

    public function enrollStore(FaceDescriptorRequest $request, Customer $customer): JsonResponse
    {
        $template = FaceTemplate::updateOrCreate(
            ['customer_id' => $customer->id],
            [
                'descriptor' => array_map('floatval', $request->validated('descriptor')),
                'consented_at' => now(),
                'enrolled_by' => $request->user()->id,
            ],
        );

        $this->audit->record('face.enrolled', $customer, ['template_id' => $template->id, 'consent' => true]);
        session()->flash('status', "Face template saved for {$customer->full_name}. No photo was stored.");

        return response()->json(['ok' => true, 'redirect' => route('customers.show', $customer)]);
    }

    /**
     * Consent withdrawn: the template is deleted at once.
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        $deleted = $customer->faceTemplate()->delete();

        if ($deleted) {
            $this->audit->record('face.withdrawn', $customer);
        }

        return back()->with('status', 'Consent withdrawn. The face template was deleted.');
    }

    public function verifyCreate(Request $request, Pass $pass): View|RedirectResponse
    {
        $customer = $pass->sale?->customer;

        if (! $customer?->faceTemplate || $pass->status !== Pass::ACTIVE) {
            return redirect()->route('checkpoint.result')->with('error', 'Face check is only for an active pass of an enrolled visitor.');
        }

        return view('face.verify', compact('pass', 'customer'));
    }

    public function verifyStore(FaceDescriptorRequest $request, Pass $pass): JsonResponse
    {
        $template = $pass->sale?->customer?->faceTemplate;

        abort_if(! $template || $pass->status !== Pass::ACTIVE, 422, 'This pass has no enrolled visitor.');

        $outcome = $this->matcher->compare($template, $request->validated('descriptor'));

        $this->audit->record($outcome['match'] ? 'face.match' : 'face.no_match', $pass, [
            'distance' => $outcome['distance'],
            'threshold' => $outcome['threshold'],
        ]);

        if ($outcome['match']) {
            $request->session()->put("face.verified.{$pass->id}", now()->getTimestamp());
        }

        return response()->json($outcome + [
            'redirect' => route('checkpoint.result'),
            'message' => $outcome['match']
                ? 'Face matches the enrolled visitor. You may check in with "Face match".'
                : 'No match. Sight the visitor\'s ID instead. The guard decides.',
        ]);
    }
}
