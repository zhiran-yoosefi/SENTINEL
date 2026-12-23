<?php

declare(strict_types=1);

namespace Sentinel\Infrastructure\Persistence;

use DateTimeImmutable;
use DomainException;
use PDO;
use RuntimeException;
use Sentinel\Domain\InvalidRefreshToken;
use Sentinel\Domain\RefreshTokenCredentials;
use Throwable;

final readonly class RefreshTokenService
{
    public function __construct(
        private PDO $pdo,
        private int $ttlSeconds = 2_592_000,
    ) {
        if ($ttlSeconds < 60 || $ttlSeconds > 31_536_000) {
            throw new \InvalidArgumentException('Refresh-token lifetime must be between one minute and one year.');
        }
    }

    public function issue(string $tenantId, string $subjectId): RefreshTokenCredentials
    {
        $this->assertUuid($tenantId);
        $this->assertUuid($subjectId);
        $this->assertOwnsTransactionBoundary();

        $this->pdo->beginTransaction();
        try {
            $this->assertActiveMembership($tenantId, $subjectId);

            $id = self::uuid();
            $familyId = self::uuid();
            $token = self::generateToken();
            $statement = $this->pdo->prepare(<<<'SQL'
                INSERT INTO refresh_tokens (
                    id, tenant_id, subject_id, family_id, token_digest, expires_at
                ) VALUES (
                    :id, :tenant_id, :subject_id, :family_id,
                    decode(:token_digest, 'hex'),
                    clock_timestamp() + make_interval(secs => :ttl_seconds)
                )
                RETURNING expires_at
                SQL);
            $statement->execute([
                'id' => $id,
                'tenant_id' => $tenantId,
                'subject_id' => $subjectId,
                'family_id' => $familyId,
                'token_digest' => hash('sha256', $token),
                'ttl_seconds' => $this->ttlSeconds,
            ]);
            $expiresAt = $statement->fetchColumn();
            if ($expiresAt === false) {
                throw new RuntimeException('Refresh token was not persisted.');
            }

            $this->pdo->commit();

            return new RefreshTokenCredentials($id, $familyId, $token, new DateTimeImmutable((string) $expiresAt));
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function rotate(string $tenantId, string $subjectId, string $presentedToken): RefreshTokenCredentials
    {
        $this->assertUuid($tenantId);
        $this->assertUuid($subjectId);
        if (strlen($presentedToken) < 32 || strlen($presentedToken) > 512) {
            throw new InvalidRefreshToken('Refresh token is invalid.');
        }
        $this->assertOwnsTransactionBoundary();

        $this->pdo->beginTransaction();
        try {
            $this->assertActiveMembership($tenantId, $subjectId);

            $lookup = $this->pdo->prepare(<<<'SQL'
                SELECT id, family_id, consumed_at, revoked_at,
                       expires_at > clock_timestamp() AS is_unexpired
                FROM refresh_tokens
                WHERE tenant_id = :tenant_id
                  AND subject_id = :subject_id
                  AND token_digest = decode(:token_digest, 'hex')
                FOR UPDATE
                SQL);
            $lookup->execute([
                'tenant_id' => $tenantId,
                'subject_id' => $subjectId,
                'token_digest' => hash('sha256', $presentedToken),
            ]);
            $row = $lookup->fetch(PDO::FETCH_ASSOC);

            if ($row === false) {
                throw new InvalidRefreshToken('Refresh token is invalid or has already been revoked.');
            }

            $familyId = (string) $row['family_id'];
            $unexpired = in_array($row['is_unexpired'], [true, 1, '1', 't', 'true'], true);
            if ($row['consumed_at'] !== null || $row['revoked_at'] !== null || $unexpired === false) {
                $this->revokeFamily($tenantId, $subjectId, $familyId);
                $this->pdo->commit();

                throw new InvalidRefreshToken('Refresh-token reuse or expiry detected; the token family was revoked.');
            }

            $consume = $this->pdo->prepare(<<<'SQL'
                UPDATE refresh_tokens
                SET consumed_at = clock_timestamp()
                WHERE id = :id AND consumed_at IS NULL AND revoked_at IS NULL
                RETURNING id
                SQL);
            $consume->execute(['id' => (string) $row['id']]);
            if ($consume->fetchColumn() === false) {
                $this->revokeFamily($tenantId, $subjectId, $familyId);
                $this->pdo->commit();

                throw new InvalidRefreshToken('Refresh token was already consumed; the token family was revoked.');
            }

            $credentials = $this->insertChildToken(
                $tenantId,
                $subjectId,
                $familyId,
                (string) $row['id'],
            );

            $this->pdo->commit();

            return $credentials;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function revoke(string $tenantId, string $subjectId, string $presentedToken): void
    {
        $this->assertUuid($tenantId);
        $this->assertUuid($subjectId);
        if ($presentedToken === '') {
            return;
        }
        $this->assertOwnsTransactionBoundary();

        $this->pdo->beginTransaction();
        try {
            $lookup = $this->pdo->prepare(<<<'SQL'
                SELECT family_id
                FROM refresh_tokens
                WHERE tenant_id = :tenant_id
                  AND subject_id = :subject_id
                  AND token_digest = decode(:token_digest, 'hex')
                FOR UPDATE
                SQL);
            $lookup->execute([
                'tenant_id' => $tenantId,
                'subject_id' => $subjectId,
                'token_digest' => hash('sha256', $presentedToken),
            ]);
            $familyId = $lookup->fetchColumn();

            if ($familyId !== false) {
                $this->revokeFamily($tenantId, $subjectId, (string) $familyId);
            }

            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    private function insertChildToken(
        string $tenantId,
        string $subjectId,
        string $familyId,
        string $parentTokenId,
    ): RefreshTokenCredentials {
        $id = self::uuid();
        $token = self::generateToken();
        $statement = $this->pdo->prepare(<<<'SQL'
            INSERT INTO refresh_tokens (
                id, tenant_id, subject_id, family_id, token_digest, parent_token_id, expires_at
            ) VALUES (
                :id, :tenant_id, :subject_id, :family_id,
                decode(:token_digest, 'hex'), :parent_token_id,
                clock_timestamp() + make_interval(secs => :ttl_seconds)
            )
            RETURNING expires_at
            SQL);
        $statement->execute([
            'id' => $id,
            'tenant_id' => $tenantId,
            'subject_id' => $subjectId,
            'family_id' => $familyId,
            'token_digest' => hash('sha256', $token),
            'parent_token_id' => $parentTokenId,
            'ttl_seconds' => $this->ttlSeconds,
        ]);
        $expiresAt = $statement->fetchColumn();

        if ($expiresAt === false) {
            throw new RuntimeException('Rotated refresh token was not persisted.');
        }

        return new RefreshTokenCredentials($id, $familyId, $token, new DateTimeImmutable((string) $expiresAt));
    }

    private function assertActiveMembership(string $tenantId, string $subjectId): void
    {
        $statement = $this->pdo->prepare(<<<'SQL'
            SELECT 1
            FROM tenant_memberships AS membership
            INNER JOIN tenants ON tenants.id = membership.tenant_id
            INNER JOIN subjects ON subjects.id = membership.subject_id
            WHERE membership.tenant_id = :tenant_id
              AND membership.subject_id = :subject_id
              AND membership.status = 'active'
              AND tenants.status = 'active'
              AND subjects.status = 'active'
            FOR SHARE OF membership, tenants, subjects
            SQL);
        $statement->execute(['tenant_id' => $tenantId, 'subject_id' => $subjectId]);

        if ($statement->fetchColumn() === false) {
            throw new DomainException('An active tenant membership is required.');
        }
    }

    private function revokeFamily(string $tenantId, string $subjectId, string $familyId): void
    {
        $statement = $this->pdo->prepare(<<<'SQL'
            UPDATE refresh_tokens
            SET revoked_at = COALESCE(revoked_at, clock_timestamp())
            WHERE tenant_id = :tenant_id
              AND subject_id = :subject_id
              AND family_id = :family_id
              AND revoked_at IS NULL
            SQL);
        $statement->execute([
            'tenant_id' => $tenantId,
            'subject_id' => $subjectId,
            'family_id' => $familyId,
        ]);
    }

    private function assertOwnsTransactionBoundary(): void
    {
        if ($this->pdo->inTransaction()) {
            throw new RuntimeException('Refresh-token operations must own the transaction boundary.');
        }
    }

    private function assertUuid(string $value): void
    {
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $value) !== 1) {
            throw new \InvalidArgumentException('Tenant and subject identifiers must be UUIDs.');
        }
    }

    private static function generateToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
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
