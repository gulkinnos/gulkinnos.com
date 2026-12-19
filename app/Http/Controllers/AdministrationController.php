<?php

namespace App\Http\Controllers;

use App\Services\DeploymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AdministrationController extends Controller
{
    public function index(DeploymentService $deployment): Response
    {
        $versions = config('administration.deploy_enabled') ? $deployment->versions() : null;

        return response()->view('admin.index', [
            'deploymentStatus' => config('administration.deploy_enabled') ? $deployment->status() : null,
            'currentVersion' => $versions['current'] ?? null,
            'availableUpdates' => $versions['updates'] ?? null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function deploy(Request $request, DeploymentService $deployment): RedirectResponse
    {
        abort_unless(config('administration.deploy_enabled'), 404);

        $request->validate(['password' => ['required', 'string', 'max:1024', 'current_password']]);

        $status = $deployment->status();
        if ($status === 'Running' || $status === 'Unavailable') {
            return to_route('admin.home')->withErrors(['deployment' => 'Deployment is '.$status.'.']);
        }

        if (! $deployment->start()) {
            return to_route('admin.home')->withErrors(['deployment' => 'Unable to start deployment. Check the service over SSH.']);
        }

        return to_route('admin.home')->with('status', 'Deployment requested. Refresh this page to check progress.');
    }

    public function authorizePhpMyAdmin(Request $request): Response
    {
        $authorized = config('administration.phpmyadmin_enabled') && $request->user()?->can('manage-site');

        return response('', $authorized ? 204 : 403)->header('Cache-Control', 'private, no-store');
    }
}
