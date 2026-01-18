<?php
/**
 * index.php
 * ----------
 * Public landing page (no login required).
 * Contains:
 * - Campus info text + image
 * - Leaflet map with marker
 * - CTA buttons to Login/Register
 */
$pageTitle = "Αρχική";
require_once __DIR__ . '/includes/header.php';
?>

<!--Δημόσια σελίδα campus με πληροφορίες, εικόνα και χάρτη (Leaflet).-->
<section class="hero">
  <div class="kicker">Public page</div>
  <h1>Mitropolitiko Campus Peiraia</h1>
  <p class="lead">
    Καλωσήρθατε στο πανεπιστήμιό μας! Εξερευνήστε το campus μας και μάθετε περισσότερα για τις
    εγκαταστάσεις και τις παροχές που προσφέρουμε στους φοιτητές μας.
  </p>
</section>

<section class="grid">

  <!-- LEFT: Campus Info -->
  <div class="card prose">
    <h2>Campus Info</h2>
    <p>
      Το campus μας διαθέτει σύγχρονες αίθουσες και εργαστήρια. Η πρόσβαση είναι εύκολη,
      βρίσκεται 5 λεπτά από τον σταθμό Δημοτικό Θέατρο. Υπάρχει βιβλιοθήκη στην οποία μπορείς
      να βρεις όλα τα απαραίτητα βιβλία για τις σπουδές σου.
    </p>

    <img class="campus" src="<?= BASE_URL ?>/pictures/campus-peiraia.jpg" alt="Campus">
  </div>

  <!-- RIGHT: Map -->
  <div class="card">
    <h2>Χάρτης Campus</h2>
    <p class="muted" style="margin-top: -6px; margin-bottom: 12px;">
      Kolokotroni 110, Pireas 185 35
    </p>

    <div id="map"></div>

    <!-- Leaflet -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/map.js"></script>
  </div>

</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>