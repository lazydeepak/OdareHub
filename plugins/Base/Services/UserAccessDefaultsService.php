<?php

declare(strict_types=1);

namespace Plugins\Base\Services;

use App\Core\AclPolicy;
use App\Core\DB;

/**
 * Access defaults and normalization for user dashboard assignments
 * (extracted Pass 261 from UserDashboardAssignmentService; behavior
 * verbatim). Owns account-type/class/dashboard/role normalization,
 * access-profile and permission-token context normalization, default
 * bundle composition (account class, assigned apps, access profiles,
 * cross-functional grants), suggested role defaults, assigned/default
 * app resolution (incl. the governance app registry it expands from)
 * and token CSV helpers. The assignment service delegates here;
 * module-key/path classification stays in UserPathClassificationService.
 */
final class UserAccessDefaultsService
{
    public const ALL_ENABLED_APPS_TOKEN = '__all_enabled__';

    public const APP_USER_DASHBOARD_TYPES = [
        'my_work',
        'operator',
        'production_leader',
        'assembly_leader',
        'qc_leader',
        'dispatch_leader',
    ];

    public const VALID_ACCOUNT_TYPES = [
        'platform_admin',
        'app_admin',
        'app_user',
        'tv_display',
    ];

    public const ACCOUNT_CLASSES = [
        'platform_operations' => 'Platform Operations',
        'platform_security' => 'Platform Security',
        'app_administration' => 'App Administration',
        'app_user' => 'App User',
        'tv_display' => 'TV / Display',
    ];

    public const ACCOUNT_CLASS_BASELINES = [
        'platform_operations' => [
            'assigned_apps' => self::ALL_ENABLED_APPS_TOKEN,
            'permissions' => 'ops.my_work.view,ops.notifications.view,ops.notifications.manage,ops.approval_inbox.view,admin.tools.access,acl.manage',
            'view_access' => 'governance_board,platform_health,security_posture',
            'table_access' => 'approval_inbox,route_registry,acl_overrides',
            'chart_access' => 'ops_pressure,schema_sync,security_alerts',
            'duty_codes' => 'approve_governance,user_assignment,acl_review',
            'module_visibility' => 'admin,ops,production,assembly,qc,dispatch,coverage,demands',
            'task_types' => 'approval,security',
            'notification_surfaces' => 'ops,governance,security',
            'home_widgets' => 'home_governance,home_platform_health,home_security',
        ],
        'platform_security' => [
            'assigned_apps' => self::ALL_ENABLED_APPS_TOKEN,
            'permissions' => 'ops.my_work.view,ops.notifications.view,admin.tools.access,acl.manage',
            'view_access' => 'security_posture,platform_health',
            'table_access' => 'route_registry,acl_overrides',
            'chart_access' => 'security_alerts,schema_sync',
            'duty_codes' => 'acl_review',
            'module_visibility' => 'admin,ops',
            'task_types' => 'security',
            'notification_surfaces' => 'security',
            'home_widgets' => 'home_security,home_platform_health',
        ],
        'app_administration' => [
            'assigned_apps' => '',
            'permissions' => 'ops.my_work.view,ops.notifications.view,ops.notifications.manage,ops.approval_inbox.view',
            'view_access' => 'governance_board',
            'table_access' => 'approval_inbox',
            'chart_access' => 'ops_pressure',
            'duty_codes' => 'user_assignment,approve_governance',
            'module_visibility' => 'ops,production,assembly,qc,dispatch,coverage,demands',
            'task_types' => 'approval',
            'notification_surfaces' => 'ops,governance',
            'home_widgets' => 'home_app_admin,home_approvals',
        ],
        'app_user' => [
            'assigned_apps' => '',
            'permissions' => 'ops.my_work.view',
            'view_access' => '',
            'table_access' => '',
            'chart_access' => '',
            'duty_codes' => '',
            'module_visibility' => '',
            'task_types' => '',
            'notification_surfaces' => 'ops',
            'home_widgets' => 'home_my_work',
        ],
    ];

    public const OPERATIONAL_ROLES = [
        'Platform Operations',
        'Platform Security',
        'App Administration',
        'Production',
        'Assembly',
        'QC',
        'Dispatch',
        'Readonly Observer',
        'Manufacturing Planner',
        'Accounting Followup',
        'HR Processing',
    ];

    public const OPERATIONAL_ROLE_ALIASES = [
        'admin' => 'platformoperations',
        'platform_admin' => 'platformoperations',
        'sysadmin' => 'platformsecurity',
        'systemadmin' => 'platformsecurity',
        'systemadministrator' => 'platformsecurity',
        'accountadmin' => 'appadministration',
        'appadmin' => 'appadministration',
        'machineleader' => 'productionleader',
        'operator' => 'productionworker',
        'productionoperator' => 'productionworker',
        'assemblyoperator' => 'assemblyworker',
        'qcoperator' => 'qcworker',
        'dispatchoperator' => 'dispatchworker',
        'viewer' => 'readonlyobserver',
        'supervisor' => 'manufacturingplanner',
        'manager' => 'manufacturingplanner',
    ];

