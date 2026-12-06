<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $menuSlug, ?string $action = null): Response
    {
        $actionMap = [
            'index' => 'read',
            'show' => 'read',
            'create' => 'create',
            'store' => 'create',
            'edit' => 'update',
            'update' => 'update',
            'destroy' => 'delete',
            'health' => 'read',
            'backup' => 'create',
            'publish' => 'update',
            'unpublish' => 'update',
            'archive' => 'update',
        ];

        // Full route-name map, checked before the suffix map
        $routeNameMap = [
            'products.export.excel' => 'read',
            'products.export.pdf' => 'read',
            'products.import.excel' => 'create',
            'students.export.excel' => 'read',
            'students.import.excel' => 'create',
            'lecturers.export.excel' => 'read',
            'lecturers.import.excel' => 'create',
            'student-registrations.submit' => 'update',
            'student-registrations.approve' => 'update',
            'student-registrations.reject' => 'update',
            'study-plan-cards.approval' => 'read',
            'study-plan-cards.details.store' => 'update',
            'study-plan-cards.details.drop' => 'update',
            'study-plan-cards.submit' => 'update',
            'study-plan-cards.print' => 'read',
            'study-plan-cards.approve' => 'update',
            'study-plan-cards.reject' => 'update',
            'study-plan-cards.revise' => 'update',
            'study-plan-cards.reopen' => 'update',
            'attendance-sessions.open' => 'update',
            'attendance-sessions.close' => 'update',
            'attendance-sessions.manage' => 'read',
            'attendance-sessions.attendances.store' => 'update',
            'attendance-sessions.attendances.correct' => 'update',
            'course-grades.gradebook' => 'read',
            'course-grades.scores.store' => 'update',
            'course-grades.finalization' => 'read',
            'course-grades.finalize-offering' => 'update',
            'course-grades.finalize-student' => 'update',
            'course-grades.publish-offering' => 'update',
            'course-grades.publish-student' => 'update',
            'course-grades.reopen' => 'update',
            'semester-results.compute' => 'update',
            'semester-results.compute-semester' => 'update',
            'semester-results.publish' => 'update',
            'semester-results.print' => 'read',
            'transcripts.print' => 'read',
            'transcripts.snapshots.store' => 'update',
            'transcripts.snapshots.print' => 'read',
            'student-bills.generate' => 'create',
            'payment-records.verify' => 'update',
            'payment-records.reject' => 'update',
            'payment-records.proof' => 'read',
            'notifications.mark-read' => 'read',
            'notifications.mark-all-read' => 'read',
            'reports.students.export' => 'read',
            'reports.lecturers.export' => 'read',
            'reports.academic.export' => 'read',
            'reports.finance.export' => 'read',
            'organization-chart.move' => 'update',
            'organization-periods.copy' => 'create',
            'settings.clear-cache' => 'update',
            'activity-log.data' => 'read',
            'activity-log.statistics' => 'read',
        ];

        if ($action === null) {
            $routeName = $request->route()?->getName();
            $routeParts = $routeName ? explode('.', $routeName) : [];
            $method = end($routeParts) ?: null;

            $action = ($routeName ? ($routeNameMap[$routeName] ?? null) : null)
                ?? $actionMap[$method]
                ?? null;
        }

        // Fail closed: unknown routes are denied instead of defaulting to read
        if ($action === null) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk tindakan ini.');
        }

        if (! $request->user() || ! $request->user()->hasPermission($menuSlug, $action)) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk tindakan ini.');
        }

        return $next($request);
    }
}
