</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <p class="logo">Share<span>Bite</span></p>
            <p>ShareBite collects surplus food from hotels, restaurants and event venues and gets it to community kitchens and people who need it, before it goes to waste.</p>
        </div>
        <div>
            <h3>Explore</h3>
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <a href="<?= e(url('about.php')) ?>">About us</a>
            <a href="<?= e(url('register.php?role=donor')) ?>">Donate food</a>
            <a href="<?= e(url('register.php?role=receiver')) ?>">Receive food</a>
        </div>
        <div>
            <h3>Contact</h3>
            <p>hello@sharebite.example</p>
            <p>Mon to Sat, 9 am to 6 pm</p>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>&copy; <?= date('Y') ?> ShareBite. A student software engineering project.</p>
    </div>
</footer>
</body>
</html>