    public const ROLE_DEFAULTS = [
        'platformoperations' => ['authority_role' => 'platform_admin', 'dashboard_type' => 'platform_admin', 'default_app' => 'platform', 'default_landing_page' => '/', 'role_tier' => 'admin', 'assigned_apps' => self::ALL_ENABLED_APPS_TOKEN, 'access_profiles' => 'platform_administration', 'permissions' => 'admin.tools.access,acl.manage'],
        'platformsecurity' => ['authority_role' => 'platform_admin', 'dashboard_type' => 'platform_admin', 'default_app' => 'platform', 'default_landing_page' => '/', 'role_tier' => 'admin', 'assigned_apps' => self::ALL_ENABLED_APPS_TOKEN, 'access_profiles' => 'platform_administration', 'permissions' => 'admin.tools.access,acl.manage'],
        'appadministration' => ['authority_role' => 'app_admin', 'dashboard_type' => 'app_admin', 'default_app' => 'manufacturing', 'default_landing_page' => '/', 'role_tier' => 'editor', 'assigned_apps' => 'manufacturing', 'access_profiles' => 'manufacturing_admin', 'permissions' => 'ops.my_work.view'],
        'productionworker' => ['authority_role' => 'app_user', 'dashboard_type' => 'my_work', 'default_app' => 'manufacturing', 'default_landing_page' => '/', 'role_tier' => 'editor', 'assigned_apps' => 'manufacturing', 'access_profiles' => 'production_operations', 'permissions' => 'ops.my_work.view'],
        'assemblyworker' => ['authority_role' => 'app_user', 'dashboard_type' => 'my_work', 'default_app' => 'manufacturing', 'default_landing_page' => '/', 'role_tier' => 'editor', 'assigned_apps' => 'manufacturing', 'access_profiles' => 'assembly_operations', 'permissions' => 'ops.my_work.view'],
        'qcworker' => ['authority_role' => 'app_user', 'dashboard_type' => 'my_work', 'default_app' => 'manufacturing', 'default_landing_page' => '/', 'role_tier' => 'editor', 'assigned_apps' => 'manufacturing', 'access_profiles' => 'qc_operations', 'permissions' => 'ops.my_work.view'],
        'dispatchworker' => ['authority_role' => 'app_user', 'dashboard_type' => 'my_work', 'default_app' => 'manufacturing', 'default_landing_page' => '/', 'role_tier' => 'editor', 'assigned_apps' => 'manufacturing', 'access_profiles' => 'dispatch_operations', 'permissions' => 'ops.my_work.view'],
        'productionleader' => ['authority_role' => 'app_user', 'dashboard_type' => 'production_leader', 'default_app' => 'manufacturing', 'default_landing_page' => '/', 'role_tier' => 'editor', 'assigned_apps' => 'manufacturing', 'access_profiles' => 'production_coordination', 'permissions' => 'machines.leader.view'],
        'assemblyleader' => ['authority_role' => 'app_user', 'dashboard_type' => 'assembly_leader', 'default_app' => 'manufacturing', 'default_landing_page' => '/', 'role_tier' => 'editor', 'assigned_apps' => 'manufacturing', 'access_profiles' => 'assembly_coordination', 'permissions' => 'ops.my_work.view'],
        'qcleader' => ['authority_role' => 'app_user', 'dashboard_type' => 'qc_leader', 'default_app' => 'manufacturing', 'default_landing_page' => '/', 'role_tier' => 'editor', 'assigned_apps' => 'manufacturing', 'access_profiles' => 'qc_coordination', 'permissions' => 'qc_entries.leader.view'],
        'dispatchleader' => ['authority_role' => 'app_user', 'dashboard_type' => 'dispatch_leader', 'default_app' => 'manufacturing', 'default_landing_page' => '/', 'role_tier' => 'editor', 'assigned_apps' => 'manufacturing', 'access_profiles' => 'dispatch_coordination', 'permissions' => 'dispatch_entries.leader.view'],
        'readonlyobserver' => ['authority_role' => 'app_user', 'dashboard_type' => 'my_work', 'default_app' => 'manufacturing', 'default_landing_page' => '/', 'role_tier' => 'editor', 'assigned_apps' => 'manufacturing', 'access_profiles' => 'readonly_observer', 'permissions' => 'ops.my_work.view'],
        'manufacturingplanner' => ['authority_role' => 'app_user', 'dashboard_type' => 'my_work', 'default_app' => 'manufacturing', 'default_landing_page' => '/', 'role_tier' => 'editor', 'assigned_apps' => 'manufacturing', 'access_profiles' => 'manufacturing_planning', 'permissions' => 'ops.cockpit.view'],
        'sbaio_operator' => ['authority_role' => 'app_user', 'dashboard_type' => 'my_work', 'default_app' => 'sbaio', 'default_landing_page' => '/', 'role_tier' => 'editor', 'assigned_apps' => 'sbaio', 'access_profiles' => 'sbaio_operations', 'permissions' => 'ops.my_work.view'],
        'accountingfollowup' => ['authority_role' => 'app_user', 'dashboard_type' => 'my_work', 'default_app' => 'accounting', 'default_landing_page' => '/', 'role_tier' => 'editor', 'assigned_apps' => 'accounting', 'access_profiles' => 'accounting_approval', 'permissions' => 'ops.my_work.view'],
        'hrprocessing' => ['authority_role' => 'app_user', 'dashboard_type' => 'my_work', 'default_app' => 'hr', 'default_landing_page' => '/', 'role_tier' => 'editor', 'assigned_apps' => 'hr', 'access_profiles' => 'operator_workboard', 'permissions' => 'ops.my_work.view'],
    ];

    public const PROFILE_ACCOUNT_CANONICAL = [
        'platformoperations|platform_admin' => [
            'dashboard_type' => 'platform_admin',
            'default_app' => 'platform',
            'default_landing_page' => '/',
            'alternate_landing_pages' => ['/admin'],
            'recommended_access_profiles' => ['platform_administration'],
            'baseline_module_visibility' => ['admin', 'ops', 'production', 'assembly', 'qc', 'dispatch', 'coverage', 'demands'],
        ],
        'platformsecurity|platform_admin' => [
            'dashboard_type' => 'platform_admin',
            'default_app' => 'platform',
            'default_landing_page' => '/',
            'alternate_landing_pages' => ['/admin'],
            'recommended_access_profiles' => ['platform_administration'],
            'baseline_module_visibility' => ['admin', 'ops'],
        ],
        'appadministration|app_admin' => [
            'dashboard_type' => 'app_admin',
            'default_app' => '',  // resolved at runtime from user's primary assigned business app
            'default_landing_page' => '/',
            'alternate_landing_pages' => ['/admin'],
            'recommended_access_profiles' => ['manufacturing_admin', 'manufacturing_reporting', 'manufacturing_approval'],
            'baseline_module_visibility' => ['ops', 'production', 'assembly', 'qc', 'dispatch', 'coverage', 'demands', 'admin'],
        ],
        'production|app_user' => [
            'dashboard_type' => 'my_work',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'alternate_landing_pages' => [],
            'recommended_access_profiles' => ['production_operations'],
            'baseline_module_visibility' => ['production'],
        ],
        'assembly|app_user' => [
            'dashboard_type' => 'my_work',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'alternate_landing_pages' => [],
            'recommended_access_profiles' => ['assembly_operations'],
            'baseline_module_visibility' => ['assembly'],
        ],
        'qc|app_user' => [
            'dashboard_type' => 'my_work',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'alternate_landing_pages' => [],
            'recommended_access_profiles' => ['qc_operations'],
            'baseline_module_visibility' => ['qc'],
        ],
        'dispatch|app_user' => [
            'dashboard_type' => 'my_work',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'alternate_landing_pages' => [],
            'recommended_access_profiles' => ['dispatch_operations'],
            'baseline_module_visibility' => ['dispatch'],
        ],
        'readonlyobserver|app_user' => [
            'dashboard_type' => 'operator',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'alternate_landing_pages' => [],
            'recommended_access_profiles' => ['readonly_observer'],
            'baseline_module_visibility' => ['production', 'coverage'],
        ],
        'manufacturingplanner|app_user' => [
            'dashboard_type' => 'production_leader',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'alternate_landing_pages' => ['/apps/manufacturing/production-dashboard'],
            'recommended_access_profiles' => ['manufacturing_planning'],
            'baseline_module_visibility' => ['production', 'demands', 'coverage'],
        ],
        'sbaio_operator|app_user' => [
            'dashboard_type' => 'my_work',
            'default_app' => 'sbaio',
            'default_landing_page' => '/',
            'alternate_landing_pages' => [],
            'recommended_access_profiles' => ['sbaio_operations'],
            'baseline_module_visibility' => [],
        ],
        'tvdisplay|tv_display' => [
            'dashboard_type' => 'display',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/displays/user',
            'alternate_landing_pages' => ['/displays/device', '/'],
            'recommended_access_profiles' => ['readonly_observer'],
            'baseline_module_visibility' => ['production', 'assembly', 'qc', 'dispatch'],
        ],
    ];

    public const CROSS_PERMISSION_LEVELS = ['view', 'work', 'approve', 'manage'];

