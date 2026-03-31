<?php
http_response_code(404);
require_once 'includes/functions.php';
$page_title = '404 Not Found | TechSolver';
include 'includes/header.php';
?>
<div style="text-align:center;padding:6rem 1rem">
  <div style="font-size:5rem">🔍</div>
  <h1 style="font-size:3rem;font-weight:800;color:var(--text);margin:.5rem 0">404</h1>
  <p style="font-size:1.2rem;color:var(--text-muted);margin-bottom:2rem">Oops! The page you're looking for doesn't exist.</p>
  <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap">
    <a href="/" class="btn btn-primary">🏠 Go Home</a>
    <a href="/search" class="btn btn-outline">🔍 Search Solutions</a>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
