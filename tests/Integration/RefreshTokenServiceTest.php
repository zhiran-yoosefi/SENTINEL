<?php

declare(strict_types=1);

namespace Sentinel\Tests\Integration;

use PDO;
use PHPUnit\Framework\TestCase;
use Sentinel\Domain\InvalidRefreshToken;
use Sentinel\Infrastructure\Persistence\RefreshTokenService;

final class RefreshTokenServiceTest extends TestCase
{
    private PDO $pdo;

    private RefreshTokenService $service;

    private string $tenantId;

    private string $subjectId;

    protected function setUp(): void
    {
        $dsn = getenv('SENTINEL_TEST_DSN');
        if ($dsn === false || $dsn === '') {
            self::markTestSkipped('Set SENTINEL_TEST_DSN to run PostgreSQL integration tests.');
        }

        $this->pdo = new PDO(
            (string) $dsn,
            getenv('SENTINEL_TEST_USER') ?: 'postgres',
            getenv('SENTINEL_TEST_PASSWORD') ?: 'postgres',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );
        $this->service = new RefreshTokenService($this->pdo, 3600);
        $this->tenantId = self::uuid();
        $this->subjectId = self::uuid();

        $tenant = $this->pdo->prepare(
            "INSERT INTO tenants (id, slug, status) VALUES (:id, :slug, 'active')",
        );
        $tenant->execute([
            'id' => $this->tenantId,
            'slug' => sprintf('sentinel-%s', bin2hex(random_bytes(6))),
        ]);

        $subject = $this->pdo->prepare(
            "INSERT INTO subjects (id, external_ref, status) VALUES (:id, :external_ref, 'active')",
        );
        $subject->execute([
            'id' => $this->subjectId,
            'external_ref' => sprintf('subject-%s', bin2hex(random_bytes(6))),
        ]);

        $membership = $this->pdo->prepare(<<<'SQL'
            INSERT INTO tenant_memberships (tenant_id, subject_id, status)
            VALUES (:tenant_id, :subject_id, 'active')
            SQL);
        $membership->execute([
            'tenant_id' => $this->tenantId,
            'subject_id' => $this->subjectId,
        ]);
    }

    public function test_issue_persists_only_a_sha256_digest(): void
    {
        $credentials = $this->service->issue($this->tenantId, $this->subjectId);
        $statement = $this->pdo->prepare(
            "SELECT encode(token_digest, 'hex') FROM refresh_tokens WHERE id = :id",
        );
        $statement->execute(['id' => $credentials->id]);

        self::assertSame(hash('sha256', $credentials->token), $statement->fetchColumn());
        self::assertGreaterThan(time(), $credentials->expiresAt->getTimestamp());
    }

    public function test_rotation_consumes_the_old_token_and_reuse_revokes_the_family(): void
    {
        $initial = $this->service->issue($this->tenantId, $this->subjectId);
        $rotated = $this->service->rotate($this->tenantId, $this->subjectId, $initial->token);

        self::assertNotSame($initial->token, $rotated->token);
        self::assertSame($initial->familyId, $rotated->familyId);

        try {
            $this->service->rotate($this->tenantId, $this->subjectId, $initial->token);
            self::fail('A consumed refresh token must not be accepted again.');
        } catch (InvalidRefreshToken $exception) {
            self::assertStringContainsString('family was revoked', $exception->getMessage());
        }

        try {
            $this->service->rotate($this->tenantId, $this->subjectId, $rotated->token);
            self::fail('A descendant token must be revoked after family reuse detection.');
        } catch (InvalidRefreshToken $exception) {
            self::assertStringContainsString('family was revoked', $exception->getMessage());
        }

        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM refresh_tokens WHERE family_id = :family_id AND revoked_at IS NOT NULL',
        );
        $statement->execute(['family_id' => $initial->familyId]);
        self::assertSame('2', (string) $statement->fetchColumn());
    }

    public function test_revocation_invalidates_the_entire_token_family(): void
    {
        $initial = $this->service->issue($this->tenantId, $this->subjectId);
        $rotated = $this->service->rotate($this->tenantId, $this->subjectId, $initial->token);
        $this->service->revoke($this->tenantId, $this->subjectId, $rotated->token);

        $this->expectException(InvalidRefreshToken::class);
        $this->service->rotate($this->tenantId, $this->subjectId, $initial->token);
    }

    private static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);
        $hex = bin2hex($bytes);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12),
        );
    }
}