    public const CROSS_FUNCTIONAL_BUNDLES = [
        'cross_order_access' => [
            'label' => 'Order / Planning',
            'levels' => [
                'view' => [
                    'permissions' => ['ops.my_work.view', 'daily_orders.360.view', 'products.360.view'],
                    'view_access' => ['prod_backlog'],
                    'table_access' => ['production_plans'],
                    'chart_access' => ['plan_vs_actual'],
                    'module_visibility' => ['demands', 'coverage', 'production'],
                    'duty_codes' => ['prod_plan_execute'],
                    'access_profiles' => ['manufacturing_planning'],
                ],
                'work' => [
                    'permissions' => ['workflow.production_plan.submit', 'workflow.assembly_plan.submit'],
                    'table_access' => ['production_queue'],
                ],
                'approve' => [
                    'permissions' => ['ops.approval_inbox.view', 'workflow.production_plan.approve', 'workflow.production_plan.reject', 'workflow.production_plan.reopen', 'workflow.assembly_plan.approve', 'workflow.assembly_plan.reject', 'workflow.assembly_plan.reopen'],
                    'duty_codes' => ['approve_governance'],
                ],
                'manage' => [
                    'permissions' => ['ops.cockpit.view', 'ops.notifications.manage'],
                    'table_access' => ['approval_inbox'],
                    'chart_access' => ['ops_pressure'],
                ],
            ],
        ],
        'cross_production_access' => [
            'label' => 'Production',
            'levels' => [
                'view' => [
                    'permissions' => ['ops.my_work.view', 'machines.leader.view'],
                    'view_access' => ['prod_kpi', 'prod_backlog'],
                    'table_access' => ['production_queue', 'production_plans'],
                    'chart_access' => ['throughput_trend'],
                    'module_visibility' => ['production'],
                    'access_profiles' => ['production_operations'],
                ],
                'work' => [
                    'permissions' => ['workflow.production_plan.submit'],
                    'duty_codes' => ['prod_release'],
                ],
                'approve' => [
                    'permissions' => ['workflow.production_plan.approve', 'workflow.production_plan.reject', 'workflow.production_plan.reopen', 'workflow.production_plan.finalize'],
                ],
                'manage' => [
                    'permissions' => ['workflow.production_plan.cancel', 'workflow.production_plan.hold', 'workflow.production_plan.resume'],
                    'chart_access' => ['plan_vs_actual'],
                ],
            ],
        ],
        'cross_assembly_access' => [
            'label' => 'Assembly',
            'levels' => [
                'view' => [
                    'permissions' => ['ops.my_work.view'],
                    'view_access' => ['assembly_queue_view'],
                    'table_access' => ['assembly_queue', 'assembly_plans'],
                    'chart_access' => ['assembly_output'],
                    'module_visibility' => ['assembly'],
                    'access_profiles' => ['assembly_operations'],
                ],
                'work' => [
                    'permissions' => ['workflow.assembly_plan.submit'],
                    'duty_codes' => ['assembly_coordination'],
                ],
                'approve' => [
                    'permissions' => ['workflow.assembly_plan.approve', 'workflow.assembly_plan.reject', 'workflow.assembly_plan.reopen', 'workflow.assembly_plan.finalize'],
                ],
                'manage' => [
                    'permissions' => ['workflow.assembly_plan.cancel', 'workflow.assembly_plan.hold', 'workflow.assembly_plan.resume'],
                ],
            ],
        ],
        'cross_qc_access' => [
            'label' => 'QC',
            'levels' => [
                'view' => [
                    'permissions' => ['ops.my_work.view', 'qc_entries.leader.view'],
                    'view_access' => ['qc_release_board'],
                    'table_access' => ['qc_entries', 'qc_plans'],
                    'chart_access' => ['qc_pass_rate'],
                    'module_visibility' => ['qc'],
                    'access_profiles' => ['qc_operations'],
                ],
                'work' => [
                    'permissions' => ['workflow.qc_entry.submit', 'workflow.qc_entry.reopen'],
                    'duty_codes' => ['qc_release'],
                ],
                'approve' => [
                    'permissions' => ['workflow.qc_entry.approve', 'workflow.qc_entry.reject', 'workflow.qc_entry.finalize'],
                ],
                'manage' => [
                    'permissions' => ['workflow.qc_entry.cancel'],
                ],
            ],
        ],
        'cross_dispatch_access' => [
            'label' => 'Dispatch',
            'levels' => [
                'view' => [
                    'permissions' => ['ops.my_work.view', 'dispatch_entries.leader.view'],
                    'view_access' => ['dispatch_board'],
                    'table_access' => ['dispatch_entries'],
                    'chart_access' => ['dispatch_volume'],
                    'module_visibility' => ['dispatch'],
                    'access_profiles' => ['dispatch_operations', 'dispatch_preparation'],
                ],
                'work' => [
                    'permissions' => ['dispatch_entries.quick_status', 'dispatch_entries.transition', 'workflow.dispatch_entry.submit', 'workflow.dispatch_entry.reopen'],
                    'duty_codes' => ['dispatch_release'],
                ],
                'approve' => [
                    'permissions' => ['workflow.dispatch_entry.approve', 'workflow.dispatch_entry.reject', 'workflow.dispatch_entry.handoff', 'workflow.dispatch_entry.finalize'],
                ],
                'manage' => [
                    'permissions' => ['workflow.dispatch_entry.cancel', 'workflow.dispatch_entry.hold', 'workflow.dispatch_entry.resume'],
                ],
            ],
        ],
    ];

