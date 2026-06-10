<?php 
echo "<h1>NoteIntel API Test</h1>";

echo "<h2>1. Testing PHP is working...</h2>";
echo "✅ PHP is working! Version: " . phpversion() . "<br>";

echo "<h2>2. Checking extensions...</h2>";
if (extension_loaded('pdo_mysql')) {
    echo "✅ PDO MySQL is loaded<br>";
} else {
    echo "❌ PDO MySQL is NOT loaded - Please enable in php.ini<br>";
}

echo "<h2>3. API Endpoints:</h2>";
echo "<ul>";
echo "<li><b>POST</b> /live_notepad/api/v1/auth - Get JWT Token</li>";
echo "<li><b>POST</b> /live_notepad/api/v1/notes - Create Note</li>";
echo "<li><b>GET</b> /live_notepad/api/v1/notes - List Notes</li>";
echo "<li><b>POST</b> /live_notepad/api/v1/notes/analyze - Analyze Note</li>";
echo "</ul>";

echo "<h2>How to use:</h2>";
echo "<ol>";
echo "<li>Open XAMPP Control Panel</li>";
echo "<li>Start Apache and MySQL</li>";
echo "<li>Import database/schema.sql into MySQL</li>";
echo "<li>Visit <a href='/live_notepad/'>/live_notepad/</a> to use the landing page</li>";
echo "</ol>";
