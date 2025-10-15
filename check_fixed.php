<?php

/**
 * Laravel Model Schema Checker - Fixed Bootstrap Version
 */

require_once __DIR__ . '/vendor/autoload.php';

// Bootstrap Laravel application properly
$app = require_once __DIR__ . '/bootstrap/app.php';

// Get the kernel and bootstrap the application
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Load classes directly
require_once __DIR__ . '/check/config/CheckConfig.php';
require_once __DIR__ . '/check/utils/Logger.php';
require_once __DIR__ . '/check/utils/FileHelper.php';
require_once __DIR__ . '/check/utils/PatternMatcher.php';
require_once __DIR__ . '/check/services/ModelAnalyzer.php';
require_once __DIR__ . '/check/services/DatabaseAnalyzer.php';
require_once __DIR__ . '/check/services/RelationshipAnalyzer.php';
require_once __DIR__ . '/check/services/MigrationGenerator.php';
require_once __DIR__ . '/check/services/CommandRunner.php';

use Check\Config\CheckConfig;
use Check\Services\ModelAnalyzer;
use Check\Services\DatabaseAnalyzer;
use Check\Utils\Logger;

// Initialize configuration
$config = new CheckConfig();

// Initialize logger
$logger = new Logger($config->getLogsDir());

$logger->info("Laravel Model Schema Checker");
$logger->info("============================");

// Initialize services
$modelAnalyzer = new ModelAnalyzer($config, $logger);
$databaseAnalyzer = new DatabaseAnalyzer($config, $logger);

// Run the check
$logger->info("Analyzing models and database schema...");

try {
    $models = $modelAnalyzer->findAllModels();
    $logger->info("Found " . count($models) . " models to analyze");
    
    foreach ($models as $modelClass => $modelInfo) {
        $logger->info("Checking model: $modelClass");
        
        // Get model instance
        $model = new $modelClass();
        $tableName = $model->getTable();
        
        // Get fillable properties
        $fillable = $model->getFillable();
        
        // Get database columns
        $columns = $databaseAnalyzer->getTableColumns($tableName);
        
        if (empty($columns)) {
            $logger->warning("Table '$tableName' not found or has no columns");
            continue;
        }
        
        // Compare fillable with database columns
        $missingInFillable = array_diff($columns, array_merge($fillable, $config->getExcludedFields()));
        $extraInFillable = array_diff($fillable, $columns);
        
        if (!empty($missingInFillable)) {
            $logger->warning("Model $modelClass: Database columns not in fillable: " . implode(', ', $missingInFillable));
        }
        
        if (!empty($extraInFillable)) {
            $logger->error("Model $modelClass: Fillable properties not in database: " . implode(', ', $extraInFillable));
        }
        
        if (empty($missingInFillable) && empty($extraInFillable)) {
            $logger->success("Model $modelClass: Fillable properties match database schema");
        }
    }
    
} catch (Exception $e) {
    $logger->error("Error during analysis: " . $e->getMessage());
}

$logger->info("Analysis complete");
