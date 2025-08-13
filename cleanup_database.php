<?php
require_once 'inc/db.php';

echo "<h2>Cleaning Up Database - Removing Unnecessary Tables and Fields</h2>";

try {
    // Step 1: Drop unused tables
    echo "<h3>Step 1: Dropping unused tables</h3>";
    
    $tables_to_drop = ['document_participants', 'document_signatures'];
    
    foreach ($tables_to_drop as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->num_rows > 0) {
            if ($conn->query("DROP TABLE $table")) {
                echo "<p>✅ Dropped table: $table</p>";
            } else {
                echo "<p>❌ Failed to drop table $table: " . $conn->error . "</p>";
            }
        } else {
            echo "<p>ℹ️ Table $table doesn't exist (already removed)</p>";
        }
    }
    
    // Step 2: Clean up document_signature_fields table
    echo "<h3>Step 2: Cleaning up document_signature_fields table</h3>";
    
    // Check if participant_id column exists
    $result = $conn->query("SHOW COLUMNS FROM document_signature_fields LIKE 'participant_id'");
    if ($result->num_rows > 0) {
        if ($conn->query("ALTER TABLE document_signature_fields DROP COLUMN participant_id")) {
            echo "<p>✅ Removed participant_id column from document_signature_fields</p>";
        } else {
            echo "<p>❌ Failed to remove participant_id column: " . $conn->error . "</p>";
        }
    } else {
        echo "<p>ℹ️ participant_id column doesn't exist (already removed)</p>";
    }
    
    // Step 3: Clean up documents table
    echo "<h3>Step 3: Cleaning up documents table</h3>";
    
    // Remove and recreate signing_link column
    $result = $conn->query("SHOW COLUMNS FROM documents LIKE 'signing_link'");
    if ($result->num_rows > 0) {
        if ($conn->query("ALTER TABLE documents DROP COLUMN signing_link")) {
            echo "<p>✅ Removed old signing_link column</p>";
        } else {
            echo "<p>❌ Failed to remove signing_link column: " . $conn->error . "</p>";
        }
    }
    
    // Add new signing_link column
    if ($conn->query("ALTER TABLE documents ADD COLUMN signing_link VARCHAR(255) UNIQUE AFTER status")) {
        echo "<p>✅ Added new signing_link column</p>";
    } else {
        echo "<p>❌ Failed to add signing_link column: " . $conn->error . "</p>";
    }
    
    // Generate signing links for existing documents
    $result = $conn->query("SELECT id FROM documents WHERE signing_link IS NULL");
    $updated = 0;
    while ($row = $result->fetch_assoc()) {
        $signing_link = 'doc_' . $row['id'] . '_' . bin2hex(random_bytes(8));
        $stmt = $conn->prepare("UPDATE documents SET signing_link = ? WHERE id = ?");
        $stmt->bind_param('si', $signing_link, $row['id']);
        if ($stmt->execute()) {
            $updated++;
        }
        $stmt->close();
    }
    echo "<p>✅ Generated signing links for $updated documents</p>";
    
    // Step 4: Show final table structure
    echo "<h3>Step 4: Final Table Structure</h3>";
    
    echo "<h4>documents table:</h4>";
    $result = $conn->query("DESCRIBE documents");
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h4>document_signature_fields table:</h4>";
    $result = $conn->query("DESCRIBE document_signature_fields");
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>✅ Database cleanup completed successfully!</h3>";
    echo "<p>The database is now simplified and ready for the streamlined document signing system.</p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?> 