<?php
$user_id    = $_SESSION['user_id']    ?? 0;
$company_id = $_SESSION['company_id'] ?? 0;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
$stmt->execute([$user_id]);
$cart_count = $stmt->fetchColumn();

$_s         = getSettings($pdo);
$_appName   = !empty($_s['app_name'])  ? $_s['app_name']  : APP_NAME;
$_appColor  = !empty($_s['app_color']) ? $_s['app_color'] : APP_COLOR;
$_headerBanner = $_s['header_text'] ?? '';
?>
<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= htmlspecialchars($pageTitle ?? $_appName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" 
        integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link href="/css/style.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/de.js"></script>
  <style>
    .cart-count {
      position: absolute;
      top: -6px;
      right: -8px;
      background: red;
      color: white;
      border-radius: 50%;
      padding: 2px 6px;
      font-size: 12px;
      font-weight: bold;
      min-width: 18px;
      text-align: center;
      line-height: 1;
      pointer-events: none;
      user-select: none;
    }
  </style>
</head>
<body>
<header>
<nav class="navbar navbar-expand-lg navbar-dark" style="background-color: <?= htmlspecialchars($_appColor) ?>;">
  <div class="container">
    <a class="navbar-brand" href="/shop/index.php"><?= htmlspecialchars($_appName) ?></a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNav">
      <?php if (!empty($_SESSION['user_id'])): ?>
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <!-- Shop (alle eingeloggten User) -->
        <li class="nav-item">
          <a class="nav-link" href="/shop/index.php"><i class="fa fa-list me-1"></i>Bestellungen</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="/shop/add_to_cart.php"><i class="fa fa-plus me-1"></i>Neue Bestellung</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="/shop/docs.php"><i class="fa fa-file-alt me-1"></i>Unterlagen</a>
        </li>

        <?php if (!empty($_SESSION['is_planner']) || !empty($_SESSION['is_admin'])): ?>
        <!-- Planer-Bereich -->
        <li class="nav-item">
          <a class="nav-link" href="/planner/index.php"><i class="fa fa-tasks me-1"></i>Planer</a>
        </li>
        <?php endif; ?>

        <!-- Einstellungen für alle eingeloggten User -->
        <li class="nav-item">
          <a class="nav-link" href="/shop/field_preferences.php" title="Feldoptionen-Einstellungen">
            <i class="fa fa-sliders-h me-1"></i>Einstellungen
          </a>
        </li>

        <?php if (!empty($_SESSION['is_company_admin']) && empty($_SESSION['is_admin'])): ?>
        <!-- Firmen-Admin-Bereich (Dropdown) -->
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
            <i class="fa fa-users me-1"></i>Firma
          </a>
          <ul class="dropdown-menu dropdown-menu-dark">
            <li><a class="dropdown-item" href="/company_admin/index.php"><i class="fa fa-users me-1"></i>Benutzerverwaltung</a></li>
            <li><a class="dropdown-item" href="/shop/company_field_preferences.php"><i class="fa fa-sliders-h me-1"></i>Feldoptionen-Standard</a></li>
            <li><a class="dropdown-item" href="/docs/api.php"><i class="fa fa-book me-1"></i>API-Dokumentation</a></li>
          </ul>
        </li>
        <?php endif; ?>

        <?php if (!empty($_SESSION['is_admin'])): ?>
        <!-- Admin-Bereich -->
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
            <i class="fa fa-cog me-1"></i>Admin
          </a>
          <ul class="dropdown-menu dropdown-menu-dark">
            <li><a class="dropdown-item" href="/admin/index.php"><i class="fa fa-tachometer-alt me-1"></i>Dashboard</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="/admin/users.php"><i class="fa fa-users me-1"></i>Benutzer verwalten</a></li>
            <li><a class="dropdown-item" href="/admin/companies.php"><i class="fa fa-building me-1"></i>Firmen verwalten</a></li>
            <li><a class="dropdown-item" href="/admin/routes.php"><i class="fa fa-route me-1"></i>Strecken verwalten</a></li>
            <li><a class="dropdown-item" href="/admin/fields.php"><i class="fa fa-wpforms me-1"></i>Formularfelder verwalten</a></li>
            <li><a class="dropdown-item" href="/shop/company_field_preferences.php"><i class="fa fa-sliders-h me-1"></i>Feldoptionen-Standard (Firma)</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="/admin/message.php"><i class="fa fa-envelope me-1"></i>Nachricht versenden</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="/docs/api.php"><i class="fa fa-book me-1"></i>API-Dokumentation</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="/admin/webhooks.php"><i class="fa fa-bolt me-1"></i>Webhooks</a></li>
          </ul>
        </li>
        <?php endif; ?>
      </ul>
      <?php else: ?>
      <ul class="navbar-nav me-auto"></ul>
      <?php endif; ?>

      <!-- Rechte Seite: Warenkorb + User-Info + Logout -->
      <div class="d-flex align-items-center gap-2">
        <?php if (!empty($_SESSION['user_id'])): ?>
          <a href="/shop/cart.php" class="position-relative text-white" style="font-size: 1.4rem;">
            <i class="fa fa-shopping-cart"></i>
            <span class="cart-count"><?= (int)($cart_count ?? 0) ?></span>
          </a>
          <div class="text-white text-end small d-none d-md-block">
            <strong><?= htmlspecialchars($_SESSION['username'] ?? '') ?></strong>
            <?php if (!empty($_SESSION['company_name'])): ?>
              <br><span class="text-white-50"><?= htmlspecialchars($_SESSION['company_name']) ?></span>
            <?php endif; ?>
            <?php if (!empty($_SESSION['is_admin'])): ?>
              <br><span class="badge bg-warning text-dark">Admin</span>
            <?php elseif (!empty($_SESSION['is_planner'])): ?>
              <br><span class="badge bg-info text-dark">Planer</span>
            <?php endif; ?>
          </div>
          <a href="/auth/profile.php" class="btn btn-outline-light btn-sm d-none d-sm-inline-block">Profil</a>
          <a href="/auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
</header>
<?php if ($_headerBanner !== ''): ?>
<div class="alert alert-warning alert-dismissible rounded-0 mb-0 py-2 text-center small" role="alert">
    <?= nl2br(htmlspecialchars($_headerBanner)) ?>
    <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<main class="container my-4">

