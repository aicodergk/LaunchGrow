<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\RazorpayService;
use App\Support\ResponseFormatter;
use App\Validation\Validator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class RazorpayController
{
    public function __construct(private readonly RazorpayService $razorpay)
    {
    }

    public function createOrder(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'plan_slug' => 'required|in:pro,business',
            'billing_cycle' => 'required|in:monthly,yearly',
        ]);
        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $order = $this->razorpay->createOrder(
            $orgId,
            (int) $authUser['id'],
            (string) $body['plan_slug'],
            (string) $body['billing_cycle']
        );

        return ResponseFormatter::json($response, $order, 201);
    }

    public function verifyPayment(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'razorpay_order_id' => 'required',
            'razorpay_payment_id' => 'required',
            'razorpay_signature' => 'required',
        ]);
        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $result = $this->razorpay->verifyAndActivate(
            $orgId,
            (int) $authUser['id'],
            (string) $body['razorpay_order_id'],
            (string) $body['razorpay_payment_id'],
            (string) $body['razorpay_signature']
        );

        return ResponseFormatter::json($response, $result);
    }

    public function webhook(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $rawBody = (string) $request->getBody();
        $signature = $request->getHeaderLine('X-Razorpay-Signature');
        $eventId = $request->getHeaderLine('X-Razorpay-Event-Id');

        $result = $this->razorpay->handleWebhook($rawBody, $signature, $eventId);
        return ResponseFormatter::json($response, $result);
    }

    public function refunds(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        return ResponseFormatter::json($response, $this->razorpay->listRefundsForOrg($orgId));
    }
}
