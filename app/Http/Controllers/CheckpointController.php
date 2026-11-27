<?php

namespace App\Http\Controllers;

use App\Http\Requests\RevokePassRequest;
use App\Http\Requests\VerifyPassRequest;
use App\Models\Pass;
use App\Services\AuditLogger;
use App\Services\PassCheckResult;
use App\Services\PassVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Lobby checkpoint (BantayPass M3 and M5): verify a pass, check the visitor
 * in after an ID sighting or a face match, check out, revoke.
 * The guard always makes the final decision.
 */
class CheckpointController extends Controller
{
    private const SESSION_TOKEN = 'checkpoint.token';

    public function __construct(
        private PassVerifier $verifier,
        private AuditLogger $audit,
    ) {}

    public function index(): View
    {
        return view('checkpoint.index', [
            'onSite' => Pass::with(['sale.product', 'sale.customer', 'checkedInBy'])
                ->where('status', Pass::CHECKED_IN)
                ->latest('checked_in_at')
                ->get(),
        ]);
    }

    /**
     * Post/Redirect/Get: keep the scanned token in the server session, then
     * show the result page.
     */
    public function verify(VerifyPassRequest $request): RedirectResponse
    {
        $token = trim($request->validated('token'));
        $result = $this->verifier->check($token);

        $this->audit->record($result->ok() ? 'pass.verified' : 'pass.rejected', $result->pass, ['result' => $result->code]);
        $request->session()->put(self::SESSION_TOKEN, $token);

        return redirect()->route('checkpoint.result');
    }

    public function result(Request $request): View|RedirectResponse
    {
        $token = $request->session()->get(self::SESSION_TOKEN);

        if (! $token) {
            return redirect()->route('checkpoint.index');
        }

        $result = $this->verifier->check($token);
        $faceVerified = $result->pass && $this->faceVerified($request, $result->pass);

        return view('checkpoint.result', compact('result', 'faceVerified'));
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'method' => ['required', 'in:id_sighted,face_match'],
            'id_sighted' => ['required_if:method,id_sighted', 'accepted_if:method,id_sighted'],
        ], [
            'id_sighted.required_if' => 'Confirm that you sighted the visitor\'s ID (and returned it).',
            'id_sighted.accepted_if' => 'Confirm that you sighted the visitor\'s ID (and returned it).',
        ]);

        // Re-verify on the server. A pass ID posted on its own is never trusted.
        $token = (string) $request->session()->get(self::SESSION_TOKEN);
        $result = $this->verifier->check($token);

        if (! $result->ok()) {
            return redirect()->route('checkpoint.result')->with('error', $result->message());
        }

        $pass = $result->pass;

        if ($data['method'] === 'face_match' && ! $this->faceVerified($request, $pass)) {
            return redirect()->route('checkpoint.result')->with('error', 'No recent face match for this pass. Run the face check or sight the ID.');
        }

        // Single use, safe against a double click or two desks at once.
        $updated = Pass::whereKey($pass->id)->where('status', Pass::ACTIVE)->update([
            'status' => Pass::CHECKED_IN,
            'checked_in_at' => now(),
            'checked_in_by' => $request->user()->id,
            'verification_method' => $data['method'],
            'updated_at' => now(),
        ]);

        if ($updated === 0) {
            return redirect()->route('checkpoint.result')->with('error', PassCheckResult::MESSAGES['already_used']);
        }

        $this->audit->record('pass.checked_in', $pass, ['method' => $data['method'], 'admits' => $pass->admits]);
        $request->session()->forget([self::SESSION_TOKEN, "face.verified.{$pass->id}"]);

        return redirect()->route('checkpoint.index')->with('status', "Checked in: {$pass->admits} person(s) on pass ".strtoupper(substr($pass->pass_code, 0, 8)).'.');
    }

    public function checkOut(Pass $pass): RedirectResponse
    {
        $updated = Pass::whereKey($pass->id)->where('status', Pass::CHECKED_IN)->update([
            'status' => Pass::CHECKED_OUT,
            'checked_out_at' => now(),
            'checked_out_by' => auth()->id(),
            'updated_at' => now(),
        ]);

        if ($updated === 0) {
            return back()->with('error', 'This pass is not checked in.');
        }

        $this->audit->record('pass.checked_out', $pass);

        return back()->with('status', 'Checked out pass '.strtoupper(substr($pass->pass_code, 0, 8)).'.');
    }

    public function revoke(RevokePassRequest $request, Pass $pass): RedirectResponse
    {
        $updated = Pass::whereKey($pass->id)->where('status', Pass::ACTIVE)->update([
            'status' => Pass::REVOKED,
            'revoked_at' => now(),
            'revoked_by' => $request->user()->id,
            'revoke_reason' => $request->validated('reason'),
            'updated_at' => now(),
        ]);

        if ($updated === 0) {
            return back()->with('error', 'Only an unused, active pass can be revoked.');
        }

        $this->audit->record('pass.revoked', $pass, ['reason' => $request->validated('reason')]);

        return back()->with('status', 'Pass revoked. It will be rejected at the checkpoint.');
    }

    private function faceVerified(Request $request, Pass $pass): bool
    {
        $at = $request->session()->get("face.verified.{$pass->id}");

        return $at !== null && now()->getTimestamp() - (int) $at <= 300;
    }
}
