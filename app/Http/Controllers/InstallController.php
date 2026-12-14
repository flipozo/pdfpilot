<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\InstallerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class InstallController extends Controller
{
    public function index(Request $request, InstallerService $installer): Response
    {
        abort_if($installer->isInstalled(), 404);

        return Inertia::render('Install/Index', [
            'requirements' => $installer->requirements(),
            'defaults' => [
                'app_name' => Setting::defaults()['appearance']['brand_name'],
                'app_url' => $request->getSchemeAndHttpHost(),
                'hosting_mode' => 'shared',
                'db_connection' => 'mysql',
                'db_host' => '127.0.0.1',
                'db_port' => '3306',
                'db_database' => 'pdfpilot',
                'db_username' => 'root',
                'db_password' => '',
                'admin_name' => 'Admin',
                'admin_email' => '',
                'admin_password' => '',
            ],
        ]);
    }

    public function testDatabase(Request $request, InstallerService $installer): JsonResponse
    {
        if ($installer->isInstalled()) {
            return response()->json(['ok' => false, 'message' => 'Application is already installed.'], 404);
        }

        $validated = $request->validate([
            'db_connection' => ['required', 'string', 'in:mysql,sqlite'],
            'db_host' => ['nullable', 'string', 'max:255'],
            'db_port' => ['nullable', 'string', 'max:10'],
            'db_database' => ['required', 'string', 'max:255'],
            'db_username' => ['nullable', 'string', 'max:255'],
            'db_password' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $installer->testDatabaseConnection($validated);

            return response()->json([
                'ok' => true,
                'message' => 'Database connection successful.',
            ]);
        } catch (Throwable $exception) {
            return response()->json([
                'ok' => false,
                'message' => 'Connection failed: '.$exception->getMessage(),
            ], 422);
        }
    }

    public function store(Request $request, InstallerService $installer): JsonResponse
    {
        if ($installer->isInstalled()) {
            return response()->json(['ok' => false, 'message' => 'Application is already installed.'], 404);
        }

        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:100'],
            'app_url' => ['required', 'url', 'max:255'],
            'hosting_mode' => ['required', 'string', 'in:shared,vps'],
            'db_connection' => ['required', 'string', 'in:mysql,sqlite'],
            'db_host' => ['required_if:db_connection,mysql', 'nullable', 'string', 'max:255'],
            'db_port' => ['required_if:db_connection,mysql', 'nullable', 'string', 'max:10'],
            'db_database' => ['required', 'string', 'max:255'],
            'db_username' => ['required_if:db_connection,mysql', 'nullable', 'string', 'max:255'],
            'db_password' => ['nullable', 'string', 'max:255'],
            'admin_name' => ['required', 'string', 'max:100'],
            'admin_email' => ['required', 'string', 'email', 'max:255'],
            'admin_password' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        try {
            $installer->install($validated);

            return response()->json([
                'ok' => true,
                'redirect' => '/',
            ]);
        } catch (Throwable $exception) {
            return response()->json([
                'ok' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }
}
