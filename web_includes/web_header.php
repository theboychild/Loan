<?php
if (!isset($pageTitle)) { $pageTitle = 'Loan Management System'; }
$current = basename($_SERVER['PHP_SELF']);
function isActive($file){
  global $current;
  if($current === 'index.php' && $file === 'index.php') return 'active';
  return $current === $file ? 'active' : '';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($pageTitle); ?></title>
  <link rel="icon" type="image/png" href="assets/img/favicon.png">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="./web_assets/css/web_style.css">
</head>
<body>
  <div class="site-bg" aria-hidden="true"></div>

  <header class="site-header">
    <div class="container header-inner">
      <a href="login.php" class="logo"><span class="logo-text">LMS</span></a>
      <nav class="main-nav">
        <button class="nav-toggle" aria-label="Toggle navigation" onclick="toggleNav()"><span class="bar"></span><span class="bar"></span><span class="bar"></span></button>
        <ul class="nav-links">
          <li><a href="index.php" class="<?php echo isActive('index.php'); ?>">Home</a></li>
          <li><a href="about.php" class="<?php echo isActive('about.php'); ?>">About</a></li>
          <li><a href="services.php" class="<?php echo isActive('services.php'); ?>">Services</a></li>
          <li><a href="portfolio.php" class="<?php echo isActive('portfolio.php'); ?>">Portfolio</a></li>
          <li><a href="contact.php" class="<?php echo isActive('contact.php'); ?>">Contact</a></li>
        </ul>
        <!-- Login button removed for public site -->
      </nav>
    </div>
  </header>
