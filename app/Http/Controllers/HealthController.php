<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use App\Models\User;

/**
 * @OA\Tag(
 *     name="Health",
 *     description="Health check endpoints"
 * )
 */
class HealthController extends Controller
{
    /**
     * @OA\Get(
     *     path="/health",
     *     tags={"Health"},
     *     summary="Application health check",
     *     description="Check the health status of the application and its dependencies",
     *     @OA\Response(
     *         response=200,
     *         description="Application is healthy",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="healthy"),
     *             @OA\Property(property="timestamp", type="string", example="2024-01-01T12:00:00Z"),
     *             @OA\Property(property="services", type="object",
     *                 @OA\Property(property="database", type="string", example="ok"),
     *                 @OA\Property(property="redis", type="string", example="ok"),
     *                 @OA\Property(property="queue", type="string", example="ok")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=503,
     *         description="Service unavailable",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="unhealthy"),
     *             @OA\Property(property="errors", type="array", @OA\Items(type="string"))
     *         )
     *     )
     * )
     */
    public function check()
    {
        $services = [];
        $errors = [];
        $isHealthy = true;

        // Check database connection
        try {
            DB::connection()->getPdo();
            $userCount = User::count();
            $services['database'] = 'ok';
            $services['database_users'] = $userCount;
        } catch (\Exception $e) {
            $services['database'] = 'error';
            $errors[] = 'Database connection failed: ' . $e->getMessage();
            $isHealthy = false;
        }

        // Check Redis connection
        try {
            Redis::ping();
            $services['redis'] = 'ok';
        } catch (\Exception $e) {
            $services['redis'] = 'error';
            $errors[] = 'Redis connection failed: ' . $e->getMessage();
            $isHealthy = false;
        }

        // Check queue connection
        try {
            $queueConnection = config('queue.default');
            $services['queue'] = $queueConnection;
            $services['queue_status'] = 'ok';
        } catch (\Exception $e) {
            $services['queue_status'] = 'error';
            $errors[] = 'Queue connection failed: ' . $e->getMessage();
            $isHealthy = false;
        }

        $response = [
            'status' => $isHealthy ? 'healthy' : 'unhealthy',
            'timestamp' => now()->toISOString(),
            'services' => $services,
            'app' => [
                'name' => config('app.name'),
                'version' => '1.0.0',
                'environment' => config('app.env'),
                'debug' => config('app.debug')
            ]
        ];

        if (!$isHealthy) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $isHealthy ? 200 : 503);
    }

    /**
     * Simple health check for load balancers
     */
    public function simple()
    {
        return response('healthy', 200)
            ->header('Content-Type', 'text/plain');
    }

    /**
     * @OA\Get(
     *     path="/api/health",
     *     tags={"Health"},
     *     summary="API health check",
     *     description="Detailed health check for API services",
     *     @OA\Response(
     *         response=200,
     *         description="API is healthy"
     *     )
     * )
     */
    public function api()
    {
        return $this->check();
    }
}
