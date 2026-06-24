</main>

<footer class="bg-dark text-light pt-5 pb-3 mt-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <h4 class="fw-bold text-primary"><i class="fa-solid fa-utensils"></i> <?= SITE_NAME ?></h4>
                <p class="text-secondary">Delicious food, delivered fast. Order from your favorite local kitchens in just a few clicks.</p>
            </div>
            <div class="col-md-2">
                <h6 class="fw-bold mb-3">Explore</h6>
                <ul class="list-unstyled">
                    <li><a href="<?= SITE_URL ?>/index.php" class="text-secondary text-decoration-none">Home</a></li>
                    <li><a href="<?= SITE_URL ?>/menu.php" class="text-secondary text-decoration-none">Menu</a></li>
                </ul>
            </div>
            <div class="col-md-3">
                <h6 class="fw-bold mb-3">Account</h6>
                <ul class="list-unstyled">
                    <li><a href="<?= SITE_URL ?>/login.php" class="text-secondary text-decoration-none">Login</a></li>
                    <li><a href="<?= SITE_URL ?>/register.php" class="text-secondary text-decoration-none">Sign Up</a></li>
                </ul>
            </div>
            <div class="col-md-3">
                <h6 class="fw-bold mb-3">Contact</h6>
                <p class="text-secondary mb-1"><i class="fa-solid fa-phone"></i> +91 90000 00000</p>
                <p class="text-secondary"><i class="fa-solid fa-envelope"></i> support@tastybite.demo</p>
            </div>
        </div>
        <hr class="border-secondary">
        <p class="text-center text-secondary mb-0 small">&copy; <?= date('Y') ?> <?= SITE_NAME ?>. Demo project for educational purposes.</p>
    </div>
</footer>

<!-- Bootstrap 5 JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
<!-- AOS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.1/aos.js"></script>
<script>AOS.init({ duration: 700, once: true });</script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Site JS -->
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