    public const ACCESS_PROFILE_REGISTRY = [
        'manufacturing_planning' => [
            'label' => 'Manufacturing Planning',
            'description' => 'Demand, coverage, and production planning operations.',
            'app' => 'manufacturing',
            'default_dashboard_type' => 'production_leader',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'permissions' => ['ops.my_work.view', 'products.360.view', 'daily_orders.360.view', 'workflow.production_plan.submit', 'workflow.assembly_plan.submit'],
            'view_access' => ['prod_kpi', 'prod_backlog'],
            'table_access' => ['production_queue', 'production_plans'],
            'chart_access' => ['throughput_trend', 'plan_vs_actual'],
            'duty_codes' => ['prod_plan_execute'],
            'module_visibility' => ['production', 'demands', 'coverage'],
            'scope_hints' => ['task_types' => ['production', 'queue_release']],
        ],
        'production_operations' => [
            'label' => 'Production Worker Execution',
            'description' => 'Worker-first production queue execution without leader-only controls.',
            'app' => 'manufacturing',
            'default_dashboard_type' => 'my_work',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'permissions' => ['ops.my_work.view'],
            'view_access' => [],
            'table_access' => ['production_queue'],
            'chart_access' => ['throughput_trend'],
            'duty_codes' => ['prod_plan_execute'],
            'module_visibility' => ['production'],
            'scope_hints' => ['task_types' => ['production']],
        ],
        'production_coordination' => [
            'label' => 'Production Coordination',
            'description' => 'Leader coordination for production queues, machine oversight, and stage flow.',
            'app' => 'manufacturing',
            'default_dashboard_type' => 'production_leader',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'permissions' => ['ops.my_work.view', 'machines.leader.view', 'workflow.production_plan.submit'],
            'view_access' => ['prod_kpi', 'prod_backlog'],
            'table_access' => ['production_queue', 'production_plans'],
            'chart_access' => ['throughput_trend', 'plan_vs_actual'],
            'duty_codes' => ['prod_plan_execute', 'prod_release'],
            'module_visibility' => ['production', 'demands', 'coverage'],
            'scope_hints' => ['task_types' => ['production', 'queue_release']],
        ],
        'assembly_operations' => [
            'label' => 'Assembly Worker Execution',
            'description' => 'Assembly work execution without coordinator-only exception handling.',
            'app' => 'manufacturing',
            'default_dashboard_type' => 'my_work',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'permissions' => ['ops.my_work.view', 'workflow.assembly_plan.submit'],
            'view_access' => ['assembly_queue_view'],
            'table_access' => ['assembly_queue'],
            'chart_access' => [],
            'duty_codes' => [],
            'module_visibility' => ['assembly'],
            'scope_hints' => ['task_types' => ['assembly']],
        ],
        'assembly_coordination' => [
            'label' => 'Assembly Coordination',
            'description' => 'Assembly queue coordination, planning visibility, and handoff oversight.',
            'app' => 'manufacturing',
            'default_dashboard_type' => 'assembly_leader',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'permissions' => ['ops.my_work.view', 'workflow.assembly_plan.submit'],
            'view_access' => ['assembly_queue_view'],
            'table_access' => ['assembly_queue', 'assembly_plans'],
            'chart_access' => ['assembly_output'],
            'duty_codes' => ['assembly_coordination'],
            'module_visibility' => ['assembly', 'demands', 'coverage'],
            'scope_hints' => ['task_types' => ['assembly']],
        ],
        'qc_operations' => [
            'label' => 'QC Worker Execution',
            'description' => 'Worker-first QC processing without leader approval or reopen authority.',
            'app' => 'manufacturing',
            'default_dashboard_type' => 'my_work',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'permissions' => ['ops.my_work.view', 'workflow.qc_entry.submit'],
            'view_access' => [],
            'table_access' => ['qc_entries'],
            'chart_access' => [],
            'duty_codes' => [],
            'module_visibility' => ['qc'],
            'scope_hints' => ['task_types' => ['qc_check']],
        ],
        'qc_coordination' => [
            'label' => 'QC Coordination',
            'description' => 'Leader QC release flow with queue oversight and quality approval actions.',
            'app' => 'manufacturing',
            'default_dashboard_type' => 'qc_leader',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'permissions' => ['ops.my_work.view', 'qc_entries.leader.view', 'workflow.qc_entry.submit', 'workflow.qc_entry.approve', 'workflow.qc_entry.reject', 'workflow.qc_entry.reopen'],
            'view_access' => ['qc_release_board'],
            'table_access' => ['qc_entries', 'qc_plans'],
            'chart_access' => ['qc_pass_rate'],
            'duty_codes' => ['qc_release'],
            'module_visibility' => ['qc', 'coverage'],
            'scope_hints' => ['task_types' => ['qc_check']],
        ],
        'dispatch_operations' => [
            'label' => 'Dispatch Worker Execution',
            'description' => 'Worker dispatch execution with posting and status updates only.',
            'app' => 'manufacturing',
            'default_dashboard_type' => 'my_work',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'permissions' => ['ops.my_work.view', 'dispatch_entries.quick_status', 'dispatch_entries.transition', 'workflow.dispatch_entry.submit'],
            'view_access' => [],
            'table_access' => ['dispatch_entries'],
            'chart_access' => [],
            'duty_codes' => [],
            'module_visibility' => ['dispatch'],
            'scope_hints' => ['task_types' => ['dispatch', 'shipment']],
        ],
        'dispatch_coordination' => [
            'label' => 'Dispatch Coordination',
            'description' => 'Leader dispatch control with approvals, handoff, and outbound exception management.',
            'app' => 'manufacturing',
            'default_dashboard_type' => 'dispatch_leader',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'permissions' => ['ops.my_work.view', 'dispatch_entries.leader.view', 'dispatch_entries.quick_status', 'dispatch_entries.transition', 'workflow.dispatch_entry.submit', 'workflow.dispatch_entry.approve', 'workflow.dispatch_entry.reject', 'workflow.dispatch_entry.reopen', 'workflow.dispatch_entry.hold', 'workflow.dispatch_entry.resume', 'workflow.dispatch_entry.finalize', 'workflow.dispatch_entry.cancel', 'workflow.dispatch_entry.handoff'],
            'view_access' => ['dispatch_board'],
            'table_access' => ['dispatch_entries'],
            'chart_access' => ['dispatch_volume'],
            'duty_codes' => ['dispatch_release'],
            'module_visibility' => ['dispatch', 'coverage'],
            'scope_hints' => ['task_types' => ['dispatch', 'shipment']],
        ],
        'dispatch_preparation' => [
            'label' => 'Dispatch Preparation',
            'description' => 'Packaging and dispatch pre-check workflow.',
            'app' => 'manufacturing',
            'default_dashboard_type' => 'my_work',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'permissions' => ['ops.my_work.view'],
            'view_access' => ['dispatch_board'],
            'table_access' => ['dispatch_entries'],
            'chart_access' => ['dispatch_volume'],
            'duty_codes' => ['dispatch_release'],
            'module_visibility' => ['dispatch'],
            'scope_hints' => ['task_types' => ['dispatch']],
        ],
        'readonly_observer' => [
            'label' => 'Readonly Observer',
            'description' => 'Read-only visibility into manufacturing operations.',
            'app' => 'manufacturing',
            'default_dashboard_type' => 'my_work',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'permissions' => ['ops.my_work.view'],
            'view_access' => ['prod_backlog', 'dispatch_board'],
            'table_access' => ['production_queue', 'qc_entries', 'dispatch_entries'],
            'chart_access' => ['throughput_trend', 'qc_pass_rate', 'dispatch_volume'],
            'duty_codes' => ['read_only'],
            'module_visibility' => ['production', 'qc', 'dispatch', 'coverage'],
            'scope_hints' => [],
        ],
        'materials_readonly' => [
            'label' => 'Material Stock Readonly',
            'description' => 'Readonly material stock and coverage visibility without planning, orders, capacity, or cost access.',
            'app' => 'manufacturing',
            'default_dashboard_type' => 'my_work',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'permissions' => ['ops.my_work.view', 'materials.stock.view', 'materials.coverage.view'],
            'view_access' => [],
            'table_access' => [],
            'chart_access' => [],
            'duty_codes' => ['read_only'],
            'module_visibility' => ['materials'],
            'scope_hints' => [],
        ],
        'manufacturing_admin' => [
            'label' => 'Manufacturing Admin',
            'description' => 'App-level manufacturing administration and control.',
            'app' => 'manufacturing',
            'default_dashboard_type' => 'app_admin',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/admin',
            'permissions' => ['ops.my_work.view', 'ops.notifications.view', 'ops.notifications.manage', 'ops.approval_inbox.view', 'daily_orders.index.view', 'materials.admin', 'materials.master.manage', 'materials.planning.manage', 'materials.orders.manage', 'materials.stock.adjust', 'materials.capacity.manage', 'materials.cost.manage', 'materials.stock.view', 'materials.coverage.view'],
            'view_access' => ['governance_board', 'platform_health'],
            'table_access' => ['approval_inbox', 'route_registry'],
            'chart_access' => ['ops_pressure'],
            'duty_codes' => ['approve_governance'],
            'module_visibility' => ['production', 'assembly', 'qc', 'dispatch', 'demands', 'coverage', 'materials', 'ops'],
            'scope_hints' => [],
        ],
        'manufacturing_reporting' => [
            'label' => 'Manufacturing Reporting',
            'description' => 'KPI/reporting visibility across manufacturing stages.',
            'app' => 'manufacturing',
            'default_dashboard_type' => 'my_work',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'permissions' => ['ops.my_work.view', 'products.360.view', 'daily_orders.360.view', 'daily_orders.index.view'],
            'view_access' => ['prod_kpi', 'dispatch_board', 'qc_release_board'],
            'table_access' => ['production_plans', 'qc_entries', 'dispatch_entries'],
            'chart_access' => ['throughput_trend', 'qc_pass_rate', 'dispatch_volume'],
            'duty_codes' => [],
            'module_visibility' => ['production', 'qc', 'dispatch', 'coverage', 'demands'],
            'scope_hints' => [],
        ],
        'manufacturing_approval' => [
            'label' => 'Manufacturing Approval',
            'description' => 'Approval inbox and governance workflow authority.',
            'app' => 'manufacturing',
            'default_dashboard_type' => 'my_work',
            'default_app' => 'manufacturing',
            'default_landing_page' => '/',
            'permissions' => ['ops.my_work.view', 'ops.approval_inbox.view', 'workflow.production_plan.approve', 'workflow.production_plan.reject', 'workflow.production_plan.reopen', 'workflow.production_plan.hold', 'workflow.production_plan.resume', 'workflow.production_plan.finalize', 'workflow.production_plan.cancel', 'workflow.assembly_plan.approve', 'workflow.assembly_plan.reject', 'workflow.assembly_plan.reopen', 'workflow.assembly_plan.hold', 'workflow.assembly_plan.resume', 'workflow.assembly_plan.finalize', 'workflow.assembly_plan.cancel', 'workflow.qc_entry.approve', 'workflow.qc_entry.reject', 'workflow.qc_entry.reopen', 'workflow.qc_entry.finalize', 'workflow.qc_entry.cancel', 'workflow.dispatch_entry.approve', 'workflow.dispatch_entry.reject', 'workflow.dispatch_entry.reopen', 'workflow.dispatch_entry.hold', 'workflow.dispatch_entry.resume', 'workflow.dispatch_entry.finalize', 'workflow.dispatch_entry.cancel', 'workflow.dispatch_entry.handoff'],
            'view_access' => ['governance_board'],
            'table_access' => ['approval_inbox'],
            'chart_access' => ['ops_pressure'],
            'duty_codes' => ['approve_governance'],
            'module_visibility' => ['ops', 'production', 'qc', 'dispatch'],
            'scope_hints' => [],
        ],
    ];

