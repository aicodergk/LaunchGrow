<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\LaunchpadRepository;
use App\Repositories\LaunchRepository;
use App\Repositories\ProductRepository;
use App\Support\AppException;
use App\Support\AuditLogger;
use Psr\Http\Message\ServerRequestInterface;

final class LaunchService
{
    public function __construct(
        private readonly LaunchRepository $launches,
        private readonly ProductRepository $products,
        private readonly AuditLogger $audit,
        private readonly ?LaunchpadRepository $launchpad = null
    ) {
    }

    public function listPublic(?string $status, int $limit, int $offset): array
    {
        return $this->launches->listPublic($status, $limit, $offset);
    }

    public function rankings(string $period): array
    {
        $allowed = ['daily', 'weekly', 'monthly', 'yearly'];
        $normalized = in_array($period, $allowed, true) ? $period : 'daily';

        return $this->launches->rankings($normalized);
    }

    public function createForOrg(int $orgId, int $userId, array $input, ServerRequestInterface $request): int
    {
        $productId = (int) $input['product_id'];
        $product = $this->products->findByIdForOrg($productId, $orgId);
        if ($product === null) {
            throw new AppException('Product not found in your active organization.', 404);
        }

        $option = (string) ($input['launch_option'] ?? 'free_waitlist');
        if (!in_array($option, ['free_waitlist', 'fast_track', 'skip_the_line', 'relaunch'], true)) {
            throw new AppException('Invalid launch option selected.', 422);
        }

        $payload = [
            'product_id' => $productId,
            'title' => $input['title'] ?? $product['name'],
            'launch_notes' => $input['launch_notes'] ?? null,
            'launch_date' => $input['launch_date'],
            'launch_option' => $option,
            'status' => $option === 'skip_the_line' ? 'scheduled' : 'pending_review',
        ];

        $launchId = $this->launchpad !== null
            ? $this->launchpad->createLaunchWithOption($orgId, $userId, $payload)
            : $this->launches->create($orgId, $userId, $payload);

        $this->audit->log(
            'launch.submitted',
            $userId,
            $orgId,
            'product_launch',
            $launchId,
            ['launch_option' => $option, 'launch_date' => $input['launch_date']],
            $request
        );
        return $launchId;
    }

    public function toggleVote(int $launchId, int $userId, ?ServerRequestInterface $request = null): array
    {
        $launch = $this->launches->findLaunch($launchId);
        if ($launch === null) {
            throw new AppException('Launch not found.', 404);
        }

        if ($launch['status'] !== 'live') {
            throw new AppException('Voting is only open for live launches.', 422);
        }

        // Prevent self-voting by members of the launch's owning organization
        if (
            $this->launchpad !== null
            && $this->launchpad->isUserMemberOfOrg((int) $launch['organization_id'], $userId)
        ) {
            $this->audit->log(
                'vote.self_vote_blocked',
                $userId,
                (int) $launch['organization_id'],
                'product_launch',
                $launchId,
                [],
                $request
            );
            throw new AppException('You cannot vote on your own organization\'s launch.', 403);
        }

        $result = $this->launches->toggleVote($launchId, (int) $launch['product_id'], $userId);
        $this->audit->log(
            $result['upvoted'] ? 'vote.added' : 'vote.removed',
            $userId,
            (int) $launch['organization_id'],
            'product_launch',
            $launchId,
            ['votes_count' => $result['votes_count']],
            $request
        );

        return $result;
    }
}
