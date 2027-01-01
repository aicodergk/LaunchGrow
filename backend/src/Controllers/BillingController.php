<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\BillingRepository;
use App\Support\AuditLogger;
use App\Support\Pagination;
use App\Support\ResponseFormatter;
use App\Validation\Validator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class BillingController
{
    public function __construct(
        private readonly BillingRepository $billing,
        private readonly AuditLogger $audit
    ) {
    }

    public function plans(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return ResponseFormatter::json($response, $this->billing->listPlans());
    }

    public function currentSubscription(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $subscription = $this->billing->getActiveSubscriptionForOrg($orgId);

        return ResponseFormatter::json($response, $subscription);
    }

    public function subscribe(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'plan_slug' => 'required',
            'billing_cycle' => 'required|in:monthly,yearly',
        ]);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $plan = $this->billing->findPlanBySlug((string) $body['plan_slug']);
        if ($plan === null) {
            return ResponseFormatter::error($response, 'Subscription plan not found.', 404);
        }

        $subscriptionId = $this->billing->changePlan($orgId, (int) $plan['id'], (string) $body['billing_cycle']);
        $this->audit->log(
            'billing.plan_changed',
            (int) $authUser['id'],
            $orgId,
            'subscription',
            $subscriptionId,
            ['plan_slug' => $plan['slug'], 'billing_cycle' => $body['billing_cycle']],
            $request
        );

        return ResponseFormatter::json($response, [
            'subscription_id' => $subscriptionId,
            'plan_slug' => $plan['slug'],
            'billing_cycle' => $body['billing_cycle'],
        ], 201);
    }

    public function payments(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $pagination = Pagination::fromQuery($request->getQueryParams());
        $items = $this->billing->listPaymentsForOrg($orgId, $pagination->perPage, $pagination->offset);

        return ResponseFormatter::json($response, $items, 200, ['page' => $pagination->page]);
    }
}
