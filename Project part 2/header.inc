<?php /* header.inc | Bui The Vinh | Shared HTML document head, skip link, site header and opening main landmark */ ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($page_title ?? 'Home'); ?> | Pedapigogy Learn</title>
    <meta name="description" content="<?php echo e($meta_description ?? 'Pedapigogy Learn builds digital learning tools and online platforms for schools, universities and workplaces.'); ?>">
    <meta name="keywords" content="Pedapigogy Learn, EdTech, accessible education, careers, web developer jobs">
    <meta name="author" content="jarviSONy: Bui The Vinh, Nguyen Khoa Nguyen, Pham Tran Quoc Dung, Bui Minh Quan">
    <link rel="stylesheet" href="styles/style.css">
<?php if (!empty($extra_head)): ?>
<?php echo $extra_head . "\n"; ?>
<?php endif; ?>
</head>

<body class="<?php echo e($body_class ?? 'page-home'); ?>">
    <a class="skip-link" href="#main">Skip to main content</a>

    <header class="site-header">
        <div class="container site-header__inner">
            <a class="site-logo" href="index.php">
                <img src="images/logo.svg" alt="" width="48" height="48">
                <span class="site-logo__name">Pedapigogy Learn</span>
            </a>
<?php include __DIR__ . '/nav.inc'; ?>
        </div>
    </header>

    <main id="main">
