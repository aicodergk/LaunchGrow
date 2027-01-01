<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\BillingController;
use App\Controllers\CategoryController;
use App\Controllers\CommunityController;
use App\Controllers\HealthController;
use App\Controllers\LaunchController;
use App\Controllers\LaunchpadController;
use App\Controllers\OrganizationController;
use App\Controllers\ProductController;
use App\Controllers\RazorpayController;
use App\Controllers\UploadController;
use App\Controllers\UserController;
use App\Controllers\WorkspaceController;
use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Middleware\SuperAdminMiddleware;
use App\Middleware\TenantMiddleware;
use App\Repositories\AdminRepository;
use App\Repositories\BillingRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\CommunityWorkspaceRepository;
use App\Repositories\EngagementRepository;
use App\Repositories\LaunchpadRepository;
use App\Repositories\LaunchRepository;
use App\Repositories\OrganizationRepository;
use App\Repositories\ProductRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\CategoryService;
use App\Services\LaunchService;
use App\Services\OrganizationService;
use App\Services\PlanQuotaService;
use App\Services\ProductService;
use App\Services\RazorpayService;
use App\Support\AuditLogger;
use App\Support\Database;
use App\Support\SessionManager;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app, array $config): void {
    $pdo = fn (): \PDO => Database::connect($config['db']);
    /** @var SessionManager $session */
    $session = $config['session'];

    $audit = new AuditLogger($pdo);

    // Repositories
    $userRepo = new UserRepository($pdo);
    $orgRepo = new OrganizationRepository($pdo);
    $categoryRepo = new CategoryRepository($pdo);
    $productRepo = new ProductRepository($pdo);
    $launchRepo = new LaunchRepository($pdo);
    $launchpadRepo = new LaunchpadRepository($pdo);
    $engagementRepo = new EngagementRepository($pdo);
    $workspaceRepo = new CommunityWorkspaceRepository($pdo);
    $billingRepo = new BillingRepository($pdo);
    $adminRepo = new AdminRepository($pdo);

    // Services
    $authService = new AuthService($userRepo, $orgRepo, $session, $audit, $config['app']['auth']);
    $orgService = new OrganizationService($orgRepo, $userRepo, $session, $audit);
    $categoryService = new CategoryService($categoryRepo);
    $productService = new ProductService($productRepo, $categoryRepo, $audit);
    $launchService = new LaunchService($launchRepo, $productRepo, $audit, $launchpadRepo);
    $planQuotaService = new PlanQuotaService($pdo);
    $razorpayService = new RazorpayService($pdo, $audit, $config['app']['razorpay'] ?? []);

    // Controllers
    $healthController = new HealthController($config['app'], $pdo);
    $authController = new AuthController($authService, $session);
    $userController = new UserController($userRepo);
    $orgController = new OrganizationController($orgService, $orgRepo, $planQuotaService);
    $categoryController = new CategoryController($categoryService);
    $productController = new ProductController($productService, $planQuotaService);
    $launchController = new LaunchController($launchService);
    $launchpadController = new LaunchpadController($launchpadRepo, $productRepo, $audit);
    $communityController = new CommunityController($engagementRepo, $productRepo);
    $workspaceController = new WorkspaceController($workspaceRepo, $orgRepo, $audit, $planQuotaService);
    $uploadController = new UploadController(
        (string) ($config['app']['url'] ?? ''),
        dirname(__DIR__) . '/public/uploads',
        $audit
    );
    $billingController = new BillingController($billingRepo, $audit);
    $razorpayController = new RazorpayController($razorpayService);
    $adminController = new AdminController($adminRepo, $audit);

    // Middleware
    $auth = new AuthMiddleware($session, $userRepo);
    $tenant = new TenantMiddleware($session, $orgRepo);
    $superAdmin = new SuperAdminMiddleware();
    $perm = fn (string $slug): PermissionMiddleware => new PermissionMiddleware($slug);

    $app->group('/api/v1', function (RouteCollectorProxy $group) use (
        $healthController,
        $authController,
        $userController,
        $orgController,
        $categoryController,
        $productController,
        $launchController,
        $launchpadController,
        $communityController,
        $workspaceController,
        $billingController,
        $razorpayController,
        $adminController,
        $auth,
        $tenant,
        $superAdmin,
        $perm
    ): void {
        // ---- Health ----
        $group->get('/health', [$healthController, 'status']);

        // ---- Auth & CSRF ----
        $group->get('/auth/csrf', [$authController, 'csrf']);
        $group->post('/auth/register', [$authController, 'register']);
        $group->post('/auth/login', [$authController, 'login']);
        $group->post('/auth/logout', [$authController, 'logout'])->add($auth);
        $group->get('/auth/me', [$authController, 'me'])->add($auth);

        // ---- Public Catalog & Community ----
        $group->get('/categories', [$categoryController, 'index']);
        $group->get('/tags', [$launchpadController, 'tags']);
        $group->get('/products/compare', [$launchpadController, 'compare']);
        $group->get('/alternatives', [$launchpadController, 'alternativesDirectory']);
        $group->get('/products/{slug}/alternatives', [$launchpadController, 'productAlternatives']);
        $group->get('/products', [$productController, 'index']);
        $group->get('/products/{slug}', [$productController, 'show']);
        $group->get('/products/{productId}/reviews', [$communityController, 'listReviews']);
        $group->get('/launches', [$launchController, 'index']);
        $group->get('/rankings/{period}', [$launchController, 'rankings']);
        $group->get('/comments/{entityType}/{entityId}', [$communityController, 'listComments']);
        $group->get('/discussions', [$communityController, 'listDiscussions']);
        $group->get('/discussions/{slug}', [$communityController, 'showDiscussion']);
        $group->get('/collections', [$workspaceController, 'listCollections']);
        $group->get('/deals', [$communityController, 'listDeals']);
        $group->get('/makers/{username}', [$userController, 'makerProfile']);
        $group->get('/plans', [$billingController, 'plans']);
        $group->post('/webhooks/razorpay', [$razorpayController, 'webhook']);

        // ---- Authenticated User Routes ----
        $group->group('', function (RouteCollectorProxy $user) use (
            $userController,
            $orgController,
            $launchController,
            $communityController,
            $workspaceController
        ): void {
            $user->put('/users/me/profile', [$userController, 'updateProfile']);
            $user->get('/users/me/bookmarks', [$userController, 'bookmarks']);
            $user->post('/users/me/bookmarks/toggle', [$userController, 'toggleBookmark']);
            $user->get('/users/me/notifications', [$userController, 'notifications']);
            $user->post('/users/me/notifications/{id}/read', [$userController, 'markNotificationRead']);

            // User's organizations & safe switching
            $user->get('/organizations', [$orgController, 'index']);
            $user->post('/organizations', [$orgController, 'store']);
            $user->post('/organizations/switch', [$orgController, 'switchActive']);
            $user->get('/roles', [$orgController, 'roles']);

            // Votes, reviews, comments, discussions
            $user->post('/launches/{id}/vote', [$launchController, 'toggleVote']);
            $user->post('/products/{productId}/reviews', [$communityController, 'storeReview']);
            $user->delete('/reviews/{id}', [$communityController, 'deleteReview']);
            $user->post('/comments', [$communityController, 'storeComment']);
            $user->delete('/comments/{id}', [$communityController, 'deleteComment']);
            $user->post('/discussions', [$communityController, 'storeDiscussion']);
            $user->post('/users/{userId}/follow', [$workspaceController, 'toggleFollow']);
            $user->post('/likes/toggle', [$workspaceController, 'toggleLike']);
            $user->post('/collections', [$workspaceController, 'createCollection']);
            $user->post('/collections/{id}/items', [$workspaceController, 'addCollectionItem']);
            $user->post('/reports', [$workspaceController, 'submitReport']);
        })->add($auth);

        // ---- Tenant-Scoped Routes (active org resolved strictly from session & verified membership) ----
        $group->group('/tenant', function (RouteCollectorProxy $t) use (
            $orgController,
            $productController,
            $launchController,
            $launchpadController,
            $communityController,
            $workspaceController,
            $billingController,
            $razorpayController,
            $uploadController,
            $perm
        ): void {
            // Organization management
            $t->get('/organization', [$orgController, 'current'])->add($perm('org.read'));
            $t->put('/organization', [$orgController, 'updateCurrent'])->add($perm('org.update'));
            $t->delete('/organization', [$orgController, 'deleteCurrent'])->add($perm('org.delete'));

            // Members & RBAC
            $t->get('/members', [$orgController, 'members'])->add($perm('org.members.read'));
            $t->post('/members', [$orgController, 'addMember'])->add($perm('org.members.manage'));
            $t->put('/members/{memberId}/role', [$orgController, 'updateMemberRole'])->add($perm('org.members.manage'));
            $t->delete('/members/{memberId}', [$orgController, 'removeMember'])->add($perm('org.members.manage'));
            $t->get('/invitations', [$workspaceController, 'listInvitations'])->add($perm('org.members.read'));
            $t->post('/invitations', [$workspaceController, 'createInvitation'])->add($perm('org.members.manage'));
            $t->delete('/invitations/{id}', [$workspaceController, 'revokeInvitation'])->add($perm('org.members.manage'));
            $t->get('/permissions', [$workspaceController, 'rolePermissions'])->add($perm('org.read'));
            $t->get('/activity-logs', [$workspaceController, 'activityLogs'])->add($perm('analytics.read'));

            // Tenant products & features
            $t->get('/products', [$productController, 'orgIndex'])->add($perm('products.read'));
            $t->post('/products', [$productController, 'store'])->add($perm('products.create'));
            $t->put('/products/{id}', [$productController, 'update'])->add($perm('products.update'));
            $t->delete('/products/{id}', [$productController, 'destroy'])->add($perm('products.delete'));
            $t->post('/products/{id}/features', [$productController, 'addFeature'])->add($perm('products.update'));
            $t->put('/products/{id}/tags', [$launchpadController, 'syncTags'])->add($perm('products.update'));
            $t->post('/products/{id}/media', [$launchpadController, 'addMedia'])->add($perm('products.update'));
            $t->post('/uploads', [$uploadController, 'uploadImage'])->add($perm('products.update'));
            $t->delete('/media/{mediaId}', [$launchpadController, 'deleteMedia'])->add($perm('products.update'));

            // Tenant launches & deals
            $t->post('/launches', [$launchController, 'store'])->add($perm('launches.manage'));
            $t->post('/deals', [$communityController, 'storeDeal'])->add($perm('deals.manage'));

            // Tenant billing & subscriptions
            $t->get('/subscription', [$billingController, 'currentSubscription'])->add($perm('billing.read'));
            $t->post('/subscription', [$billingController, 'subscribe'])->add($perm('billing.manage'));
            $t->get('/payments', [$billingController, 'payments'])->add($perm('billing.read'));
            $t->get('/refunds', [$razorpayController, 'refunds'])->add($perm('billing.read'));
            $t->post('/billing/razorpay/order', [$razorpayController, 'createOrder'])->add($perm('billing.manage'));
            $t->post('/billing/razorpay/verify', [$razorpayController, 'verifyPayment'])->add($perm('billing.manage'));
        })->add($tenant)->add($auth);

        // ---- Platform Super Admin Routes (strictly separate from tenant roles) ----
        $group->group('/admin', function (RouteCollectorProxy $admin) use ($adminController, $launchpadController, $workspaceController): void {
            $admin->get('/overview', [$adminController, 'overview']);
            $admin->get('/users', [$adminController, 'users']);
            $admin->get('/organizations', [$adminController, 'organizations']);
            $admin->post('/launches/{id}/moderate', [$adminController, 'moderateLaunch']);
            $admin->post('/rankings/recalculate', [$launchpadController, 'recalculateRankings']);
            $admin->get('/reports', [$workspaceController, 'listReports']);
            $admin->put('/reports/{id}', [$workspaceController, 'resolveReport']);
            $admin->get('/audit-logs', [$adminController, 'auditLogs']);
            $admin->get('/settings', [$adminController, 'settings']);
            $admin->put('/settings/{key}', [$adminController, 'updateSetting']);
        })->add($superAdmin)->add($auth);
    });
};
