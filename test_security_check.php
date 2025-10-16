<?php

/**
 * Test script to demonstrate the improved security field handling
 */

require_once __DIR__ . '/vendor/autoload.php';

// Bootstrap Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

echo "🔒 Laravel Model Schema Checker - Security Field Demo\n";
echo "==================================================\n\n";

// Configuration
$modelsPath = app_path('Models');
$excludedFields = ['id', 'created_at', 'updated_at', 'created_by', 'updated_by', 'deleted_by', 'deleted_at'];
$securityExcludedFields = ['email_verified_at', 'remember_token', 'password', 'password_confirmation', 'api_token', 'access_token', 'refresh_token', 'verification_token'];

$issuesFound = 0;
$securityChecksPassed = 0;

// Find all model files
$modelFiles = File::allFiles($modelsPath);

foreach ($modelFiles as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }
    
    $className = 'App\\Models\\' . $file->getFilenameWithoutExtension();
    
    if (!class_exists($className)) {
        continue;
    }
    
    try {
        $reflection = new ReflectionClass($className);
        
        if (!$reflection->isSubclassOf('Illuminate\Database\Eloquent\Model')) {
            continue;
        }
        
        $model = app($className);
        $tableName = $model->getTable();
        $fillable = $model->getFillable();
        
        if (!DB::getSchemaBuilder()->hasTable($tableName)) {
            continue;
        }
        
        $tableColumns = DB::getSchemaBuilder()->getColumnListing($tableName);
        $relevantColumns = array_diff($tableColumns, $excludedFields);
        
        $missingFillable = array_diff($relevantColumns, $fillable);
        
        if (!empty($missingFillable)) {
            $securityFields = array_intersect($missingFillable, $securityExcludedFields);
            $regularMissingFields = array_diff($missingFillable, $securityExcludedFields);
            
            echo "Checking model: {$className}\n";
            
            if (!empty($regularMissingFields)) {
                echo "  ❌ ISSUE: Database columns not in fillable: " . implode(', ', $regularMissingFields) . "\n";
                $issuesFound++;
            }
            
            if (!empty($securityFields)) {
                echo "  ✅ SECURITY: Fields correctly excluded from fillable: " . implode(', ', $securityFields) . "\n";
                echo "     These fields should NOT be mass-assignable for security reasons.\n";
                $securityChecksPassed++;
            }
            
            echo "\n";
        }
        
    } catch (Exception $e) {
        continue;
    }
}

echo "📊 Summary:\n";
echo "===========\n";
echo "Issues found: {$issuesFound}\n";
echo "Security checks passed: {$securityChecksPassed}\n";

if ($securityChecksPassed > 0) {
    echo "\n🛡️  Security Recommendation:\n";
    echo "Fields like 'remember_token', 'email_verified_at', etc. are correctly excluded from fillable arrays.\n";
    echo "These fields contain sensitive authentication data and should never be mass-assignable.\n";
}

if ($issuesFound > 0) {
    echo "\n🔧 Recommendation:\n";
    echo "Consider adding missing fields to your fillable arrays, or use --fix option when available.\n";
}
