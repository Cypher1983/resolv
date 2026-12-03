<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ApiKeyController extends Controller
{
    public function index(Request $request): Response
    {
        $apiKeys = ApiKey::with(['application:id,name,color,is_active', 'creator:id,name'])
            ->latest()
            ->get();

        return Inertia::render('Admin/ApiKeys/Index', [
            'apiKeys' => $apiKeys,
            'applications' => Application::orderBy('name')->get(['id', 'name', 'color', 'is_active']),
            'scopes' => ApiKey::SCOPES,
            // The plain key exists only for the request right after it was issued.
            'issuedKey' => $request->session()->get('issued_api_key'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['sometimes', Rule::in(['application', 'integration'])],
            'application_id' => ['exclude_if:type,integration', 'required', 'exists:applications,id'],
            'scopes' => ['exclude_unless:type,integration', 'required', 'array', 'min:1'],
            'scopes.*' => ['exclude_unless:type,integration', 'string', Rule::in(ApiKey::SCOPES)],
        ]);

        [$apiKey, $plain] = ($validated['type'] ?? 'application') === 'integration'
            ? ApiKey::issueIntegration($validated['name'], $validated['scopes'], $request->user())
            : ApiKey::issue(
                Application::findOrFail($validated['application_id']),
                $validated['name'],
                $request->user(),
            );

        return back()
            ->with('success', 'API key created. Copy it now; it will not be shown again.')
            ->with('issued_api_key', ['id' => $apiKey->id, 'name' => $apiKey->name, 'key' => $plain]);
    }

    public function update(Request $request, ApiKey $apiKey): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $apiKey->update($validated);

        return back()->with('success', 'API key updated.');
    }

    public function revoke(ApiKey $apiKey): RedirectResponse
    {
        if (! $apiKey->isRevoked()) {
            $apiKey->revoke();
        }

        return back()->with('success', 'API key revoked.');
    }

    public function destroy(ApiKey $apiKey): RedirectResponse
    {
        $apiKey->delete();

        return back()->with('success', 'API key deleted.');
    }
}
