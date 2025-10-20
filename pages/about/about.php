<?php
$seller = [
    'name' => 'Our Amazing Store - Phnom Penh Branch',
    'description' => 'We are a dedicated team passionate about delivering quality products and exceptional service to our customers in Cambodia and beyond.',
    'location' => 'Royal Palace Area, Phnom Penh, Cambodia',
    'latitude' => 11.5621,
    'longitude' => 104.9282
];
?>

<section class="about-new" id="about-new">
    <h1 class="about-new-heading"><span>About</span> Us</h1>

    <!-- Store Info Row -->
    <div class="about-new-row about-new-container">
        <div class="about-new-image">
            <img src="assets/images/company_flower.jpg" alt="Our Store">
            <h3 class="about-new-image-title"><?php echo htmlspecialchars($seller['name']); ?></h3>
        </div>

        <div class="about-new-content">
            <h3>Welcome to Our Store</h3>
            <p><?php echo htmlspecialchars($seller['description']); ?></p>
            <p><strong>Location:</strong> <?php echo htmlspecialchars($seller['location']); ?></p>
        </div>
    </div>

    <!-- Flower Source Row -->
    <div class="about-new-row about-new-container">
                <div class="about-new-content">
            <h3>Where Our Flowers Come From</h3>
            <p>We carefully source our flowers from trusted local farms and international suppliers to ensure freshness, quality, and variety. Each bloom is selected with love and care before it reaches your doorstep.</p>
        </div>
        <div class="about-new-image">
            <img src="assets/images/R.jpg" alt="Where Our Flowers Come From">
        </div>

    </div>

    <!-- Map Row -->
    <div class="about-new-row about-new-container">
        <div class="about-new-content">
            <h3>Our Location</h3>
            <p>Address: <?php echo htmlspecialchars($seller['location']); ?></p>
        </div>
        <div class="about-new-map" id="about-new-map"></div>
    </div>
</section>

<!-- Leaflet JS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const sellerMap = L.map('about-new-map').setView([<?php echo $seller['latitude']; ?>, <?php echo $seller['longitude']; ?>], 15);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(sellerMap);
    L.marker([<?php echo $seller['latitude']; ?>, <?php echo $seller['longitude']; ?>])
        .addTo(sellerMap)
        .bindPopup('<?php echo htmlspecialchars($seller['name']); ?>')
        .openPopup();
</script>
