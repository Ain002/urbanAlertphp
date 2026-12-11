<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Command\MigrateCommand;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

/**
 * Tests migration file selection and apply logic against a temp SQLite file
 * without bootstrapping the full Runway CLI.
 */
class MigrateCommandTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var string */
    private $migrationsDir;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/flight_skeleton_migrate_' . uniqid('', true) . '.sqlite';
        $this->migrationsDir = sys_get_temp_dir() . '/flight_skeleton_migrations_' . uniqid('', true);
        mkdir($this->migrationsDir, 0775, true);

        file_put_contents(
            $this->migrationsDir . '/20240101000000_test_table.sql',
            "CREATE TABLE IF NOT EXISTS demo (id INTEGER PRIMARY KEY, name TEXT);\n"
            . "INSERT INTO demo (name) VALUES ('alpha');\n"
        );
        file_put_contents(
            $this->migrationsDir . '/20240101000000_test_table.mysql.sql',
            "CREATE TABLE IF NOT EXISTS demo (id INT PRIMARY KEY, name VARCHAR(255));\n"
        );
        file_put_contents(
            $this->migrationsDir . '/20240102000000_other.sql',
            "CREATE TABLE IF NOT EXISTS other (id INTEGER PRIMARY KEY);\n"
        );
    }

    protected function tearDown(): void
    {
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
        $files = glob($this->migrationsDir . '/*');
        if ($files) {
            foreach ($files as $f) {
                unlink($f);
            }
        }
        if (is_dir($this->migrationsDir)) {
            rmdir($this->migrationsDir);
        }
    }

    public function testListMigrationFilesFiltersByDriver(): void
    {
        $sqlite = MigrateCommand::listMigrationFiles($this->migrationsDir, 'sqlite');
        $sqliteNames = array_map('basename', $sqlite);
        $this->assertSame(
            ['20240101000000_test_table.sql', '20240102000000_other.sql'],
            $sqliteNames
        );

        $mysql = MigrateCommand::listMigrationFiles($this->migrationsDir, 'mysql');
        $mysqlNames = array_map('basename', $mysql);
        $this->assertSame(['20240101000000_test_table.mysql.sql'], $mysqlNames);

        $this->assertTrue(MigrateCommand::isMysqlMigrationName('foo.mysql.sql'));
        $this->assertFalse(MigrateCommand::isMysqlMigrationName('foo.sql'));
    }

    public function testApplyMigrationsToSqlite(): void
    {
        $config = new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => $this->dbPath,
            ],
        ]);

        $db = DatabaseFactory::create($config);
        $this->assertInstanceOf(SimplePdo::class, $db);

        $db->exec(
            'CREATE TABLE IF NOT EXISTS _migrations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE,
                applied_at TEXT NOT NULL
            )'
        );

        $files = MigrateCommand::listMigrationFiles($this->migrationsDir, 'sqlite');
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $name = basename($file);
            $sql = file_get_contents($file);
            if ($sql === false) {
                $this->fail('Unable to read migration file: ' . $name);
            }
            $db->beginTransaction();
            try {
                foreach ($this->splitSql($sql) as $statement) {
                    $db->exec($statement);
                }
                $stmt = $db->prepare('INSERT INTO _migrations (name, applied_at) VALUES (?, ?)');
                $stmt->execute([$name, date('c')]);
                $db->commit();
            } catch (\Throwable $e) {
                $db->rollBack();
                throw $e;
            }
        }

        $count = $db->fetchField('SELECT COUNT(*) FROM demo');
        $this->assertSame(1, (int) $count);

        $applied = $db->fetchField('SELECT COUNT(*) FROM _migrations');
        $this->assertSame(2, (int) $applied);

        // Second run should not re-apply (simulate tracking check)
        $names = $db->fetchAll('SELECT name FROM _migrations');
        $this->assertCount(2, $names);
    }


    public function testSplitSqlPreservesUtf8Characters(): void
    {
        $sql = "-- comment with 日本語\n"
            . "INSERT INTO demo (name) VALUES ('Καλημέρα');\n"
            . "INSERT INTO demo (name) VALUES ('emoji 🚀');\n";

        $cmd = new MigrateCommand([]);
        $method = new \ReflectionMethod(MigrateCommand::class, 'splitSql');
        $method->setAccessible(true);
        /** @var array<int,string> $statements */
        $statements = $method->invoke($cmd, $sql);

        $this->assertCount(2, $statements);
        foreach ($statements as $statement) {
            $this->assertTrue(
                mb_check_encoding($statement, 'UTF-8'),
                'splitSql must keep statements as valid UTF-8'
            );
        }
        $this->assertStringContainsString('Καλημέρα', $statements[0]);
        $this->assertStringContainsString('🚀', $statements[1]);
    }

    public function testSqliteForeignKeyMigrationRebuildPreservesDependentRows(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('CREATE TABLE commune (id TEXT PRIMARY KEY)');
        $db->exec(
            "CREATE TABLE compte (
                id TEXT NOT NULL PRIMARY KEY,
                utilisateur TEXT NOT NULL UNIQUE COLLATE NOCASE,
                mdp_hash TEXT NOT NULL,
                nom TEXT NOT NULL,
                prenom TEXT,
                email TEXT UNIQUE COLLATE NOCASE,
                telephone TEXT,
                role TEXT NOT NULL
                    CHECK (role IN ('citoyen','consultant','gestionnaire','administrateur','prestataire')),
                commune_id TEXT REFERENCES commune (id) ON DELETE RESTRICT,
                actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0,1)),
                date_creation INTEGER NOT NULL DEFAULT 0,
                date_derniere_connexion INTEGER,
                CHECK (role NOT IN ('gestionnaire','administrateur') OR commune_id IS NOT NULL)
            )"
        );
        $db->exec(
            'CREATE TABLE signalement (
                id TEXT PRIMARY KEY,
                auteur_id TEXT REFERENCES compte (id) ON DELETE SET NULL
            )'
        );
        $db->exec("INSERT INTO commune (id) VALUES ('commune-1')");
        $db->exec(
            "INSERT INTO compte (id, utilisateur, mdp_hash, nom, role, commune_id)
             VALUES ('compte-1', 'aicha', 'hash', 'Aïcha', 'citoyen', 'commune-1')"
        );
        $db->exec("INSERT INTO signalement (id, auteur_id) VALUES ('signalement-1', 'compte-1')");
        $db->exec(
            'CREATE TABLE _migrations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE,
                applied_at TEXT NOT NULL
            )'
        );

        $migrationPath = dirname(__DIR__, 2)
            . '/migrations/20261208095000_add_role_lookup_to_accounts.sql';
        $sql = file_get_contents($migrationPath);
        $this->assertNotFalse($sql);

        $command = new MigrateCommand([]);
        $method = new \ReflectionMethod(MigrateCommand::class, 'applyMigration');
        $method->setAccessible(true);
        $method->invoke($command, $db, basename($migrationPath), $sql);

        $account = $db->fetchRow('SELECT role FROM compte WHERE id = ?', ['compte-1']);
        $dependentRow = $db->fetchRow('SELECT auteur_id FROM signalement WHERE id = ?', ['signalement-1']);
        $this->assertNotNull($account);
        $this->assertSame('citoyen', $account['role']);
        $this->assertNotNull($dependentRow);
        $this->assertSame('compte-1', $dependentRow['auteur_id']);
        $this->assertSame([], $db->fetchAll('PRAGMA foreign_key_check'));
        $foreignKeysSetting = $db->fetchAll('PRAGMA foreign_keys');
        $this->assertSame(1, (int) $foreignKeysSetting[0]['foreign_keys']);
        $this->assertSame(
            'roles',
            $db->fetchField('SELECT "table" FROM pragma_foreign_key_list("compte") WHERE "table" = ?', ['roles'])
        );
    }

    public function testRoleMigrationPreservesFullUrbanAlertSchemaAndDemoAccounts(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('PRAGMA foreign_keys = ON');
        $command = new MigrateCommand([]);
        $splitSql = new \ReflectionMethod(MigrateCommand::class, 'splitSql');
        $splitSql->setAccessible(true);

        foreach (['01.sql'] as $schemaFile) {
            $path = dirname(__DIR__, 2) . '/migrations/' . $schemaFile;
            $sql = file_get_contents($path);
            $this->assertNotFalse($sql);
            foreach ($splitSql->invoke($command, $sql) as $statement) {
                $db->exec($statement);
            }
        }

        $db->exec(
            'CREATE TABLE _migrations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE,
                applied_at TEXT NOT NULL
            )'
        );
        $migrationPath = dirname(__DIR__, 2)
            . '/migrations/20261208095000_add_role_lookup_to_accounts.sql';
        $migrationSql = file_get_contents($migrationPath);
        $this->assertNotFalse($migrationSql);

        $applyMigration = new \ReflectionMethod(MigrateCommand::class, 'applyMigration');
        $applyMigration->setAccessible(true);
        $applyMigration->invoke($command, $db, basename($migrationPath), $migrationSql);

        $linksMigrationPath = dirname(__DIR__, 2)
            . '/migrations/20261211103200_add_problem_price_and_report_links.sql';
        $linksMigrationSql = file_get_contents($linksMigrationPath);
        $this->assertNotFalse($linksMigrationSql);
        $applyMigration->invoke($command, $db, basename($linksMigrationPath), $linksMigrationSql);

        $pricesMigrationPath = dirname(__DIR__, 2)
            . '/migrations/20261211105400_seed_indicative_problem_prices.sql';
        $pricesMigrationSql = file_get_contents($pricesMigrationPath);
        $this->assertNotFalse($pricesMigrationSql);
        $applyMigration->invoke($command, $db, basename($pricesMigrationPath), $pricesMigrationSql);

        $seedPath = dirname(__DIR__, 2) . '/migrations/seed_demo01.sql';
        $seedSql = file_get_contents($seedPath);
        $this->assertNotFalse($seedSql);
        foreach ($splitSql->invoke($command, $seedSql) as $statement) {
            $db->exec($statement);
        }

        $account = $db->fetchRow(
            'SELECT c.role, r.libelle
             FROM compte c JOIN roles r ON r.id = c.role
             WHERE c.id = ?',
            ['demo-compte-administrateur']
        );
        $this->assertNotNull($account);
        $this->assertSame('administrateur', $account['role']);
        $this->assertSame('Administrateur', $account['libelle']);
        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM signalement'));
        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM signalement_probleme'));
        $this->assertSame(
            5,
            (int) $db->fetchField('SELECT COUNT(*) FROM type_probleme WHERE pu_mga IS NOT NULL')
        );
        $this->assertSame([], $db->fetchAll('PRAGMA foreign_key_check'));
        $this->assertSame(1, (int) $db->fetchAll('PRAGMA foreign_keys')[0]['foreign_keys']);
        $this->assertSame(0, (int) $db->fetchAll('PRAGMA legacy_alter_table')[0]['legacy_alter_table']);
    }

    public function testFailedSqliteRebuildMigrationRollsBackAndRestoresPragmas(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec(
            'CREATE TABLE _migrations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE,
                applied_at TEXT NOT NULL
            )'
        );

        $command = new MigrateCommand([]);
        $method = new \ReflectionMethod(MigrateCommand::class, 'applyMigration');
        $method->setAccessible(true);

        $failure = null;
        try {
            $method->invoke(
                $command,
                $db,
                'failing.sql',
                "-- sqlite-table-rebuild\nCREATE TABLE transient (id INTEGER PRIMARY KEY);\nINVALID SQL;\n"
            );
        } catch (\Throwable $exception) {
            $failure = $exception;
        }

        $this->assertInstanceOf(\PDOException::class, $failure);
        if (!$failure instanceof \PDOException) {
            return;
        }
        $this->assertStringContainsString('syntax error', $failure->getMessage());

        $this->assertNull($db->fetchRow("SELECT name FROM sqlite_master WHERE name = 'transient'"));
        $this->assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM _migrations'));
        $this->assertSame(1, (int) $db->fetchAll('PRAGMA foreign_keys')[0]['foreign_keys']);
        $this->assertSame(0, (int) $db->fetchAll('PRAGMA legacy_alter_table')[0]['legacy_alter_table']);
    }

    /**
     * @return array<int,string>
     */
    private function splitSql(string $sql): array
    {
        $lines = preg_split('/\R/u', $sql);
        $cleaned = [];
        if ($lines !== false) {
            foreach ($lines as $line) {
                if (strpos(ltrim($line), '--') === 0) {
                    continue;
                }
                $cleaned[] = $line;
            }
        }
        $body = implode("\n", $cleaned);
        $parts = preg_split('/;\s*[\r\n]+/u', $body);
        $out = [];
        if ($parts !== false) {
            foreach ($parts as $part) {
                $part = trim($part);
                if ($part !== '') {
                    $out[] = $part;
                }
            }
        }
        return $out;
    }
}
