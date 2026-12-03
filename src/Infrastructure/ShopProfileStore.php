<?php

namespace Joobox\VatManager\Infrastructure;

use Doctrine\DBAL\Connection;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class ShopProfileStore
{
    private string $profileTable;
    private string $auditTable;

    public function __construct(private readonly Connection $db, string $prefix)
    {
        $this->profileTable = self::table($prefix, 'profile');
        $this->auditTable = self::table($prefix, 'profile_audit');
    }

    private static function table(string $prefix, string $name): string
    {
        if (!preg_match('/\A[a-zA-Z0-9_]*\z/D', $prefix)) {
            throw new InvalidArgumentException('Invalid table prefix');
        }
        return $prefix . 'jooim_vat_' . $name;
    }

    public static function schema(string $prefix): array
    {
        $profile = self::table($prefix, 'profile');
        $audit = self::table($prefix, 'profile_audit');
        return [
            "CREATE TABLE IF NOT EXISTS `$profile` (
                id_profile INT UNSIGNED NOT NULL AUTO_INCREMENT,
                id_shop INT UNSIGNED NOT NULL,
                revision INT UNSIGNED NOT NULL,
                profile MEDIUMTEXT NOT NULL,
                creation_key CHAR(32) NULL,
                PRIMARY KEY (id_profile),
                KEY shop_profile (id_shop, id_profile),
                UNIQUE KEY shop_creation (id_shop, creation_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `$audit` (
                id_shop INT UNSIGNED NOT NULL,
                id_profile INT UNSIGNED NOT NULL DEFAULT 0,
                revision INT UNSIGNED NOT NULL,
                id_employee INT UNSIGNED NOT NULL,
                changed_at DATETIME NOT NULL,
                PRIMARY KEY (id_shop, id_profile, revision)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        ];
    }

    public function upgradeLegacySchema(): void
    {
        $this->addProfileId($this->profileTable, 'DROP PRIMARY KEY,
            ADD COLUMN id_profile INT UNSIGNED NOT NULL AUTO_INCREMENT FIRST,
            ADD COLUMN creation_key CHAR(32) NULL,
            ADD PRIMARY KEY (id_profile), ADD KEY shop_profile (id_shop, id_profile),
            ADD UNIQUE KEY shop_creation (id_shop, creation_key)');
        // The reserved ID 0 retains audit history from the single-profile candidate.
        $this->addProfileId($this->auditTable, 'DROP PRIMARY KEY,
            ADD COLUMN id_profile INT UNSIGNED NOT NULL DEFAULT 0 AFTER id_shop,
            ADD PRIMARY KEY (id_shop, id_profile, revision)');
    }

    private function addProfileId(string $table, string $columns): void
    {
        if ($this->hasProfileId($table)) {
            return;
        }
        try {
            $this->db->executeStatement("ALTER TABLE `$table` $columns");
        } catch (Throwable $error) {
            // An overlapping request may already have completed this atomic DDL.
            if (!$this->hasProfileId($table)) {
                throw $error;
            }
        }
    }

    private function hasProfileId(string $table): bool
    {
        return $this->db->fetchAssociative(
            'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, 'id_profile']
        ) !== false;
    }

    public function all(int $shop): array
    {
        $rows = $this->db->fetchAllAssociative(
            "SELECT id_profile, revision, profile FROM `{$this->profileTable}` WHERE id_shop = ? ORDER BY id_profile DESC",
            [$shop]
        );
        return array_map([self::class, 'record'], $rows);
    }

    public function load(int $shop, int $id): ?array
    {
        $row = $this->db->fetchAssociative(
            "SELECT id_profile, revision, profile FROM `{$this->profileTable}` WHERE id_shop = ? AND id_profile = ?",
            [$shop, $id]
        );
        return $row === false ? null : self::record($row);
    }

    private static function record(array $row): array
    {
        return [
            'id' => (int) $row['id_profile'],
            'revision' => (int) $row['revision'],
            'profile' => MerchantProfile::validate(json_decode($row['profile'], true, 16, JSON_THROW_ON_ERROR)),
        ];
    }

    public function create(int $shop, int $employee, string $creationKey, array $profile): void
    {
        if (!preg_match('/\A[0-9a-f]{32}\z/D', $creationKey)) {
            throw new InvalidArgumentException('Invalid creation key');
        }
        $data = self::encode($profile);
        $this->db->transactional(function () use ($shop, $employee, $creationKey, $data): void {
            $this->db->executeStatement(
                "INSERT INTO `{$this->profileTable}` (id_shop, revision, profile, creation_key) VALUES (?, 1, ?, ?)",
                [$shop, $data, $creationKey]
            );
            $this->audit($shop, (int) $this->db->lastInsertId(), 1, $employee);
        });
    }

    public function save(int $shop, int $id, int $employee, int $revision, array $profile): bool
    {
        $data = self::encode($profile);
        return $this->db->transactional(function () use ($shop, $id, $employee, $revision, $data): bool {
            $written = $this->db->executeStatement(
                "UPDATE `{$this->profileTable}` SET profile = ?, revision = ? WHERE id_shop = ? AND id_profile = ? AND revision = ?",
                [$data, $revision + 1, $shop, $id, $revision]
            );
            if ((int) $written !== 1) {
                return false;
            }
            $this->audit($shop, $id, $revision + 1, $employee);
            return true;
        });
    }

    public function delete(int $shop, int $id, int $employee, int $revision): bool
    {
        return $this->db->transactional(function () use ($shop, $id, $employee, $revision): bool {
            $written = $this->db->executeStatement(
                "DELETE FROM `{$this->profileTable}` WHERE id_shop = ? AND id_profile = ? AND revision = ?",
                [$shop, $id, $revision]
            );
            if ((int) $written !== 1) {
                return false;
            }
            $this->audit($shop, $id, $revision + 1, $employee);
            return true;
        });
    }

    private static function encode(array $profile): string
    {
        return json_encode(MerchantProfile::validate($profile), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    private function audit(int $shop, int $id, int $revision, int $employee): void
    {
        if ($shop < 1 || $id < 1 || $revision < 1 || $employee < 1) {
            throw new RuntimeException('Invalid audit context');
        }
        $this->db->executeStatement(
            "INSERT INTO `{$this->auditTable}` (id_shop, id_profile, revision, id_employee, changed_at) VALUES (?, ?, ?, ?, ?)",
            [$shop, $id, $revision, $employee, gmdate('Y-m-d H:i:s')]
        );
    }
}