    public const APP_ADMIN_ONLY_ACCESS_PROFILES = [
        'manufacturing_admin',
        'manufacturing_approval',
        'manufacturing_suite_admin',
    ];

    public const LEADER_ACCESS_PROFILES = [
        'manufacturing_planning',
        'production_coordination',
        'assembly_coordination',
        'qc_coordination',
        'dispatch_coordination',
        'manufacturing_planning_control',
    ];

    public const APP_ADMIN_ONLY_PERMISSION_TOKENS = [
        'ops.notifications.manage',
        'ops.audit_explorer.view',
        'daily_orders.index.view',
        'materials.admin',
        'materials.master.manage',
        'materials.planning.manage',
        'materials.orders.manage',
        'materials.stock.adjust',
        'materials.capacity.manage',
        'materials.cost.manage',
    ];

    public const LEADER_ONLY_PERMISSION_TOKENS = [
        'ops.handoff.assign_owner',
        'ops.handoff.escalate',
        'ops.cockpit.view',
        'ops.approval_inbox.view',
        'machines.leader.view',
        'qc_entries.leader.view',
        'dispatch_entries.leader.view',
        'workflow.production_plan.submit',
        'workflow.production_plan.approve',
        'workflow.production_plan.reject',
        'workflow.production_plan.reopen',
        'workflow.production_plan.hold',
        'workflow.production_plan.resume',
        'workflow.production_plan.finalize',
        'workflow.production_plan.cancel',
        'workflow.production_plan.override_lock',
        'workflow.assembly_plan.approve',
        'workflow.assembly_plan.reject',
        'workflow.assembly_plan.reopen',
        'workflow.assembly_plan.hold',
        'workflow.assembly_plan.resume',
        'workflow.assembly_plan.finalize',
        'workflow.assembly_plan.cancel',
        'workflow.qc_entry.approve',
        'workflow.qc_entry.reject',
        'workflow.qc_entry.reopen',
        'workflow.qc_entry.finalize',
        'workflow.qc_entry.cancel',
        'workflow.qc_entry.override_lock',
        'workflow.dispatch_entry.approve',
        'workflow.dispatch_entry.reject',
        'workflow.dispatch_entry.reopen',
        'workflow.dispatch_entry.hold',
        'workflow.dispatch_entry.resume',
        'workflow.dispatch_entry.finalize',
        'workflow.dispatch_entry.cancel',
        'workflow.dispatch_entry.handoff',
        'workflow.dispatch_entry.override_lock',
    ];

    public const APP_USER_ASSIGNED_APP_BASELINE_PERMISSIONS = [
        'ops.my_work.view',
        'ops.handoff.view',
        'ops.notifications.view',
    ];

    public static function governanceAppRegistry(): array
    {
        $enabledMap = UserPathClassificationService::enabledAppMap();
        $labels = [];
        foreach (array_keys($enabledMap) as $appKey) {
            $canonicalKey = self::canonicalAppKey((string)$appKey);
            if ($canonicalKey === '') {
                continue;
            }
            $labels[$canonicalKey] = self::appDisplayLabel($canonicalKey);
        }

        $statusByKey = [];
        $appTypeByKey = [];
        try {
            $rows = DB::fetchAll('SELECT app_key, status, app_type FROM core_apps', []);
            foreach ($rows as $row) {
                $key = self::canonicalAppKey((string)($row['app_key'] ?? ''));
                if ($key === '') {
                    continue;
                }
                $status = strtolower(trim((string)($row['status'] ?? 'enabled')));
                $statusByKey[$key] = $status;
                $appTypeByKey[$key] = strtolower(trim((string)($row['app_type'] ?? '')));
                if ($status === 'enabled' && !isset($labels[$key])) {
                    $labels[$key] = self::appDisplayLabel($key);
                }
            }
        } catch (\Throwable $e) {
            // Fall back to static app options when registry table is unavailable.
        }

        if ($labels === []) {
            $labels['platform'] = self::appDisplayLabel('platform');
        }

        $out = [];
        foreach ($labels as $key => $label) {
            $status = (string)($statusByKey[$key] ?? 'enabled');
            $out[] = [
                'key'      => (string)$key,
                'label'    => (string)$label,
                'enabled'  => true,
                'status'   => $status,
                'app_type' => (string)($appTypeByKey[$key] ?? ''),
            ];
        }

        usort($out, static function (array $a, array $b): int {
            return strcmp((string)($a['label'] ?? ''), (string)($b['label'] ?? ''));
        });

        return $out;
    }

    public static function allEnabledGovernanceAppKeys(): array
    {
        $keys = [];
        foreach (self::governanceAppRegistry() as $app) {
            $key = self::canonicalAppKey((string)($app['key'] ?? ''));
            if ($key === '') {
                continue;
            }
            $appType = strtolower(trim((string)($app['app_type'] ?? '')));
            if ($appType === 'framework' && $key !== 'platform') {
                continue;
            }
            $keys[$key] = $key;
        }

        return array_values($keys);
    }

    public static function appDisplayLabel(string $appKey): string
    {
        $key = strtolower(trim($appKey));
        return match ($key) {
            'platform', 'erp_core' => 'Platform',
            'sbaio' => 'SBAIO',
            'hr' => 'HR',
            default => ucwords(str_replace('_', ' ', $key)),
        };
    }

    public static function accessProfileRegistry(): array
    {
        return array_merge(self::ACCESS_PROFILE_REGISTRY, SuitePermissionTemplateService::accessProfileTemplates());
    }

    public static function legacyTierForAccountType(string $authorityRole): string
    {
        return $authorityRole === 'platform_admin' ? 'admin' : 'editor';
    }

