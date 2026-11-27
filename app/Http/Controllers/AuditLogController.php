<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Admin view of the tamper-evident log, the integrity check, and the
 * signed checkpoint download.
 */
class AuditLogController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $action = (string) $request->query('action', '');

        return view('audit.index', [
            'logs' => AuditLog::query()
                ->when($action !== '', fn ($q) => $q->where('action', 'like', "{$action}%"))
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString(),
            'action' => $action,
            'actions' => ['auth', 'sale', 'pass', 'product', 'customer', 'user', 'face', 'audit'],
            'integrity' => session('integrity'),
        ]);
    }

    public function verify(): RedirectResponse
    {
        $result = $this->audit->verify();
        $this->audit->record('audit.verified', null, ['ok' => $result['ok'], 'checked' => $result['checked'], 'broken_id' => $result['broken_id']]);

        return redirect()->route('audit.index')->with('integrity', $result);
    }

    public function checkpoint(): Response
    {
        $checkpoint = $this->audit->checkpoint();
        $this->audit->record('audit.checkpoint', null, ['last_entry_id' => $checkpoint['last_entry_id']]);

        return response(json_encode($checkpoint, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="bantaypass-log-checkpoint-'.now()->format('Ymd-His').'.json"',
        ]);
    }
}
