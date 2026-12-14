<?php

namespace App\Providers;

use App\Mail\BrevoApiTransport;
use App\Mail\ResendApiTransport;
use App\Models\AuditLog;
use App\Models\ChurchService;
use App\Models\Diocese;
use App\Models\FinancialTransaction;
use App\Models\Jimbo;
use App\Models\Member;
use App\Models\OrganizationalDepartment;
use App\Models\OrganizationalLeader;
use App\Models\OrganizationalProject;
use App\Models\OrganizationalRegistrationDocument;
use App\Models\OrganizationalTransfer;
use App\Models\Tawi;
use App\Models\User;
use App\Policies\ChurchServicePolicy;
use App\Policies\DiocesePolicy;
use App\Policies\JimboPolicy;
use App\Policies\OrganizationalDepartmentPolicy;
use App\Policies\OrganizationalLeaderPolicy;
use App\Policies\OrganizationalProjectPolicy;
use App\Policies\OrganizationalTransferPolicy;
use App\Policies\TawiPolicy;
use App\Policies\UserPolicy;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        // Short, stable type names stored in polymorphic columns.
        Relation::morphMap([
            'diocese' => Diocese::class,
            'jimbo' => Jimbo::class,
            'tawi' => Tawi::class,
            'user' => User::class,
            'transfer' => OrganizationalTransfer::class,
            'document' => OrganizationalRegistrationDocument::class,
            'member' => Member::class,
            'leader' => OrganizationalLeader::class,
            'department' => OrganizationalDepartment::class,
            'project' => OrganizationalProject::class,
            'church_service' => ChurchService::class,
            'financial_transaction' => FinancialTransaction::class,
            'audit_log' => AuditLog::class,
        ]);

        Gate::policy(Diocese::class, DiocesePolicy::class);
        Gate::policy(Jimbo::class, JimboPolicy::class);
        Gate::policy(Tawi::class, TawiPolicy::class);
        Gate::policy(OrganizationalTransfer::class, OrganizationalTransferPolicy::class);
        Gate::policy(OrganizationalLeader::class, OrganizationalLeaderPolicy::class);
        Gate::policy(OrganizationalDepartment::class, OrganizationalDepartmentPolicy::class);
        Gate::policy(OrganizationalProject::class, OrganizationalProjectPolicy::class);
        Gate::policy(ChurchService::class, ChurchServicePolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        Gate::define('viewAuditLogs', fn (User $user) => $user->isNational());

        Mail::extend('brevo', fn (array $config) => new BrevoApiTransport((string) ($config['key'] ?? env('BREVO_API_KEY', ''))));
        Mail::extend('resend', fn (array $config) => new ResendApiTransport((string) ($config['key'] ?? env('RESEND_API_KEY', ''))));

        // Badge on the sidebar: how many self-registrations this admin can decide.
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $view->with('pendingApprovalCount', $user && $user->assignableRoles() !== []
                ? User::query()->manageableBy($user)->awaitingApproval()->count()
                : 0);
        });

        Paginator::useTailwind();
    }
}