    public static function normalizeAccountType(string $authorityRole, string $legacyRole, string $legacyTier = '', string $defaultApp = ''): string
    {
        $normalized = strtolower(trim($authorityRole));
        if (in_array($normalized, self::VALID_ACCOUNT_TYPES, true)) {
            return $normalized;
        }

        $roleSlug = self::roleSlug($legacyRole);
        $tier = strtolower(trim($legacyTier));
        $app = strtolower(trim($defaultApp));

        if (in_array($roleSlug, ['admin', 'platform_admin', 'sysadmin', 'systemadmin', 'systemadministrator'], true)) {
            return 'platform_admin';
        }

        if ($roleSlug === 'accountadmin' || $roleSlug === 'appadmin') {
            return 'app_admin';
        }

        if ($tier === 'admin' && $app !== '' && $app !== 'platform' && $app !== 'erp_core') {
            return 'app_admin';
        }

        if (str_contains($roleSlug, 'admin') && !in_array($roleSlug, ['admin', 'platform_admin', 'sysadmin', 'systemadmin', 'systemadministrator'], true)) {
            return 'app_admin';
        }

        return 'app_user';
    }

    public static function normalizeAccountClass(string $accountClass, string $authorityRole, string $role = ''): string
    {
        $key = strtolower(trim($accountClass));
        if (isset(self::ACCOUNT_CLASSES[$key])) {
            return $key;
        }

        $roleSlug = self::roleSlug($role);
        if (in_array($roleSlug, ['platformoperations', 'admin', 'platform_admin'], true)) {
            return 'platform_operations';
        }
        if (in_array($roleSlug, ['platformsecurity', 'sysadmin', 'systemadmin', 'systemadministrator'], true)) {
            return 'platform_security';
        }
        if (in_array($roleSlug, ['appadministration', 'accountadmin', 'appadmin'], true)) {
            return 'app_administration';
        }

        return match (strtolower(trim($authorityRole))) {
            'platform_admin' => 'platform_operations',
            'app_admin' => 'app_administration',
            default => 'app_user',
        };
    }

    public static function accountTypeForAccountClass(string $accountClass, string $fallback): string
    {
        return match ($accountClass) {
            'platform_operations', 'platform_security' => 'platform_admin',
            'app_administration' => 'app_admin',
            'tv_display' => 'tv_display',
            'app_user' => 'app_user',
            default => $fallback,
        };
    }

    public static function accountClassForAccountType(string $authorityRole): string
    {
        return match (strtolower(trim($authorityRole))) {
            'platform_admin' => 'platform_operations',
            'app_admin' => 'app_administration',
            'tv_display' => 'tv_display',
            default => 'app_user',
        };
    }

    public static function composeAccountClassDefaults(string $accountClass): array
    {
        return self::ACCOUNT_CLASS_BASELINES[$accountClass] ?? (self::ACCOUNT_CLASS_BASELINES['app_user'] ?? []);
    }

    public static function composeAssignedAppsDefaults(array $apps): array
    {
        $bundle = [
            'permissions' => '',
            'view_access' => '',
            'table_access' => '',
            'chart_access' => '',
            'duty_codes' => '',
            'module_visibility' => '',
        ];

        $appSet = [];
        foreach ($apps as $app) {
            $k = strtolower(trim($app));
            if ($k !== '') {
                $appSet[$k] = $k;
            }
        }

        // Keep diagnostics aligned with runtime app-grant policy.
        $appPermissionGrants = AclPolicy::appPermissionGrants();
        foreach ($appSet as $appKey) {
            $grants = (array)($appPermissionGrants[$appKey] ?? []);
            if ($grants === []) {
                continue;
            }
            $bundle['permissions'] = self::mergeTokenCsv($bundle['permissions'], implode(',', $grants));
        }

        if (isset($appSet['manufacturing'])) {
            // App assignment alone should not widen a user's operational workspace.
            // Surface visibility comes from modeled access profiles, not broad app-level fallbacks.
            $bundle['permissions'] = self::mergeTokenCsv($bundle['permissions'], 'ops.my_work.view');
        }
        if (isset($appSet['platform'])) {
            $bundle['module_visibility'] = self::mergeTokenCsv($bundle['module_visibility'], 'ops');
            $bundle['permissions'] = self::mergeTokenCsv($bundle['permissions'], 'ops.my_work.view');
        }

        return $bundle;
    }

    public static function normalizeAssignedAppDefaultsForContext(array $bundle, string $authorityRole, string $dashboardType): array
    {
        $authorityRole = strtolower(trim($authorityRole));
        if ($authorityRole !== 'app_user') {
            return $bundle;
        }

        $permissions = self::normalizePermissionTokensForContext(
            self::csvTokens((string)($bundle['permissions'] ?? '')),
            $authorityRole,
            $dashboardType
        );

        if ($authorityRole === 'app_user') {
            $permissions = array_values(array_intersect(
                self::APP_USER_ASSIGNED_APP_BASELINE_PERMISSIONS,
                $permissions
            ));
        }

        $bundle['permissions'] = implode(',', $permissions);

        return $bundle;
    }

    public static function resolveRolePackKeys(string $csv): array
    {
        return self::resolveAccessProfileKeys($csv);
    }

    public static function normalizeDashboardType(string $dashboardType, string $authorityRole, string $legacyRole): string
    {
        $type = strtolower(trim($dashboardType));
        $roleSlug = self::roleSlug($legacyRole);

        if ($authorityRole === 'platform_admin') {
            if (in_array($type, ['platform_admin', 'admin', 'itadmin', 'sysadmin'], true)) {
                return 'platform_admin';
            }
            return 'platform_admin';
        }

        if ($authorityRole === 'app_admin') {
            if (in_array($type, ['app_admin', 'accountadmin'], true)) {
                return 'app_admin';
            }
            return 'app_admin';
        }

        if ($authorityRole === 'tv_display') {
            return 'display';
        }

        if (in_array($type, self::APP_USER_DASHBOARD_TYPES, true)) {
            return $type;
        }

        return match ($roleSlug) {
            'operator', 'viewer' => 'my_work',
            'assemblyleader' => 'assembly_leader',
            'qcleader' => 'qc_leader',
            'dispatchleader' => 'dispatch_leader',
            default => 'my_work',
        };
    }

    public static function csvTokens(string $csv): array
    {
        $parts = preg_split('/\s*,\s*/', strtolower(trim($csv))) ?: [];
        $tokens = [];
        foreach ($parts as $part) {
            $token = trim($part);
            if ($token === '' || !preg_match('/^[a-z0-9_.:-]+$/', $token)) {
                continue;
            }
            $tokens[$token] = $token;
        }
        return array_values($tokens);
    }

    public static function resolveAccessProfileKeys(string $csv): array
    {
        $registry = self::accessProfileRegistry();
        $tokens = self::csvTokens($csv);
        $resolved = [];
        foreach ($tokens as $token) {
            if (isset($registry[$token])) {
                $resolved[$token] = $token;
            }
        }
        return array_values($resolved);
    }

    public static function normalizeAccessProfileKeysForContext(array $profileKeys, string $authorityRole, string $dashboardType): array
    {
        $normalized = [];
        $authorityRole = strtolower(trim($authorityRole));
        $dashboardType = strtolower(trim($dashboardType));
        $isWorkerWorkspace = $authorityRole === 'app_user' && in_array($dashboardType, ['my_work', 'operator'], true);

        foreach ($profileKeys as $key) {
            $profileKey = strtolower(trim($key));
            if ($profileKey === '') {
                continue;
            }

            if ($authorityRole !== 'app_admin' && $authorityRole !== 'platform_admin' && in_array($profileKey, self::APP_ADMIN_ONLY_ACCESS_PROFILES, true)) {
                continue;
            }

            if ($isWorkerWorkspace && in_array($profileKey, self::LEADER_ACCESS_PROFILES, true)) {
                continue;
            }

            $normalized[$profileKey] = $profileKey;
        }

        return array_values($normalized);
    }

    public static function normalizePermissionTokensForContext(array $permissionTokens, string $authorityRole, string $dashboardType): array
    {
        $normalized = [];
        $authorityRole = strtolower(trim($authorityRole));
        $dashboardType = strtolower(trim($dashboardType));
        $isWorkerWorkspace = $authorityRole === 'app_user' && in_array($dashboardType, ['my_work', 'operator'], true);

        foreach ($permissionTokens as $token) {
            $permission = strtolower(trim($token));
            if ($permission === '') {
                continue;
            }

            if ($authorityRole !== 'app_admin' && $authorityRole !== 'platform_admin' && in_array($permission, self::APP_ADMIN_ONLY_PERMISSION_TOKENS, true)) {
                continue;
            }

            if ($isWorkerWorkspace && in_array($permission, self::LEADER_ONLY_PERMISSION_TOKENS, true)) {
                continue;
            }

            $normalized[$permission] = $permission;
        }

        return array_values($normalized);
    }

    public static function composeAccessProfileDefaults(array $profileKeys): array
    {
        $bundle = [
            'assigned_apps' => '',
            'permissions' => '',
            'view_access' => '',
            'table_access' => '',
            'chart_access' => '',
            'duty_codes' => '',
            'module_visibility' => '',
            'task_types' => '',
            'notification_surfaces' => '',
            'home_widgets' => '',
            'default_dashboard_type' => '',
            'default_app' => '',
            'default_landing_page' => '',
        ];

        $assignedApps = [];
        $permissions = [];
        $viewAccess = [];
        $tableAccess = [];
        $chartAccess = [];
        $dutyCodes = [];
        $moduleVisibility = [];
        $taskTypes = [];

        foreach ($profileKeys as $key) {
            $profile = self::accessProfileRegistry()[$key] ?? null;
            if (!is_array($profile)) {
                continue;
            }

            $app = strtolower(trim((string)($profile['app'] ?? '')));
            if ($app !== '') {
                $assignedApps[$app] = $app;
            }

            foreach ((array)($profile['permissions'] ?? []) as $token) {
                $v = strtolower(trim((string)$token));
                if ($v !== '') {
                    $permissions[$v] = $v;
                }
            }
            foreach ((array)($profile['view_access'] ?? []) as $token) {
                $v = strtolower(trim((string)$token));
                if ($v !== '') {
                    $viewAccess[$v] = $v;
                }
            }
            foreach ((array)($profile['table_access'] ?? []) as $token) {
                $v = strtolower(trim((string)$token));
                if ($v !== '') {
                    $tableAccess[$v] = $v;
                }
            }
            foreach ((array)($profile['chart_access'] ?? []) as $token) {
                $v = strtolower(trim((string)$token));
                if ($v !== '') {
                    $chartAccess[$v] = $v;
                }
            }
            foreach ((array)($profile['duty_codes'] ?? []) as $token) {
                $v = strtolower(trim((string)$token));
                if ($v !== '') {
                    $dutyCodes[$v] = $v;
                }
            }
            foreach ((array)($profile['module_visibility'] ?? []) as $token) {
                $v = UserPathClassificationService::normalizeModuleKey((string)$token);
                if ($v !== '') {
                    $moduleVisibility[$v] = $v;
                }
            }
            foreach ((array)(($profile['scope_hints'] ?? [])['task_types'] ?? []) as $token) {
                $v = strtolower(trim((string)$token));
                if ($v !== '') {
                    $taskTypes[$v] = $v;
                }
            }

            if ($bundle['default_dashboard_type'] === '' && trim((string)($profile['default_dashboard_type'] ?? '')) !== '') {
                $bundle['default_dashboard_type'] = strtolower(trim((string)$profile['default_dashboard_type']));
            }
            if ($bundle['default_app'] === '' && trim((string)($profile['default_app'] ?? '')) !== '') {
                $bundle['default_app'] = strtolower(trim((string)$profile['default_app']));
            }
            if ($bundle['default_landing_page'] === '' && trim((string)($profile['default_landing_page'] ?? '')) !== '') {
                $bundle['default_landing_page'] = trim((string)$profile['default_landing_page']);
            }
        }

        $bundle['assigned_apps'] = implode(',', array_values($assignedApps));
        $bundle['permissions'] = implode(',', array_values($permissions));
        $bundle['view_access'] = implode(',', array_values($viewAccess));
        $bundle['table_access'] = implode(',', array_values($tableAccess));
        $bundle['chart_access'] = implode(',', array_values($chartAccess));
        $bundle['duty_codes'] = implode(',', array_values($dutyCodes));
        $bundle['module_visibility'] = implode(',', array_values($moduleVisibility));
        $bundle['task_types'] = implode(',', array_values($taskTypes));

        return $bundle;
    }

    public static function parseCrossFunctionalAccess(string $csv): array
    {
        $pairs = preg_split('/\s*,\s*/', trim($csv)) ?: [];
        $out = [];
        foreach ($pairs as $pair) {
            $entry = strtolower(trim($pair));
            if ($entry === '') {
                continue;
            }
            $parts = explode(':', $entry, 2);
            $bundle = trim((string)($parts[0] ?? ''));
            $level = trim((string)($parts[1] ?? 'view'));
            if (!isset(self::CROSS_FUNCTIONAL_BUNDLES[$bundle])) {
                continue;
            }
            if (!in_array($level, self::CROSS_PERMISSION_LEVELS, true)) {
                $level = 'view';
            }
            $out[$bundle] = $level;
        }
        ksort($out);
        return $out;
    }

    public static function serializeCrossFunctionalAccess(array $grants): string
    {
        $pairs = [];
        foreach ($grants as $bundle => $level) {
            $bundleKey = strtolower(trim((string)$bundle));
            $levelKey = strtolower(trim((string)$level));
            if (!isset(self::CROSS_FUNCTIONAL_BUNDLES[$bundleKey])) {
                continue;
            }
            if (!in_array($levelKey, self::CROSS_PERMISSION_LEVELS, true)) {
                $levelKey = 'view';
            }
            $pairs[] = $bundleKey . ':' . $levelKey;
        }
        sort($pairs);
        return implode(',', $pairs);
    }

    public static function composeCrossFunctionalDefaults(array $grants): array
    {
        $bundle = [
            'assigned_apps' => '',
            'permissions' => '',
            'view_access' => '',
            'table_access' => '',
            'chart_access' => '',
            'duty_codes' => '',
            'module_visibility' => '',
            'access_profiles' => '',
        ];

        $assignedApps = [];
        $permissions = [];
        $viewAccess = [];
        $tableAccess = [];
        $chartAccess = [];
        $dutyCodes = [];
        $moduleVisibility = [];
        $accessProfiles = [];

        foreach ($grants as $bundleKey => $level) {
            $cfg = self::CROSS_FUNCTIONAL_BUNDLES[$bundleKey] ?? null;
            if (!is_array($cfg)) {
                continue;
            }
            $targetLevel = strtolower(trim((string)$level));
            if (!in_array($targetLevel, self::CROSS_PERMISSION_LEVELS, true)) {
                $targetLevel = 'view';
            }
            $targetRank = array_search($targetLevel, self::CROSS_PERMISSION_LEVELS, true);
            if ($targetRank === false) {
                $targetRank = 0;
            }

            foreach (self::CROSS_PERMISSION_LEVELS as $idx => $candidateLevel) {
                if ($idx > $targetRank) {
                    break;
                }
                $caps = (array)($cfg['levels'][$candidateLevel] ?? []);
                foreach ((array)($caps['permissions'] ?? []) as $v) {
                    $k = strtolower(trim((string)$v));
                    if ($k !== '') {
                        $permissions[$k] = $k;
                    }
                }
                foreach ((array)($caps['view_access'] ?? []) as $v) {
                    $k = strtolower(trim((string)$v));
                    if ($k !== '') {
                        $viewAccess[$k] = $k;
                    }
                }
                foreach ((array)($caps['table_access'] ?? []) as $v) {
                    $k = strtolower(trim((string)$v));
                    if ($k !== '') {
                        $tableAccess[$k] = $k;
                    }
                }
                foreach ((array)($caps['chart_access'] ?? []) as $v) {
                    $k = strtolower(trim((string)$v));
                    if ($k !== '') {
                        $chartAccess[$k] = $k;
                    }
                }
                foreach ((array)($caps['duty_codes'] ?? []) as $v) {
                    $k = strtolower(trim((string)$v));
                    if ($k !== '') {
                        $dutyCodes[$k] = $k;
                    }
                }
                foreach ((array)($caps['module_visibility'] ?? []) as $v) {
                    $k = UserPathClassificationService::normalizeModuleKey((string)$v);
                    if ($k !== '') {
                        $moduleVisibility[$k] = $k;
                    }
                }
                foreach ((array)($caps['access_profiles'] ?? []) as $v) {
                    $k = strtolower(trim((string)$v));
                    if ($k !== '') {
                        $accessProfiles[$k] = $k;
                    }
                }
                $assignedApps['manufacturing'] = 'manufacturing';
            }
        }

        $bundle['assigned_apps'] = implode(',', array_values($assignedApps));
        $bundle['permissions'] = implode(',', array_values($permissions));
        $bundle['view_access'] = implode(',', array_values($viewAccess));
        $bundle['table_access'] = implode(',', array_values($tableAccess));
        $bundle['chart_access'] = implode(',', array_values($chartAccess));
        $bundle['duty_codes'] = implode(',', array_values($dutyCodes));
        $bundle['module_visibility'] = implode(',', array_values($moduleVisibility));
        $bundle['access_profiles'] = implode(',', array_values($accessProfiles));

        return $bundle;
    }

    public static function mergeTokenCsv(string $profileCsv, string $explicitCsv): string
    {
        $merged = [];
        foreach (self::csvTokens($profileCsv) as $token) {
            $merged[$token] = $token;
        }
        foreach (self::csvTokens($explicitCsv) as $token) {
            $merged[$token] = $token;
        }
        return implode(',', array_values($merged));
    }

    public static function resolveDefaultApp(string $defaultApp, string $fallback = ''): string
    {
        $candidate = self::canonicalAppKey($defaultApp);
        if ($candidate !== '') {
            return $candidate;
        }

        $fallback = self::canonicalAppKey($fallback);
        return $fallback !== '' ? $fallback : '';
    }

    public static function resolveAssignedApps(string $assignedApps, string $defaultApp = '', string $fallback = ''): array
    {
        $apps = self::csvTokens($assignedApps);
        if (empty($apps)) {
            $apps = self::csvTokens($fallback);
        }

        if (in_array(self::ALL_ENABLED_APPS_TOKEN, $apps, true)) {
            $apps = array_values(array_unique(array_merge(
                array_filter($apps, static fn (string $app): bool => $app !== self::ALL_ENABLED_APPS_TOKEN),
                self::allEnabledGovernanceAppKeys()
            )));
        }

        $default = self::resolveDefaultApp($defaultApp, $fallback);
        if ($default !== '' && !in_array($default, $apps, true)) {
            $apps[] = $default;
        }

        $normalized = [];
        foreach ($apps as $app) {
            $key = self::canonicalAppKey($app);
            if ($key === '') {
                continue;
            }
            $normalized[$key] = $key;
        }

        return array_values($normalized);
    }

    public static function canonicalAppKey(string $app): string
    {
        $normalized = strtolower(trim($app));
        if ($normalized === 'erp_core') {
            return 'platform';
        }

        return $normalized;
    }

    public static function normalizeOperationalRole(string $profile): string
    {
        $raw = preg_replace('/[^a-zA-Z0-9 _-]/', '', trim($profile)) ?? '';
        if ($raw === '') {
            return 'Production Leader';
        }

        $slug = self::roleSlug($raw);
        $canonicalSlug = self::OPERATIONAL_ROLE_ALIASES[$slug] ?? $slug;
        foreach (self::OPERATIONAL_ROLES as $allowed) {
            if (self::roleSlug($allowed) === $canonicalSlug) {
                return $allowed;
            }
        }

        return ucwords(strtolower($raw));
    }

    public static function operationalProfileSlug(string $profile): string
    {
        $slug = self::roleSlug($profile);
        return self::OPERATIONAL_ROLE_ALIASES[$slug] ?? $slug;
    }

    public static function nullIfEmpty(string $v): ?string
    {
        $v = trim($v);
        return $v === '' ? null : $v;
    }

    public static function suggestedDefaultsForRole(string $role, ?string $authorityRole = null): array
    {
        $slug = self::operationalProfileSlug($role);
        $fallback = self::ROLE_DEFAULTS[$slug] ?? [
            'authority_role' => 'app_user',
            'dashboard_type' => 'my_work',
            'default_app' => '',
            'default_landing_page' => '/',
            'assigned_apps' => '',
            'access_profiles' => '',
            'permissions' => 'ops.my_work.view',
            'role_tier' => 'editor',
        ];

        $targetAccount = strtolower(trim((string)($authorityRole ?? (string)($fallback['authority_role'] ?? 'app_user'))));
        $canonical = self::canonicalMappingForProfileAccount($role, $targetAccount);
        if ($canonical === null) {
            return $fallback;
        }

        $recommendedProfiles = self::resolveAccessProfileKeys(implode(',', (array)($canonical['recommended_access_profiles'] ?? [])));

        return [
            'authority_role' => $targetAccount,
            'dashboard_type' => (string)($canonical['dashboard_type'] ?? (string)($fallback['dashboard_type'] ?? 'my_work')),
            'default_app' => (string)($canonical['default_app'] ?? (string)($fallback['default_app'] ?? '')),
            'default_landing_page' => (string)($canonical['default_landing_page'] ?? (string)($fallback['default_landing_page'] ?? '/')),
            'role_tier' => self::legacyTierForAccountType($targetAccount),
            'assigned_apps' => (string)($canonical['default_app'] ?? (string)($fallback['assigned_apps'] ?? '')),
            'access_profiles' => implode(',', $recommendedProfiles),
            'permissions' => (string)($fallback['permissions'] ?? 'ops.my_work.view'),
            'baseline_module_visibility' => implode(',', (array)($canonical['baseline_module_visibility'] ?? [])),
            'alternate_landing_pages' => (array)($canonical['alternate_landing_pages'] ?? []),
        ];
    }

    public static function normalizeMode(string $mode): string
    {
        return strtolower(trim($mode)) === 'manual' ? 'manual' : 'auto';
    }

    public static function canonicalMappingForProfileAccount(string $profile, string $authorityRole): ?array
    {
        $slug = self::operationalProfileSlug($profile);
        $key = $slug . '|' . strtolower(trim($authorityRole));
        $cfg = self::PROFILE_ACCOUNT_CANONICAL[$key] ?? null;
        return is_array($cfg) ? $cfg : null;
    }

    public static function roleSlug(string $role): string
    {
        $flat = strtolower(trim($role));
        return preg_replace('/[^a-z0-9]+/', '', $flat) ?? '';
    }
}
